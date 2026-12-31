import * as THREE from 'three';
import { sampleArchCurve, type ToothKind, type ToothPlacement } from '../dentalAnatomy';

function smoothstep(edge0: number, edge1: number, x: number): number {
    const t = Math.max(0, Math.min(1, (x - edge0) / (edge1 - edge0)));
    return t * t * (3 - 2 * t);
}

function lerp(a: number, b: number, t: number): number {
    return a + (b - a) * t;
}

/**
 * Generates an anatomical procedural tooth crown BufferGeometry normalized to width ~1, depth ~1, height ~1.
 * Upper teeth sit with cervical neck at y = +0.50 and incisal/occlusal surface at y = -0.50.
 * Lower teeth sit with cervical neck at y = -0.50 and incisal/occlusal surface at y = +0.50.
 * Local +Z is buccal/labial (facing lips/cheeks), -Z is lingual/palatal.
 *
 * Includes linear RGB vertex colors encoding:
 *  - Cervical sulcus contact AO & warm dentin neck tint
 *  - Interproximal mesial/distal contact shadow AO
 *  - Subtle cool pearlescent incisal edge translucency (anterior teeth)
 *  - Warm developmental occlusal fossa AO (premolars & molars)
 *
 * Winding verification (right-handed CCW outward):
 *  - For upper: u increases theta CCW around +Y (T = (-sin, 0, cos)),
 *    v increases along -Y (downward). T × (-Y) points OUTWARD -> (a, b, c), (b, d, c).
 *  - For lower: v increases along +Y (upward). (+Y) × T points OUTWARD -> (a, c, b), (b, c, d).
 *  - Concentric occlusal cap rings step inward toward center (-cos, 0, -sin):
 *    T × (-R) = (0, -1, 0) -> upper faces -Y (a, b, c), lower faces +Y (a, c, b).
 */
