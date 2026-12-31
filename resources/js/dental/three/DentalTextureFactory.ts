import * as THREE from 'three';

export interface DentalTextureSet {
    gingivaMap: THREE.CanvasTexture;
    gingivaBumpMap: THREE.CanvasTexture;
    gingivaRoughnessMap: THREE.CanvasTexture;
    enamelBumpMap: THREE.CanvasTexture;
    enamelRoughnessMap: THREE.CanvasTexture;
    dispose: () => void;
}

const TEX_SIZE = 512;

function clampByte(v: number): number {
    return v < 0 ? 0 : v > 255 ? 255 : Math.round(v);
}

/**
 * Deterministic periodic integer hash returning [0, 1).
 * Wraps cell coordinates modulo `period` so generated textures tile seamlessly.
 */
function hash2(ix: number, iy: number, period: number, seed: number): number {
    const wx = ((ix % period) + period) % period;
    const wy = ((iy % period) + period) % period;
    let n = wx * 374761393 + wy * 668265263 + seed * 1442695041;
    n = (n ^ (n >>> 13)) * 1274126177;
    return ((n ^ (n >>> 16)) >>> 0) / 4294967296;
}

function periodicValueNoise(u: number, v: number, freq: number, seed: number): number {
    const x = u * freq;
    const y = v * freq;
    const ix = Math.floor(x);
    const iy = Math.floor(y);
    const fx = x - ix;
    const fy = y - iy;
    const sx = fx * fx * (3 - 2 * fx);
    const sy = fy * fy * (3 - 2 * fy);

    const a = hash2(ix, iy, freq, seed);
    const b = hash2(ix + 1, iy, freq, seed);
    const c = hash2(ix, iy + 1, freq, seed);
    const d = hash2(ix + 1, iy + 1, freq, seed);

    return a + (b - a) * sx + (c - a) * sy + (a - b - c + d) * sx * sy;
}

/**
 * Periodic Worley F1 distance returning [0, 1] centered on jittered cell points.
 * Lower values correspond to the center of orange-peel gingival stipple pores.
 */
function periodicWorley(u: number, v: number, cells: number, seed: number): number {
    const x = u * cells;
    const y = v * cells;
    const ix = Math.floor(x);
    const iy = Math.floor(y);
    let minDistSq = 4.0;

    for (let dy = -1; dy <= 1; dy++) {
        for (let dx = -1; dx <= 1; dx++) {
            const cx = ix + dx;
            const cy = iy + dy;
            const px = cx + 0.14 + 0.72 * hash2(cx, cy, cells, seed);
            const py = cy + 0.14 + 0.72 * hash2(cx, cy, cells, seed + 79);
            const rx = px - x;
            const ry = py - y;
            const d2 = rx * rx + ry * ry;
            if (d2 < minDistSq) minDistSq = d2;
        }
    }

    return Math.min(1.0, Math.sqrt(minDistSq));
}

function createCanvasTexture(
    width: number,
    height: number,
    pixelWriter: (data: Uint8ClampedArray, w: number, h: number) => void,
    options: {
        srgb?: boolean;
        repeatX: number;
        repeatY: number;
        anisotropy: number;
    },
): THREE.CanvasTexture {
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d');
    if (ctx) {
        const img = ctx.createImageData(width, height);
        pixelWriter(img.data, width, height);
        ctx.putImageData(img, 0, 0);
    }

    const tex = new THREE.CanvasTexture(canvas);
    tex.wrapS = THREE.RepeatWrapping;
    tex.wrapT = THREE.RepeatWrapping;
    tex.repeat.set(options.repeatX, options.repeatY);
    tex.generateMipmaps = true;
    tex.minFilter = THREE.LinearMipmapLinearFilter;
    tex.magFilter = THREE.LinearFilter;
    tex.anisotropy = Math.min(4, Math.max(1, options.anisotropy));
    if (options.srgb) {
        tex.colorSpace = THREE.SRGBColorSpace;
    }
    tex.needsUpdate = true;
    return tex;
}

/**
 * Generates seamless procedural PBR texture maps for realistic stippled oral mucosa
 * and micro-textured glossy tooth enamel (zero external network fetches).
 */
