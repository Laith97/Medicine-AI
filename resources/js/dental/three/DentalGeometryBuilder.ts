import * as THREE from 'three';
import { sampleArchCurve, type ToothKind } from '../dentalAnatomy';

function smoothstep(edge0: number, edge1: number, x: number): number {
    const t = Math.max(0, Math.min(1, (x - edge0) / (edge1 - edge0)));
    return t * t * (3 - 2 * t);
}

/**
 * Generates an anatomical procedural tooth crown BufferGeometry normalized to width ~1, depth ~1, height ~1.
 * Upper teeth sit with cervical neck at y = +0.50 and incisal/occlusal surface at y = -0.50.
 * Lower teeth sit with cervical neck at y = -0.50 and incisal/occlusal surface at y = +0.50.
 * Local +Z is buccal/labial (facing lips/cheeks), -Z is lingual/palatal.
 *
 * Winding verification (right-handed CCW outward):
 *  - For upper: u increases theta CCW around +Y (so tangent T = (-sin, 0, cos)),
 *    v increases along -Y (downward). T × (-Y) points OUTWARD!
 *    Therefore (a, b, c) with b = a+1 (+T), c = a+rowStride (+v) is CCW outward!
 *  - For lower: v increases along +Y (upward). (+Y) × T points OUTWARD!
 *    Therefore (a, c, b) is CCW outward!
 */