export function createToothCrownGeometry(kind: ToothKind, isUpper: boolean): THREE.BufferGeometry {
    const radialSegments = 40;
    const heightSegments = 24;
    const capRings = 4;
    const positions: number[] = [];
    const uvs: number[] = [];
    const colors: number[] = [];
    const indices: number[] = [];

    const signY = isUpper ? -1 : 1; // direction from cervical neck toward occlusal surface
    const yNeck = isUpper ? 0.50 : -0.50;
    const isAnterior = kind === 'central_incisor' || kind === 'lateral_incisor' || kind === 'canine';
    const isIncisor = kind === 'central_incisor' || kind === 'lateral_incisor';
    const isPosterior = kind === 'premolar' || kind === 'molar';

    // Linear RGB color targets (converted from sRGB via THREE.Color)
    const cSulcus = new THREE.Color('#c8baa0');
    const cCervical = new THREE.Color('#efe6d2');
    const cMidCrown = new THREE.Color('#fffef8');
    const cIncisal = new THREE.Color('#e6eef8');
    const cFossaAO = new THREE.Color('#c4b9a3');
    const scratchColor = new THREE.Color();

    const computeCrownVertexColor = (v: number, ct: number, fossaWeight: number): void => {
        if (v < 0.14) {
            const k = smoothstep(0.0, 0.14, v);
            scratchColor.copy(cSulcus).lerp(cCervical, k);
            const ao = lerp(0.76, 1.0, k);
            scratchColor.multiplyScalar(ao);
        } else if (v < 0.36) {
            const k = smoothstep(0.14, 0.36, v);
            scratchColor.copy(cCervical).lerp(cMidCrown, k);
        } else {
            scratchColor.copy(cMidCrown);
        }

        // Cool pearlescent incisal edge translucency on anteriors
        if (isAnterior && v > 0.84) {
            const kInc = smoothstep(0.84, 1.0, v) * (isIncisor ? 0.65 : 0.42);
            scratchColor.lerp(cIncisal, kInc);
        }

        // Interproximal contact shadow AO on mesial/distal walls
        const proxAO = 1.0 - 0.18 * smoothstep(0.66, 0.98, Math.abs(ct)) * (1.0 - fossaWeight * 0.65);
        scratchColor.multiplyScalar(proxAO);

        // Warm developmental occlusal fissure AO in central fossae & grooves
        if (fossaWeight > 0) {
            scratchColor.lerp(cFossaAO, fossaWeight * 0.82);
        }

        colors.push(scratchColor.r, scratchColor.g, scratchColor.b);
    };

    for (let iy = 0; iy <= heightSegments; iy++) {
        // v = 0 at cervical neck, v = 1 at occlusal/incisal rim
        const v = iy / heightSegments;

        let profileX = 1;
        let profileZ = 1;
        if (isIncisor) {
            // Cervical constriction swelling to height of contour around v ~ 0.28
            const cervicalFlare = smoothstep(0.0, 0.32, v);
            const incisalRound = smoothstep(0.86, 1.0, v);
            profileX = (0.64 + 0.36 * cervicalFlare + 0.08 * v) * (1.0 - 0.09 * incisalRound);
            profileZ = (0.72 + 0.28 * Math.sin(Math.pow(v, 0.68) * Math.PI * 0.92)) * (1 - 0.74 * smoothstep(0.42, 1.0, v));
            if (v > 0.96) profileZ = Math.max(0.08, profileZ);
        } else if (kind === 'canine') {
            const contour = Math.sin(Math.pow(v, 0.76) * Math.PI * 0.88);
            profileX = 0.66 + 0.35 * contour;
            profileZ = (0.74 + 0.28 * Math.sin(Math.pow(v, 0.72) * Math.PI * 0.92)) * (1 - 0.64 * smoothstep(0.54, 1.0, v));
        } else if (kind === 'premolar') {
            const contour = Math.sin(Math.pow(v, 0.75) * Math.PI * 0.90);
            profileX = 0.70 + 0.30 * contour;
            profileZ = 0.74 + 0.28 * contour;
            if (v > 0.80) {
                const cap = 1 - 0.16 * smoothstep(0.80, 1.0, v);
                profileX *= cap;
                profileZ *= cap;
            }
        } else {
            const contour = Math.sin(Math.pow(v, 0.74) * Math.PI * 0.90);
            profileX = 0.74 + 0.28 * contour;
            profileZ = 0.75 + 0.27 * contour;
            if (v > 0.80) {
                const cap = 1 - 0.17 * smoothstep(0.80, 1.0, v);
                profileX *= cap;
                profileZ *= cap;
            }
        }

        for (let ix = 0; ix <= radialSegments; ix++) {
            const u = ix / radialSegments;
            const theta = u * Math.PI * 2;
            const ct = Math.cos(theta);
            const st = Math.sin(theta);

            let power = 0.80;
            if (kind === 'molar') power = 0.56;
            else if (kind === 'premolar') power = 0.72;
            else if (kind === 'canine') power = 0.84;
            else power = 0.66;

            let rx = Math.sign(ct) * Math.pow(Math.abs(ct), power) * 0.50 * profileX;
            let rz = Math.sign(st) * Math.pow(Math.abs(st), power) * 0.50 * profileZ;

            if (isIncisor) {
                const midBand = Math.sin(v * Math.PI);
                if (st > 0) {
                    // Labial developmental lobes: 2 subtle vertical depressions framing 3 lobes
                    const lobeEnv = smoothstep(0.18, 0.45, v) * (1.0 - smoothstep(0.88, 1.0, v));
                    const devGroove = Math.exp(-Math.pow((Math.abs(ct) - 0.36) / 0.14, 2));
                    rz += (0.056 * midBand - 0.016 * devGroove * lobeEnv) * st;
                } else {
                    // Lingual concavity (fossa) above prominent cervical cingulum bulge
                    const cingulum = Math.exp(-Math.pow((v - 0.24) / 0.16, 2));
                    const fossa = smoothstep(0.36, 0.74, v) * (1.0 - smoothstep(0.82, 1.0, v));
                    const marginalRidge = Math.pow(Math.abs(ct), 1.8);
                    rz *= 0.86;
                    rz -= 0.055 * cingulum * Math.abs(st);
                    rz += 0.072 * fossa * (1.0 - 0.65 * marginalRidge) * Math.abs(st);
                }
            } else if (kind === 'canine') {
                // Strong vertical labial ridge framing cusp tip
                if (st > 0) {
                    const ridge = Math.exp(-Math.pow(ct / 0.42, 2));
                    rz += (0.052 + 0.036 * ridge) * st * Math.sin(Math.pow(v, 0.8) * Math.PI);
                } else {
                    const cingulum = Math.exp(-Math.pow((v - 0.26) / 0.18, 2));
                    rz -= 0.042 * cingulum * Math.abs(st);
                }
            } else if (kind === 'molar') {
                // Subtle vertical buccal & lingual developmental wall grooves
                const wallEnv = smoothstep(0.28, 0.62, v);
                const wallGroove = Math.exp(-Math.pow(ct / 0.18, 2)) * Math.abs(st) * wallEnv;
                rz -= Math.sign(st) * 0.030 * wallGroove;
                rx -= Math.sign(ct) * 0.014 * Math.exp(-Math.pow(st / 0.22, 2)) * Math.abs(ct) * wallEnv;
            }

            let yOffset = v * 1.0;
            const edgeBlend = smoothstep(0.62, 1.0, v);
            if (isIncisor) {
                // Gently rounded mesio/disto-incisal corners
                yOffset -= edgeBlend * 0.075 * Math.pow(Math.abs(ct), 2.4);
            } else if (kind === 'canine') {
                // Sculpted pointed cusp tip
                yOffset += edgeBlend * 0.105 * Math.pow(Math.max(0, 1 - Math.abs(ct) * 1.12), 1.3);
            } else if (kind === 'premolar') {
                // Distinct taller buccal cusp and shorter lingual cusp
                const mesioDistalEnv = Math.max(0, 1 - 0.58 * ct * ct);
                const buccalCusp = st > 0 ? 0.095 * Math.pow(st, 0.85) * mesioDistalEnv : 0;
                const lingualCusp = st < 0 ? 0.062 * Math.pow(-st, 0.90) * mesioDistalEnv : 0;
                const grooveDip = Math.exp(-Math.pow(st / 0.22, 2)) * 0.025;
                yOffset += edgeBlend * (buccalCusp + lingualCusp - grooveDip);
            } else {
                // Molar: 4 distinct rounded cusp elevations divided by central cross grooves
                const quad = Math.pow(Math.abs(ct) * Math.abs(st), 0.65);
                const crossGroove =
                    Math.exp(-Math.pow(ct / 0.20, 2)) * 0.028 +
                    Math.exp(-Math.pow(st / 0.20, 2)) * 0.028;
                yOffset += edgeBlend * (0.105 * quad - crossGroove);
            }

            const zCurve = isIncisor ? 0.032 * (1 - Math.cos(v * Math.PI)) : 0;

            positions.push(rx, yNeck + signY * yOffset, rz + zCurve);
            uvs.push(u, v);
            computeCrownVertexColor(v, ct, 0);
        }
    }

    const rowStride = radialSegments + 1;
    for (let iy = 0; iy < heightSegments; iy++) {
        for (let ix = 0; ix < radialSegments; ix++) {
            const a = iy * rowStride + ix;
            const b = a + 1;
            const c = a + rowStride;
            const d = c + 1;
            if (isUpper) {
                indices.push(a, b, c);
                indices.push(b, d, c);
            } else {
                indices.push(a, c, b);
                indices.push(b, c, d);
            }
        }
    }

    // Multi-ring occlusal cap (4 concentric rings sculpting smooth natural concave fossae & fissures)
    const rimStart = heightSegments * rowStride;
    let prevRingStart = rimStart;

    for (let ring = 1; ring < capRings; ring++) {
        const ringT = ring / capRings; // 0.25, 0.50, 0.75 moving inward
        const radiusFrac = 1.0 - ringT;
        const currRingStart = positions.length / 3;

        for (let ix = 0; ix <= radialSegments; ix++) {
            const rimIdx = rimStart + ix;
            const rx = positions[rimIdx * 3];
            const ry = positions[rimIdx * 3 + 1];
            const rz = positions[rimIdx * 3 + 2];

            const u = ix / radialSegments;
            const theta = u * Math.PI * 2;
            const ct = Math.cos(theta);
            const st = Math.sin(theta);

            const rimOffset = (ry - yNeck) * signY;
            let localY = yNeck + signY * 0.99;
            let fossaAO = 0;
            if (isPosterior) {
                // Realistic ~9% deep central fossa dipping smoothly between cusps
                const centralDip = smoothstep(0.0, 1.0, ringT) * 0.065;
                const grooveDip = kind === 'molar'
                    ? (Math.exp(-Math.pow(ct / 0.22, 2)) + Math.exp(-Math.pow(st / 0.22, 2))) * 0.022 * ringT
                    : Math.exp(-Math.pow(st / 0.24, 2)) * 0.022 * ringT;
                localY = yNeck + signY * (lerp(rimOffset, 0.96, ringT * 0.68) - centralDip * 0.35 - grooveDip);
                fossaAO = Math.min(0.65, ringT * 0.45 + (grooveDip / 0.045) * 0.28);
            } else {
                // Smooth gently rounded incisal table (no sharp crease line)
                localY = yNeck + signY * lerp(rimOffset, 0.99, ringT * 0.45);
            }

            positions.push(rx * radiusFrac, localY, rz * radiusFrac);
            // Keep UV.y pinned near 0.95 to avoid stretched horizontal perikymata stripes across the cap
            uvs.push(u, 0.95);
            computeCrownVertexColor(1.0, ct, fossaAO);
        }

        for (let ix = 0; ix < radialSegments; ix++) {
            const a = prevRingStart + ix;
            const b = a + 1;
            const c = currRingStart + ix;
            const d = c + 1;
            if (isUpper) {
                indices.push(a, b, c);
                indices.push(b, d, c);
            } else {
                indices.push(a, c, b);
                indices.push(b, c, d);
            }
        }
        prevRingStart = currRingStart;
    }

    // Center occlusal vertex closing the natural central fossa
    const centerIndex = positions.length / 3;
    const capDepth = kind === 'molar' ? 0.91 : kind === 'premolar' ? 0.92 : 0.99;
    positions.push(0, yNeck + signY * capDepth, 0);
    uvs.push(0.5, 0.95);
    computeCrownVertexColor(1.0, 0, isPosterior ? 0.62 : 0.0);

    for (let ix = 0; ix < radialSegments; ix++) {
        const a = prevRingStart + ix;
        const b = a + 1;
        if (isUpper) {
            indices.push(a, b, centerIndex);
        } else {
            indices.push(a, centerIndex, b);
        }
    }

    // Closed cervical base cap (faces +Y for upper, -Y for lower)
    const baseCenterIndex = positions.length / 3;
    positions.push(0, yNeck, 0);
    uvs.push(0.5, 0.0);
    computeCrownVertexColor(0.0, 0, 0.0);
    for (let ix = 0; ix < radialSegments; ix++) {
        const a = ix;
        const b = ix + 1;
        if (isUpper) {
            indices.push(a, baseCenterIndex, b);
        } else {
            indices.push(a, b, baseCenterIndex);
        }
    }

    const geom = new THREE.BufferGeometry();
    geom.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geom.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
    geom.setAttribute('color', new THREE.Float32BufferAttribute(colors, 3));
    geom.setIndex(indices);
    geom.computeVertexNormals();
    return geom;
}