export function createDentalTextureSet(maxAnisotropy = 4): DentalTextureSet {
    const aniso = Math.min(4, Math.max(1, maxAnisotropy));

    // 1. Gingiva diffuse micro-mottling (bright coral-neutral so vertex colors stay rich)
    const gingivaMap = createCanvasTexture(
        TEX_SIZE,
        TEX_SIZE,
        (data, w, h) => {
            for (let y = 0; y < h; y++) {
                const v = y / h;
                for (let x = 0; x < w; x++) {
                    const u = x / w;
                    const nLow = periodicValueNoise(u, v, 6, 11);
                    const nMid = periodicValueNoise(u, v, 14, 23);
                    const nFine = periodicValueNoise(u, v, 32, 37);
                    const mottle = nLow * 0.50 + nMid * 0.32 + nFine * 0.18;

                    // Ultra-subtle faint mucosal vascular filaments
                    const warpU = u + (nLow - 0.5) * 0.08;
                    const warpV = v + (nMid - 0.5) * 0.08;
                    const vWave = Math.abs(Math.sin((warpU * 3.0 + warpV * 2.0 + nLow * 0.8) * Math.PI * 2));
                    const vessel = vWave < 0.06 ? (1.0 - vWave / 0.06) * 0.09 : 0;

                    const r = clampByte(236 + mottle * 19 - vessel * 6);
                    const g = clampByte(214 + mottle * 28 - vessel * 22);
                    const b = clampByte(218 + mottle * 26 - vessel * 18);

                    const idx = (y * w + x) * 4;
                    data[idx] = r;
                    data[idx + 1] = g;
                    data[idx + 2] = b;
                    data[idx + 3] = 255;
                }
            }
        },
        { srgb: true, repeatX: 6, repeatY: 2, anisotropy: aniso },
    );

    // 2. Gingiva bump map: authentic stippled orange-peel dimples
    const gingivaBumpMap = createCanvasTexture(
        TEX_SIZE,
        TEX_SIZE,
        (data, w, h) => {
            for (let y = 0; y < h; y++) {
                const v = y / h;
                for (let x = 0; x < w; x++) {
                    const u = x / w;
                    const w1 = periodicWorley(u, v, 18, 101);
                    const w2 = periodicWorley(u + 0.31, v + 0.17, 28, 211);
                    // Convert F1 distance into crisp circular soft dimples
                    const dimple1 = Math.pow(Math.min(1.0, w1 / 0.56), 1.65);
                    const dimple2 = Math.pow(Math.min(1.0, w2 / 0.52), 1.80);
                    const wave = periodicValueNoise(u, v, 10, 53);

                    const height = 0.18 + dimple1 * 0.44 + dimple2 * 0.24 + wave * 0.14;
                    const byte = clampByte(height * 255);
                    const idx = (y * w + x) * 4;
                    data[idx] = byte;
                    data[idx + 1] = byte;
                    data[idx + 2] = byte;
                    data[idx + 3] = 255;
                }
            }
        },
        { srgb: false, repeatX: 9, repeatY: 2.8, anisotropy: aniso },
    );

    // 3. Gingiva roughness map: satin-wet tissue (0.26..0.50) modulated by stipple pores
    const gingivaRoughnessMap = createCanvasTexture(
        TEX_SIZE,
        TEX_SIZE,
        (data, w, h) => {
            for (let y = 0; y < h; y++) {
                const v = y / h;
                for (let x = 0; x < w; x++) {
                    const u = x / w;
                    const w1 = periodicWorley(u, v, 18, 101);
                    const nFine = periodicValueNoise(u, v, 16, 71);
                    // Pores slightly smoother/wetter inside dimples, tissue ridges slightly satin
                    const dimple = Math.pow(Math.min(1.0, w1 / 0.56), 1.5);
                    const rough = 0.26 + (dimple * 0.16 + nFine * 0.08);
                    const byte = clampByte(rough * 255);
                    const idx = (y * w + x) * 4;
                    data[idx] = byte;
                    data[idx + 1] = byte;
                    data[idx + 2] = byte;
                    data[idx + 3] = 255;
                }
            }
        },
        { srgb: false, repeatX: 9, repeatY: 2.8, anisotropy: aniso },
    );

    // 4. Enamel bump map: ultra-fine horizontal perikymata growth lines + faint vertical prism sheen
    const enamelBumpMap = createCanvasTexture(
        TEX_SIZE,
        TEX_SIZE,
        (data, w, h) => {
            for (let y = 0; y < h; y++) {
                const v = y / h;
                for (let x = 0; x < w; x++) {
                    const u = x / w;
                    const jitter = periodicValueNoise(u, v, 8, 307);
                    const perikymata = Math.sin((v * 34 + jitter * 0.35) * Math.PI * 2) * 0.5 + 0.5;
                    const prisms = periodicValueNoise(u, v * 0.25, 48, 353);
                    const val = 0.32 + perikymata * 0.42 + prisms * 0.26;
                    const byte = clampByte(val * 255);
                    const idx = (y * w + x) * 4;
                    data[idx] = byte;
                    data[idx + 1] = byte;
                    data[idx + 2] = byte;
                    data[idx + 3] = 255;
                }
            }
        },
        { srgb: false, repeatX: 2, repeatY: 2, anisotropy: aniso },
    );

    // 5. Enamel roughness map: glossy wet enamel micro-roughness (0.10..0.20)
    const enamelRoughnessMap = createCanvasTexture(
        TEX_SIZE,
        TEX_SIZE,
        (data, w, h) => {
            for (let y = 0; y < h; y++) {
                const v = y / h;
                for (let x = 0; x < w; x++) {
                    const u = x / w;
                    const n1 = periodicValueNoise(u, v, 10, 409);
                    const n2 = periodicValueNoise(u, v, 24, 431);
                    const rough = 0.10 + (n1 * 0.065 + n2 * 0.035);
                    const byte = clampByte(rough * 255);
                    const idx = (y * w + x) * 4;
                    data[idx] = byte;
                    data[idx + 1] = byte;
                    data[idx + 2] = byte;
                    data[idx + 3] = 255;
                }
            }
        },
        { srgb: false, repeatX: 2, repeatY: 2, anisotropy: aniso },
    );

    return {
        gingivaMap,
        gingivaBumpMap,
        gingivaRoughnessMap,
        enamelBumpMap,
        enamelRoughnessMap,
        dispose: () => {
            gingivaMap.dispose();
            gingivaBumpMap.dispose();
            gingivaRoughnessMap.dispose();
            enamelBumpMap.dispose();
            enamelRoughnessMap.dispose();
        },
    };
}