export function createToothCrownGeometry(kind: ToothKind, isUpper: boolean): THREE.BufferGeometry {
    const radialSegments = 28;
    const heightSegments = 18;
    const positions: number[] = [];
    const uvs: number[] = [];
    const indices: number[] = [];

    const signY = isUpper ? -1 : 1; // direction from cervical neck toward occlusal surface
    const yNeck = isUpper ? 0.50 : -0.50;

    for (let iy = 0; iy <= heightSegments; iy++) {
        // v = 0 at cervical neck (tucked slightly inside gumline), v = 1 at occlusal/incisal apex
        const v = iy / heightSegments;

        let profileX = 1;
        let profileZ = 1;
        if (kind === 'central_incisor' || kind === 'lateral_incisor') {
            const bulge = Math.sin(Math.pow(v, 0.72) * Math.PI * 0.88);
            profileX = 0.68 + 0.34 * bulge + 0.08 * v;
            profileZ = (0.74 + 0.24 * Math.sin(v * Math.PI)) * (1 - 0.72 * smoothstep(0.45, 1.0, v));
            if (v > 0.96) profileZ = Math.max(0.08, profileZ);
        } else if (kind === 'canine') {
            profileX = 0.70 + 0.32 * Math.sin(v * Math.PI * 0.86);
            profileZ = (0.78 + 0.22 * Math.sin(v * Math.PI * 0.9)) * (1 - 0.60 * smoothstep(0.55, 1.0, v));
        } else if (kind === 'premolar') {
            profileX = 0.74 + 0.26 * Math.sin(v * Math.PI * 0.9);
            profileZ = 0.78 + 0.22 * Math.sin(v * Math.PI * 0.9);
            if (v > 0.82) {
                const cap = 1 - 0.14 * smoothstep(0.82, 1.0, v);
                profileX *= cap;
                profileZ *= cap;
            }
        } else {
            profileX = 0.78 + 0.24 * Math.sin(v * Math.PI * 0.88);
            profileZ = 0.78 + 0.24 * Math.sin(v * Math.PI * 0.88);
            if (v > 0.82) {
                const cap = 1 - 0.15 * smoothstep(0.82, 1.0, v);
                profileX *= cap;
                profileZ *= cap;
            }
        }

        for (let ix = 0; ix <= radialSegments; ix++) {
            const u = ix / radialSegments;
            const theta = u * Math.PI * 2;
            const ct = Math.cos(theta);
            const st = Math.sin(theta);

            let power = 0.85;
            if (kind === 'molar') power = 0.60;
            else if (kind === 'premolar') power = 0.76;
            else if (kind === 'canine') power = 0.86;
            else power = 0.70;

            const rx = Math.sign(ct) * Math.pow(Math.abs(ct), power) * 0.50 * profileX;
            let rz = Math.sign(st) * Math.pow(Math.abs(st), power) * 0.50 * profileZ;

            if (kind === 'central_incisor' || kind === 'lateral_incisor') {
                if (st < 0) {
                    rz *= 0.86;
                    if (v > 0.4 && v < 0.92) {
                        rz += 0.055 * Math.sin(((v - 0.4) / 0.52) * Math.PI) * Math.abs(st);
                    }
                } else {
                    rz += 0.05 * Math.sin(v * Math.PI) * st;
                }
            } else if (kind === 'canine') {
                if (st > 0) rz += 0.06 * st * Math.sin(v * Math.PI);
            }

            let yOffset = v * 1.0;
            const edgeBlend = smoothstep(0.65, 1.0, v);
            if (kind === 'central_incisor' || kind === 'lateral_incisor') {
                yOffset -= edgeBlend * 0.06 * (ct * ct);
            } else if (kind === 'canine') {
                yOffset += edgeBlend * 0.09 * Math.max(0, 1 - Math.abs(ct) * 1.15);
            } else if (kind === 'premolar') {
                const buccalCusp = st > 0 ? 0.075 * st * (1 - 0.5 * ct * ct) : 0;
                const lingualCusp = st < 0 ? 0.05 * (-st) * (1 - 0.5 * ct * ct) : 0;
                yOffset += edgeBlend * (buccalCusp + lingualCusp);
            } else {
                const cuspWave = Math.abs(ct) * Math.abs(st);
                yOffset += edgeBlend * 0.08 * Math.pow(cuspWave, 0.7);
            }

            const zCurve = (kind === 'central_incisor' || kind === 'lateral_incisor')
                ? 0.035 * (1 - Math.cos(v * Math.PI))
                : 0;

            positions.push(rx, yNeck + signY * yOffset, rz + zCurve);
            uvs.push(u, v);
        }
    }

    const rowStride = radialSegments + 1;
    for (let iy = 0; iy < heightSegments; iy++) {
        for (let ix = 0; ix < radialSegments; ix++) {
            const a = iy * rowStride + ix;
            const b = a + 1;
            const c = a + rowStride;
            const d = c + 1;
            // Verify outward normal: cross(b-a, c-a) points outward for upper
            if (isUpper) {
                indices.push(a, b, c);
                indices.push(b, d, c);
            } else {
                indices.push(a, c, b);
                indices.push(b, c, d);
            }
        }
    }

    // Closed occlusal/incisal cap with anatomical central fossa
    const centerIndex = positions.length / 3;
    const capDepth = (kind === 'molar' || kind === 'premolar') ? 0.90 : 0.985;
    positions.push(0, yNeck + signY * capDepth, 0);
    uvs.push(0.5, 1.0);

    const lastRowStart = heightSegments * rowStride;
    for (let ix = 0; ix < radialSegments; ix++) {
        const a = lastRowStart + ix;
        const b = lastRowStart + ix + 1;
        // Upper cap faces -Y (downward): cross(b-a, center-a) = (-sin,0,cos) × (-cos,0,-sin) = (0, -1, 0)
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
    const signY = isUpper ? 1 : -1; // roots extend UP for upper, DOWN for lower
    const yStart = isUpper ? 0.44 : -0.44;
    const baseVertOffset = positions.length / 3;

    for (let iy = 0; iy <= heightSegs; iy++) {
        const v = iy / heightSegs;
        // Smooth organic root taper ending in rounded apex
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
            // For upper root extending along +Y: cross(c-a, b-a) points outward -> (a, c, b)
            if (isUpper) {
                indices.push(a, c, b);
                indices.push(b, c, d);
            } else {
                indices.push(a, b, c);
                indices.push(b, d, c);
            }
        }
    }

    // Rounded apex cap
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
        // Upper apex faces +Y: (a, apex, b)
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
        appendTaperedRoot(positions, uvs, indices, isUpper, 0, -0.02, 0.25, 0.24, 1.05, 0.0, -0.08);
    } else if (kind === 'lateral_incisor') {
        appendTaperedRoot(positions, uvs, indices, isUpper, 0, -0.02, 0.21, 0.22, 0.98, -0.04, -0.08);
    } else if (kind === 'canine') {
        appendTaperedRoot(positions, uvs, indices, isUpper, 0, -0.02, 0.26, 0.28, 1.24, -0.03, -0.06);
    } else if (kind === 'premolar') {
        appendTaperedRoot(positions, uvs, indices, isUpper, 0, 0.14, 0.19, 0.16, 1.02, 0.0, 0.06);
        appendTaperedRoot(positions, uvs, indices, isUpper, 0, -0.14, 0.18, 0.16, 0.98, 0.0, -0.08);
    } else if (isUpper) {
        // Upper molar: 3 roots
        appendTaperedRoot(positions, uvs, indices, true, 0, -0.18, 0.20, 0.17, 1.12, 0.0, -0.12);
        appendTaperedRoot(positions, uvs, indices, true, 0.16, 0.14, 0.16, 0.16, 1.02, 0.08, 0.08);
        appendTaperedRoot(positions, uvs, indices, true, -0.16, 0.14, 0.16, 0.16, 1.00, -0.08, 0.08);
    } else {
        // Lower molar: 2 roots
        appendTaperedRoot(positions, uvs, indices, false, 0.18, 0, 0.16, 0.25, 1.06, 0.07, 0);
        appendTaperedRoot(positions, uvs, indices, false, -0.18, 0, 0.16, 0.25, 1.04, -0.08, 0);
    }

    const geom = new THREE.BufferGeometry();
    geom.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geom.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
    geom.setIndex(indices);
    geom.computeVertexNormals();
    return geom;
}

/**
 * Generates a realistic horseshoe-shaped alveolar gingiva (gum) ridge matching sampleArchCurve.
 * Properly wound OUTWARD and closed with watertight posterior end caps.
 * Positioned so only the cervical ~15% of tooth crowns tuck into the scalloped gingival margin,
 * leaving full crowns, selection rings, and overlays cleanly exposed while enclosing roots.
 */