/**
 * Helper to append a single tapered, slightly curved root cone with outward CCW winding.
 */
function appendTaperedRoot(
    positions: number[],
    uvs: number[],
    indices: number[],
    isUpper: boolean,
    offsetX: number,
    offsetZ: number,
    baseRx: number,
    baseRz: number,
    length: number,
    curveX: number,
    curveZ: number,
): void {
    const radialSegs = 14;
    const heightSegs = 10;
    const signY = isUpper ? 1 : -1;
    const yStart = isUpper ? 0.44 : -0.44;
    const baseVertOffset = positions.length / 3;

    for (let iy = 0; iy <= heightSegs; iy++) {
        const v = iy / heightSegs;
        const taper = Math.pow(1 - v * 0.88, 0.72);
        const rx = baseRx * taper;
        const rz = baseRz * taper;
        const cx = offsetX + curveX * v * v;
        const cz = offsetZ + curveZ * v * v;
        const py = yStart + signY * (v * length);

        for (let ix = 0; ix <= radialSegs; ix++) {
            const u = ix / radialSegs;
            const theta = u * Math.PI * 2;
            const px = cx + Math.cos(theta) * rx;
            const pz = cz + Math.sin(theta) * rz;
            positions.push(px, py, pz);
            uvs.push(u, v);
        }
    }

    const stride = radialSegs + 1;
    for (let iy = 0; iy < heightSegs; iy++) {
        for (let ix = 0; ix < radialSegs; ix++) {
            const a = baseVertOffset + iy * stride + ix;
            const b = a + 1;
            const c = a + stride;
            const d = c + 1;
            if (isUpper) {
                indices.push(a, c, b);
                indices.push(b, c, d);
            } else {
                indices.push(a, b, c);
                indices.push(b, d, c);
            }
        }
    }

    const apexIdx = positions.length / 3;
    positions.push(
        offsetX + curveX,
        yStart + signY * (length + 0.04),
        offsetZ + curveZ,
    );
    uvs.push(0.5, 1);
    const lastRow = baseVertOffset + heightSegs * stride;
    for (let ix = 0; ix < radialSegs; ix++) {
        const a = lastRow + ix;
        const b = lastRow + ix + 1;
        if (isUpper) {
            indices.push(a, apexIdx, b);
        } else {
            indices.push(a, b, apexIdx);
        }
    }
}

/**
 * Generates realistic multi-root dentin geometry per tooth class:
 *  - Incisors: 1 tapered root
 *  - Canines: 1 long robust root
 *  - Premolars: 2 roots (buccal + lingual)
 *  - Upper molars: 3 roots (palatal + mesiobuccal + distobuccal)
 *  - Lower molars: 2 roots (mesial + distal)
 */
export function createToothRootGeometry(kind: ToothKind, isUpper: boolean): THREE.BufferGeometry {
    const positions: number[] = [];
    const uvs: number[] = [];
    const indices: number[] = [];

    if (kind === 'central_incisor') {
        appendTaperedRoot(positions, uvs, indices, isUpper, 0, -0.02, 0.25, 0.24, 0.94, 0.0, -0.07);
    } else if (kind === 'lateral_incisor') {
        appendTaperedRoot(positions, uvs, indices, isUpper, 0, -0.02, 0.21, 0.22, 0.88, -0.03, -0.07);
    } else if (kind === 'canine') {
        appendTaperedRoot(positions, uvs, indices, isUpper, 0, -0.02, 0.26, 0.28, 1.02, -0.03, -0.05);
    } else if (kind === 'premolar') {
        appendTaperedRoot(positions, uvs, indices, isUpper, 0, 0.14, 0.19, 0.16, 0.92, 0.0, 0.05);
        appendTaperedRoot(positions, uvs, indices, isUpper, 0, -0.14, 0.18, 0.16, 0.88, 0.0, -0.07);
    } else if (isUpper) {
        appendTaperedRoot(positions, uvs, indices, true, 0, -0.18, 0.20, 0.17, 0.96, 0.0, -0.10);
        appendTaperedRoot(positions, uvs, indices, true, 0.16, 0.14, 0.16, 0.16, 0.88, 0.07, 0.07);
        appendTaperedRoot(positions, uvs, indices, true, -0.16, 0.14, 0.16, 0.16, 0.86, -0.07, 0.07);
    } else {
        appendTaperedRoot(positions, uvs, indices, false, 0.18, 0, 0.16, 0.25, 0.94, 0.06, 0);
        appendTaperedRoot(positions, uvs, indices, false, -0.18, 0, 0.16, 0.25, 0.92, -0.07, 0);
    }

    const geom = new THREE.BufferGeometry();
    geom.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geom.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
    geom.setIndex(indices);
    geom.computeVertexNormals();
    return geom;
}