export function createGingivaArchGeometry(
    jaw: 'upper' | 'lower',
    dentitionType: 'adult' | 'deciduous',
): THREE.BufferGeometry {
    const isUpper = jaw === 'upper';
    const isDeciduous = dentitionType === 'deciduous';
    const lengthSegments = 72;
    const tubeSegments = 22;

    const gumRadiusZ = isDeciduous ? 0.44 : 0.56;
    const gumHeight = isDeciduous ? 0.66 : 0.78;
    const centerBaseY = isUpper
        ? (isDeciduous ? 1.40 : 1.66)
        : (isDeciduous ? -1.40 : -1.66);
    const toothCountPerArch = isDeciduous ? 10 : 16;

    const positions: number[] = [];
    const uvs: number[] = [];
    const indices: number[] = [];

    for (let i = 0; i <= lengthSegments; i++) {
        const u = i / lengthSegments;
        const t = -1.03 + 2.06 * u;
        const sample = sampleArchCurve(Math.max(-1, Math.min(1, t)), jaw, dentitionType);
        const endTaper = 1 - 0.18 * smoothstep(0.88, 1.0, Math.abs(t));

        // Scalloped gingival margin aligned with tooth necks
        const scallop = Math.sin(u * Math.PI * toothCountPerArch) * 0.04;

        for (let j = 0; j <= tubeSegments; j++) {
            const v = j / tubeSegments;
            const phi = v * Math.PI * 2;
            const cp = Math.cos(phi);
            const sp = Math.sin(phi);

            // Smooth continuous transition from scalloped crest (near teeth) to wider alveolar base (no seam!)
            const tBase = isUpper ? (sp * 0.5 + 0.5) : (-sp * 0.5 + 0.5);
            const widthFactor = 0.88 + 0.34 * tBase;
            const localOut = cp * gumRadiusZ * widthFactor * endTaper;
            let localY = sp * gumHeight * endTaper;

            const crestWeight = Math.pow(Math.max(0, 1 - tBase), 1.6);
            localY += (isUpper ? -1 : 1) * scallop * crestWeight * (1 - Math.abs(cp) * 0.45);

            const buccalBulge = cp > 0 ? 0.07 * cp : 0;

            const px = sample.x + sample.nx * (localOut + buccalBulge);
            const pz = sample.z + sample.nz * (localOut + buccalBulge);
            const py = centerBaseY + localY;

            positions.push(px, py, pz);
            uvs.push(u, v);
        }
    }

    const rowStride = tubeSegments + 1;
    // Check winding: tangent along u (increasing t) points from right (-X) to left (+X).
    // Around phi=0 (outer buccal normal N), d/dphi points along +Y.
    // Tangent(u) × d/dphi(v) points along -N (INWARD), so d/dphi × Tangent(u) points OUTWARD.
    // Therefore (a, c, b) is INWARD; (a, b, c) with b = a+rowStride, c = a+1 gives (u × v) Wait:
    // Let's verify explicitly at t=0: Tangent(u) = (+1, 0, 0), phi=0 -> outward normal = (0, 0, +1), d/dphi = (0, +1, 0).
    // (b - a) = (+1, 0, 0), (c - a) = (0, +1, 0). cross(b - a, c - a) = (0, 0, +1) -> OUTWARD!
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

    // Watertight posterior end cap at i = 0 (right posterior, normal points along -Tangent(u))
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
    for (let j = 0; j < tubeSegments; j++) {
        indices.push(j, j + 1, startCapCenter);
    }

    // Watertight posterior end cap at i = lengthSegments (left posterior, normal points along +Tangent(u))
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
    for (let j = 0; j < tubeSegments; j++) {
        indices.push(endRow + j, endCapCenter, endRow + j + 1);
    }

    const geom = new THREE.BufferGeometry();
    geom.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geom.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
    geom.setIndex(indices);
    geom.computeVertexNormals();
    return geom;
}

/**
 * Generates a threaded titanium implant fixture + abutment post (normalized to upper tooth local space).
 * Abutment sits inside the crown (y = -0.35..+0.05) and threaded screw extends into the jawbone/root (y = +0.05..+1.30).
 * For lower teeth, DentalArchScene rotates X by Math.PI so threads always anchor inside bone!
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

/**
 * Generates a sleek metallic orthodontic bracket for labial surfaces.
 */
export function createOrthoBracketGeometry(): THREE.BufferGeometry {
    const geom = new THREE.BoxGeometry(0.30, 0.24, 0.14);
    return geom;
}

export function createLesionPatchGeometry(): THREE.BufferGeometry {
    return new THREE.SphereGeometry(0.16, 16, 12);
}

export function createSelectionRingGeometry(): THREE.BufferGeometry {
    const geom = new THREE.TorusGeometry(0.58, 0.046, 12, 32);
    geom.rotateX(Math.PI / 2);
    return geom;
}