/**
 * Generates a realistic tooth-synced horseshoe alveolar gingiva (gum) ridge:
 *  - Scalloped free gingival margins anchored directly to each tooth's cervical neck
 *  - Triangular interdental papillae sweeping cleanly into proximal embrasures
 *  - Vertical alveolar root eminences & interradicular valleys (strongest on canines/centrals)
 *  - Subtle palatal rugae waves on upper anterior palate
 *  - Linear RGB vertex colors encoding gingival sulcus AO, pale coral margin,
 *    attached gingiva ridge shading, and deeper vascular alveolar mucosa.
 */
export function createGingivaArchGeometry(
    jaw: 'upper' | 'lower',
    dentitionType: 'adult' | 'deciduous',
    jawPlacements: ToothPlacement[],
): THREE.BufferGeometry {
    const isUpper = jaw === 'upper';
    const isDeciduous = dentitionType === 'deciduous';
    const signApical = isUpper ? 1 : -1;
    const lengthSegments = 220;
    const tubeSegments = 36;

    const sorted = [...jawPlacements].sort((a, b) => a.t - b.t);
    const hasPlacements = sorted.length > 0;
    const firstP = sorted[0];
    const lastP = sorted[sorted.length - 1];
    const tMinSpan = hasPlacements ? firstP.t - firstP.halfT * 1.05 : -0.95;
    const tMaxSpan = hasPlacements ? lastP.t + lastP.halfT * 1.05 : 0.95;

    const gumHeight = isDeciduous ? 0.56 : 0.68;
    const scallopScale = isDeciduous ? 0.78 : 1.0;

    // Linear RGB mucosal palette (auto-converted from sRGB)
    const cSulcus = new THREE.Color('#692935');
    const cMargin = new THREE.Color('#ebb0b4');
    const cAttached = new THREE.Color('#e2979d');
    const cMucosa = new THREE.Color('#b24b5b');
    const cApical = new THREE.Color('#742b3b');
    const scratchColor = new THREE.Color();

    const positions: number[] = [];
    const uvs: number[] = [];
    const colors: number[] = [];
    const indices: number[] = [];

    for (let i = 0; i <= lengthSegments; i++) {
        const u = i / lengthSegments;
        const t = -1.02 + 2.04 * u;
        const sample = sampleArchCurve(Math.max(-1, Math.min(1, t)), jaw, dentitionType);
        const endTaper = 1 - 0.16 * smoothstep(0.89, 1.0, Math.abs(t));

        // Smooth Gaussian blend of cervical neckY and local tooth depth from jaw placements
        let weightSum = 0;
        let neckY = isUpper ? (isDeciduous ? 0.80 : 0.96) : (isDeciduous ? -0.80 : -0.96);
        let localDepth = isDeciduous ? 0.56 : 0.64;

        let nearestP: ToothPlacement | null = null;
        let nearestDist = Infinity;

        if (hasPlacements) {
            let yAcc = 0;
            let dAcc = 0;
            for (let k = 0; k < sorted.length; k++) {
                const p = sorted[k];
                const dt = t - p.t;
                const dist = Math.abs(dt);
                if (dist < nearestDist) {
                    nearestDist = dist;
                    nearestP = p;
                }
                const sigma = Math.max(0.08, p.halfT * 2.2);
                const w = Math.exp(-(dt * dt) / (2 * sigma * sigma));
                yAcc += (p.y + signApical * (p.scaleY * 0.42)) * w;
                dAcc += p.scaleZ * w;
                weightSum += w;
            }
            if (weightSum > 0) {
                neckY = yAcc / weightSum;
                localDepth = dAcc / weightSum;
            }
        }

        // Compute tooth-synced interdental papilla & alveolar root eminence modulation
        let papillaPeak = 0;
        let collarRecess = 0;
        let rootEminence = 0;

        if (nearestP) {
            const leftFade = smoothstep(tMinSpan - 0.09, tMinSpan + 0.03, t);
            const rightFade = 1.0 - smoothstep(tMaxSpan - 0.03, tMaxSpan + 0.09, t);
            const endFade = leftFade * rightFade;

            const rel = (t - nearestP.t) / Math.max(0.015, nearestP.halfT);
            const absRel = Math.abs(rel);
            const unit = nearestP.tooth % 10;

            let eminenceBoost = 0.85;
            if (unit === 3) eminenceBoost = 1.50;
            else if (unit === 1) eminenceBoost = 1.20;
            else if (unit === 2) eminenceBoost = 0.96;

            papillaPeak = smoothstep(0.42, 1.0, Math.min(1.0, absRel)) * endFade;
            collarRecess = (1.0 - smoothstep(0.42, 1.0, Math.min(1.0, absRel))) * endFade;
            rootEminence = Math.exp(-Math.pow(absRel / 0.68, 2.2)) * eminenceBoost * endFade;
        }

        const gumRadiusZ = localDepth * 0.68;
        const centerBaseY = neckY + signApical * (gumHeight * 0.92 * endTaper);

        for (let j = 0; j <= tubeSegments; j++) {
            const v = j / tubeSegments;
            const phi = v * Math.PI * 2;
            const cp = Math.cos(phi); // +1 buccal, -1 palatal/lingual
            const sp = Math.sin(phi); // upper: -1 crest -> +1 apical; lower: +1 crest -> -1 apical

            const tApical = isUpper ? (sp * 0.5 + 0.5) : (-sp * 0.5 + 0.5);

            // Sleek anatomical ridge profile tapering cleanly toward the apical border (no donut)
            const profileWidth =
                0.86 +
                0.20 * Math.sin(tApical * Math.PI * 0.85) -
                0.16 * smoothstep(0.65, 1.0, tApical);

            let localOut = cp * gumRadiusZ * profileWidth * endTaper;
            let localY = sp * gumHeight * endTaper;

            // Scalloped gingival margin + triangular interdental papillae
            const crestWeight = Math.pow(Math.max(0, 1.0 - tApical), 2.1);
            const scallopY =
                (isUpper ? -1 : 1) *
                scallopScale *
                (0.145 * papillaPeak - 0.055 * collarRecess) *
                crestWeight *
                (1.0 - 0.28 * Math.abs(cp));
            localY += scallopY;

            // Subtle rolled marginal gingiva collar at tooth zenith + slight inward papilla pinch
            const marginRoll = 0.026 * Math.sin(smoothstep(0.04, 0.26, tApical) * Math.PI) * collarRecess;
            const papillaPinch = -0.045 * papillaPeak * crestWeight;
            if (Math.abs(cp) > 0.05) {
                localOut += Math.sign(cp) * (marginRoll + papillaPinch);
            }

            // Vertical alveolar root eminences & interradicular vertical valleys on buccal wall
            if (cp > 0) {
                const wallWeight = Math.sin(smoothstep(0.14, 0.92, tApical) * Math.PI) * Math.pow(cp, 1.3);
                localOut += (0.075 * rootEminence - 0.036 * papillaPeak) * wallWeight;
            }

            // Subtle palatal rugae waves on upper anterior palate
            if (isUpper && cp < -0.35 && Math.abs(t) < 0.40) {
                localOut += 0.012 * Math.sin(tApical * 24) * (-cp);
            }

            const px = sample.x + sample.nx * localOut;
            const pz = sample.z + sample.nz * localOut;
            const py = centerBaseY + localY;

            positions.push(px, py, pz);
            uvs.push(u, v);

            // Rich anatomical mucosal vertex shading
            if (tApical < 0.13) {
                const k = smoothstep(0.0, 0.13, tApical);
                scratchColor.copy(cSulcus).lerp(cMargin, k);
            } else if (tApical < 0.54) {
                const k = smoothstep(0.13, 0.54, tApical);
                scratchColor.copy(cMargin).lerp(cAttached, k);
                // Brighter convex root eminence ridges, deeper interradicular vertical grooves
                const ridgeMod = 1.0 + 0.06 * Math.min(1.3, rootEminence) - 0.11 * papillaPeak;
                scratchColor.multiplyScalar(ridgeMod);
            } else {
                const k = smoothstep(0.54, 0.86, tApical);
                scratchColor.copy(cAttached).lerp(cMucosa, k);
                if (tApical > 0.78) {
                    scratchColor.lerp(cApical, smoothstep(0.78, 1.0, tApical));
                }
            }

            colors.push(scratchColor.r, scratchColor.g, scratchColor.b);
        }
    }

    const rowStride = tubeSegments + 1;
    // Outward CCW winding verified at t=0: (b-a) = +X, (c-a) = +Y -> cross = +Z (outward)
    for (let i = 0; i < lengthSegments; i++) {
        for (let j = 0; j < tubeSegments; j++) {
            const a = i * rowStride + j;
            const b = a + rowStride;
            const c = a + 1;
            const d = b + 1;
            indices.push(a, b, c);
            indices.push(b, d, c);
        }
    }

    // Watertight posterior end cap at i = 0
    let cx0 = 0;
    let cy0 = 0;
    let cz0 = 0;
    for (let j = 0; j < tubeSegments; j++) {
        const idx = j * 3;
        cx0 += positions[idx];
        cy0 += positions[idx + 1];
        cz0 += positions[idx + 2];
    }
    const startCapCenter = positions.length / 3;
    positions.push(cx0 / tubeSegments, cy0 / tubeSegments, cz0 / tubeSegments);
    uvs.push(0.5, 0.5);
    colors.push(cMucosa.r, cMucosa.g, cMucosa.b);
    for (let j = 0; j < tubeSegments; j++) {
        indices.push(j, j + 1, startCapCenter);
    }

    // Watertight posterior end cap at i = lengthSegments
    const endRow = lengthSegments * rowStride;
    let cx1 = 0;
    let cy1 = 0;
    let cz1 = 0;
    for (let j = 0; j < tubeSegments; j++) {
        const idx = (endRow + j) * 3;
        cx1 += positions[idx];
        cy1 += positions[idx + 1];
        cz1 += positions[idx + 2];
    }
    const endCapCenter = positions.length / 3;
    positions.push(cx1 / tubeSegments, cy1 / tubeSegments, cz1 / tubeSegments);
    uvs.push(0.5, 0.5);
    colors.push(cMucosa.r, cMucosa.g, cMucosa.b);
    for (let j = 0; j < tubeSegments; j++) {
        indices.push(endRow + j, endCapCenter, endRow + j + 1);
    }

    const geom = new THREE.BufferGeometry();
    geom.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geom.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
    geom.setAttribute('color', new THREE.Float32BufferAttribute(colors, 3));
    geom.setIndex(indices);
    geom.computeVertexNormals();
    return geom;
}

/**
 * Generates a threaded titanium implant fixture + abutment post (normalized to upper tooth local space).
 * Abutment sits inside the crown (y = -0.35..+0.05) and threaded screw extends into jawbone (y = +0.05..+1.30).
 * For lower teeth, DentalArchScene rotates X by Math.PI so threads always anchor inside bone.
 */
export function createImplantFixtureGeometry(): THREE.BufferGeometry {
    const pts: THREE.Vector2[] = [
        new THREE.Vector2(0.0, -0.34),
        new THREE.Vector2(0.15, -0.32),
        new THREE.Vector2(0.17, -0.02),
        new THREE.Vector2(0.24, 0.14),
        new THREE.Vector2(0.25, 0.30),
        new THREE.Vector2(0.19, 0.38),
        new THREE.Vector2(0.26, 0.48),
        new THREE.Vector2(0.19, 0.56),
        new THREE.Vector2(0.25, 0.66),
        new THREE.Vector2(0.18, 0.74),
        new THREE.Vector2(0.24, 0.84),
        new THREE.Vector2(0.17, 0.92),
        new THREE.Vector2(0.22, 1.02),
        new THREE.Vector2(0.15, 1.12),
        new THREE.Vector2(0.18, 1.22),
        new THREE.Vector2(0.0, 1.30),
    ];
    const geom = new THREE.LatheGeometry(pts, 22);
    geom.computeVertexNormals();
    return geom;
}

/**
 * Generates a slender endodontic root canal line extending from pulp chamber to root apex.
 */
export function createRootCanalGeometry(isUpper: boolean): THREE.BufferGeometry {
    const signY = isUpper ? 1 : -1;
    const pts: THREE.Vector2[] = [
        new THREE.Vector2(0.0, signY * -0.02),
        new THREE.Vector2(0.11, signY * 0.10),
        new THREE.Vector2(0.09, signY * 0.24),
        new THREE.Vector2(0.055, signY * 0.46),
        new THREE.Vector2(0.04, signY * 0.92),
        new THREE.Vector2(0.025, signY * 1.28),
        new THREE.Vector2(0.0, signY * 1.32),
    ];
    const ordered = isUpper ? pts : [...pts].reverse();
    const geom = new THREE.LatheGeometry(ordered, 12);
    geom.computeVertexNormals();
    return geom;
}

function mergeIndexedGeometries(parts: THREE.BufferGeometry[]): THREE.BufferGeometry {
    let totalVerts = 0;
    let totalIndices = 0;
    for (const p of parts) {
        totalVerts += p.attributes.position.count;
        totalIndices += p.index ? p.index.count : p.attributes.position.count;
    }

    const pos = new Float32Array(totalVerts * 3);
    const norm = new Float32Array(totalVerts * 3);
    const idx = new Uint32Array(totalIndices);

    let vOffset = 0;
    let iOffset = 0;

    for (const p of parts) {
        const pPos = p.attributes.position.array as Float32Array;
        const pNorm = p.attributes.normal.array as Float32Array;
        pos.set(pPos, vOffset * 3);
        norm.set(pNorm, vOffset * 3);

        if (p.index) {
            const pIdx = p.index.array;
            for (let k = 0; k < pIdx.length; k++) {
                idx[iOffset + k] = pIdx[k] + vOffset;
            }
            iOffset += pIdx.length;
        } else {
            for (let k = 0; k < p.attributes.position.count; k++) {
                idx[iOffset + k] = vOffset + k;
            }
            iOffset += p.attributes.position.count;
        }

        vOffset += p.attributes.position.count;
        p.dispose();
    }

    const merged = new THREE.BufferGeometry();
    merged.setAttribute('position', new THREE.BufferAttribute(pos, 3));
    merged.setAttribute('normal', new THREE.BufferAttribute(norm, 3));
    merged.setIndex(new THREE.BufferAttribute(idx, 1));
    return merged;
}

/**
 * Generates a sculpted metallic twin-wing orthodontic bracket with contoured base pad
 * and horizontal archwire slot.
 */
export function createOrthoBracketGeometry(): THREE.BufferGeometry {
    const parts: THREE.BufferGeometry[] = [];

    // Contoured base pad
    const base = new THREE.BoxGeometry(0.30, 0.25, 0.045);
    base.translate(0, 0, -0.04);
    parts.push(base);

    // Central stem behind archwire slot
    const stem = new THREE.BoxGeometry(0.24, 0.14, 0.06);
    stem.translate(0, 0, 0.005);
    parts.push(stem);

    // 4 twin tie wings forming a horizontal archwire channel in the middle
    const wingPositions: [number, number][] = [
        [-0.088, 0.082],
        [0.088, 0.082],
        [-0.088, -0.082],
        [0.088, -0.082],
    ];
    for (const [wx, wy] of wingPositions) {
        const wing = new THREE.BoxGeometry(0.102, 0.082, 0.095);
        wing.translate(wx, wy, 0.035);
        parts.push(wing);
    }

    return mergeIndexedGeometries(parts);
}

export function createLesionPatchGeometry(): THREE.BufferGeometry {
    return new THREE.SphereGeometry(0.16, 16, 12);
}
