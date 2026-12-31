import type { ToothFinding, ToothFindingType, ToothRecord, ToothStatus } from './types';

export const ADULT_UPPER = [18, 17, 16, 15, 14, 13, 12, 11, 21, 22, 23, 24, 25, 26, 27, 28];
export const ADULT_LOWER = [48, 47, 46, 45, 44, 43, 42, 41, 31, 32, 33, 34, 35, 36, 37, 38];
export const DECIDUOUS_UPPER = [55, 54, 53, 52, 51, 61, 62, 63, 64, 65];
export const DECIDUOUS_LOWER = [85, 84, 83, 82, 81, 71, 72, 73, 74, 75];

export type ToothKind =
    | 'central_incisor'
    | 'lateral_incisor'
    | 'canine'
    | 'premolar'
    | 'molar';

export type ToothSurface = 'M' | 'O' | 'D' | 'B' | 'L' | 'I';

export type ChartViewStage = 'current' | 'combined' | 'after';

export type TreatmentVisualStyle =
    | 'implant'
    | 'crown'
    | 'veneer'
    | 'bridge'
    | 'orthodontics'
    | 'filling'
    | 'root_canal'
    | 'extraction_planned'
    | 'generic';

export const VITA_SHADE_HEX: Record<string, string> = {
    A1: '#f4efe1',
    A2: '#ece2c6',
    A3: '#e1d0a8',
    'A3.5': '#d6be8d',
    A4: '#c7a974',
    B1: '#f3f1e5',
    B2: '#e9e4c9',
    B3: '#ddd1a3',
    C1: '#e6e3d8',
    C2: '#d5cfbd',
    D2: '#e1dcd2',
    BL1: '#fafaf6',
    BL2: '#f5f5ee',
};

export interface ToothPlacement {
    tooth: number;
    jaw: 'upper' | 'lower';
    kind: ToothKind;
    t: number;
    halfT: number;
    x: number;
    y: number;
    z: number;
    rotY: number;
    tiltX: number;
    scaleX: number;
    scaleY: number;
    scaleZ: number;
    isRightSide: boolean;
}

export interface ArchCurveSample {
    x: number;
    z: number;
    rotY: number;
    nx: number;
    nz: number;
}

export interface ToothVisualState {
    isMissing: boolean;
    hasDecay: boolean;
    decaySurface: string | null;
    decaySurfaces: ToothSurface[];
    hasOldWork: boolean;
    treatmentStyle: TreatmentVisualStyle | null;
    fillingSurface: string | null;
    fillingSurfaces: ToothSurface[];
    hasOrthodontics: boolean;
    hasBridge: boolean;
    hasRootCanal: boolean;
    shadeHex: string | null;
    accentColor: string | null;
    status: ToothStatus | null;
    recordCount: number;
}

const VALID_SURFACES = new Set<ToothSurface>(['M', 'O', 'D', 'B', 'L', 'I']);

export function parseSurfaces(surface: string | null | undefined): ToothSurface[] {
    if (!surface) return [];
    const seen = new Set<ToothSurface>();
    const out: ToothSurface[] = [];
    for (const ch of surface.toUpperCase()) {
        if (VALID_SURFACES.has(ch as ToothSurface) && !seen.has(ch as ToothSurface)) {
            seen.add(ch as ToothSurface);
            out.push(ch as ToothSurface);
        }
    }
    return out;
}

export function getToothKind(tooth: number): ToothKind {
    const unit = tooth % 10;
    const isDeciduous = tooth >= 51;
    if (isDeciduous) {
        if (unit === 1) return 'central_incisor';
        if (unit === 2) return 'lateral_incisor';
        if (unit === 3) return 'canine';
        return 'molar';
    }
    if (unit === 1) return 'central_incisor';
    if (unit === 2) return 'lateral_incisor';
    if (unit === 3) return 'canine';
    if (unit === 4 || unit === 5) return 'premolar';
    return 'molar';
}

export function getToothName(tooth: number, isAr: boolean): string {
    const q = Math.floor(tooth / 10);
    const unit = tooth % 10;
    const isDeciduous = q >= 5;
    const isUpper = q === 1 || q === 2 || q === 5 || q === 6;
    const isRight = q === 1 || q === 4 || q === 5 || q === 8;

    const sideEn = isRight ? 'Right' : 'Left';
    const sideAr = isRight ? 'الأيمن' : 'الأيسر';
    const jawEn = isUpper ? 'Upper' : 'Lower';
    const jawAr = isUpper ? 'العلوي' : 'السفلي';

    if (isDeciduous) {
        const typeEn: Record<number, string> = {
            1: 'Primary Central Incisor',
            2: 'Primary Lateral Incisor',
            3: 'Primary Canine',
            4: 'Primary First Molar',
            5: 'Primary Second Molar',
        };
        const typeAr: Record<number, string> = {
            1: 'قاطع مركزي لبني',
            2: 'قاطع جانبي لبني',
            3: 'ناب لبني',
            4: 'ضرس أول لبني',
            5: 'ضرس ثانٍ لبني',
        };
        return isAr
            ? `${typeAr[unit] ?? 'سن لبني'} ${jawAr} ${sideAr}`
            : `${jawEn} ${sideEn} ${typeEn[unit] ?? 'Primary Tooth'}`;
    }

    const typeEn: Record<number, string> = {
        1: 'Central Incisor',
        2: 'Lateral Incisor',
        3: 'Canine',
        4: 'First Premolar',
        5: 'Second Premolar',
        6: 'First Molar',
        7: 'Second Molar',
        8: 'Third Molar (Wisdom)',
    };
    const typeAr: Record<number, string> = {
        1: 'قاطع مركزي',
        2: 'قاطع جانبي',
        3: 'ناب',
        4: 'ضاحك أول',
        5: 'ضاحك ثانٍ',
        6: 'ضرس أول',
        7: 'ضرس ثانٍ',
        8: 'ضرس العقل',
    };

    return isAr
        ? `${typeAr[unit] ?? 'سن'} ${jawAr} ${sideAr}`
        : `${jawEn} ${sideEn} ${typeEn[unit] ?? 'Tooth'}`;
}

export function findingLabel(type: ToothFindingType, isAr: boolean): string {
    if (isAr) {
        return type === 'decay' ? 'تسوس' : type === 'missing' ? 'سن مفقود' : 'شغل قديم';
    }
    return type === 'decay' ? 'Decay' : type === 'missing' ? 'Missing Tooth' : 'Old Work';
}

interface ToothDims {
    w: number;
    h: number;
    d: number;
}

function getToothDimensions(tooth: number): ToothDims {
    const q = Math.floor(tooth / 10);
    const unit = tooth % 10;
    const isUpper = q === 1 || q === 2 || q === 5 || q === 6;
    const isDeciduous = q >= 5;

    if (isDeciduous) {
        if (unit === 1) return isUpper ? { w: 0.56, h: 0.72, d: 0.42 } : { w: 0.42, h: 0.66, d: 0.38 };
        if (unit === 2) return isUpper ? { w: 0.48, h: 0.68, d: 0.40 } : { w: 0.44, h: 0.66, d: 0.39 };
        if (unit === 3) return { w: 0.54, h: 0.76, d: 0.46 };
        if (unit === 4) return isUpper ? { w: 0.68, h: 0.64, d: 0.66 } : { w: 0.72, h: 0.62, d: 0.62 };
        return isUpper ? { w: 0.80, h: 0.64, d: 0.74 } : { w: 0.82, h: 0.62, d: 0.70 };
    }

    if (isUpper) {
        switch (unit) {
            case 1: return { w: 0.78, h: 1.00, d: 0.50 };
            case 2: return { w: 0.58, h: 0.88, d: 0.46 };
            case 3: return { w: 0.66, h: 1.02, d: 0.58 };
            case 4: return { w: 0.62, h: 0.84, d: 0.68 };
            case 5: return { w: 0.60, h: 0.82, d: 0.66 };
            case 6: return { w: 0.90, h: 0.78, d: 0.84 };
            case 7: return { w: 0.82, h: 0.74, d: 0.78 };
            default: return { w: 0.74, h: 0.68, d: 0.70 };
        }
    }

    switch (unit) {
        case 1: return { w: 0.48, h: 0.84, d: 0.44 };
        case 2: return { w: 0.52, h: 0.86, d: 0.46 };
        case 3: return { w: 0.60, h: 0.96, d: 0.56 };
        case 4: return { w: 0.60, h: 0.84, d: 0.62 };
        case 5: return { w: 0.62, h: 0.82, d: 0.64 };
        case 6: return { w: 0.92, h: 0.76, d: 0.82 };
        case 7: return { w: 0.84, h: 0.72, d: 0.78 };
        default: return { w: 0.76, h: 0.68, d: 0.72 };
    }
}

/**
 * Evaluates a smooth horseshoe-shaped dental arch curve for t in [-1, 1].
 * t = -1 -> patient's right posterior (-X), t = 0 -> anterior midline (+Z), t = +1 -> patient's left posterior (+X).
 */
export function sampleArchCurve(
    t: number,
    jaw: 'upper' | 'lower',
    dentitionType: 'adult' | 'deciduous',
): ArchCurveSample {
    const isUpper = jaw === 'upper';
    const isDeciduous = dentitionType === 'deciduous';

    const halfWidth = isDeciduous
        ? (isUpper ? 2.48 : 2.32)
        : (isUpper ? 3.22 : 2.98);
    const depth = isDeciduous
        ? (isUpper ? 2.35 : 2.15)
        : (isUpper ? 4.35 : 4.05);
    const anteriorShift = isDeciduous
        ? (isUpper ? 1.60 : 1.46)
        : (isUpper ? 2.14 : 1.94);

    // Arch profile: rounded anterior incisors blending smoothly into slightly flared buccal posterior segments
    const absT = Math.abs(t);
    const sign = t < 0 ? -1 : 1;
    const x = sign * halfWidth * Math.pow(Math.sin(absT * Math.PI * 0.5), 0.84);
    const z = anteriorShift - depth * Math.pow(absT, 1.82);

    // Numerical derivative for outward normal & Y rotation
    const eps = 0.002;
    const t0 = Math.max(-1, t - eps);
    const t1 = Math.min(1, t + eps);
    const x0 = (t0 < 0 ? -1 : 1) * halfWidth * Math.pow(Math.sin(Math.abs(t0) * Math.PI * 0.5), 0.84);
    const z0 = anteriorShift - depth * Math.pow(Math.abs(t0), 1.82);
    const x1 = (t1 < 0 ? -1 : 1) * halfWidth * Math.pow(Math.sin(Math.abs(t1) * Math.PI * 0.5), 0.84);
    const z1 = anteriorShift - depth * Math.pow(Math.abs(t1), 1.82);

    const tx = x1 - x0;
    const tz = z1 - z0;
    // Outward normal pointing away from tongue/palate center
    let nx = -tz;
    let nz = tx;
    const len = Math.hypot(nx, nz) || 1;
    nx /= len;
    nz /= len;

    // At t = 0 (midline), outward normal must point toward +Z
    if (absT < 0.02 && nz < 0) {
        nx = -nx;
        nz = -nz;
    }

    const rotY = Math.atan2(nx, nz);

    return { x, z, rotY, nx, nz };
}

function layoutSingleArch(
    teeth: number[],
    jaw: 'upper' | 'lower',
    dentitionType: 'adult' | 'deciduous',
): ToothPlacement[] {
    const isUpper = jaw === 'upper';
    const baseGap = dentitionType === 'deciduous' ? 0.022 : 0.012;

    // Sample arc length table so teeth are spaced by true anatomical widths
    const samples = 240;
    const arcT: number[] = [];
    const arcS: number[] = [];
    let totalLen = 0;
    let prev = sampleArchCurve(0, jaw, dentitionType);
    arcT.push(0);
    arcS.push(0);

    for (let i = 1; i <= samples; i++) {
        const t = i / samples;
        const cur = sampleArchCurve(t, jaw, dentitionType);
        totalLen += Math.hypot(cur.x - prev.x, cur.z - prev.z);
        arcT.push(t);
        arcS.push(totalLen);
        prev = cur;
    }

    const tForArcLength = (s: number): number => {
        const clamped = Math.max(0, Math.min(totalLen, s));
        for (let i = 1; i < arcS.length; i++) {
            if (arcS[i] >= clamped) {
                const span = arcS[i] - arcS[i - 1] || 1;
                const f = (clamped - arcS[i - 1]) / span;
                return arcT[i - 1] + (arcT[i] - arcT[i - 1]) * f;
            }
        }
        return 1;
    };

    const halfCount = teeth.length / 2;
    const leftHalf = teeth.slice(halfCount); // midline -> left posterior (21..28 or 31..38)
    const rightHalf = teeth.slice(0, halfCount).reverse(); // midline -> right posterior (11..18 or 41..48)

    const sideTotalWidth = (half: number[]): number =>
        half.reduce((sum, tooth, idx) => sum + getToothDimensions(tooth).w + (idx < half.length - 1 ? baseGap : 0), 0);

    const maxWidth = Math.max(sideTotalWidth(leftHalf), sideTotalWidth(rightHalf));
    const usableLen = totalLen * 0.94;
    const fitScale = maxWidth > usableLen ? usableLen / maxWidth : 1;

    const placements: ToothPlacement[] = [];
    const buildHalf = (half: number[], sign: 1 | -1) => {
        let cursor = (baseGap * 0.5) * fitScale;
        for (const tooth of half) {
            const dims = getToothDimensions(tooth);
            const effW = dims.w * fitScale;
            const sMid = cursor + effW * 0.5;
            const t = sign * tForArcLength(sMid);
            const tStart = tForArcLength(cursor);
            const tEnd = tForArcLength(cursor + effW);
            const halfT = Math.max(0.015, Math.abs(tEnd - tStart) * 0.5);
            const pt = sampleArchCurve(t, jaw, dentitionType);
            const unit = tooth % 10;

            // Gentle curve of Spee + natural smile-arc vertical rhythm + anterior proclination
            const curveOfSpee = Math.sin(Math.abs(t) * Math.PI) * (dentitionType === 'deciduous' ? 0.04 : 0.08);
            let baseY = isUpper
                ? (dentitionType === 'deciduous' ? 0.46 : 0.56) + curveOfSpee
                : (dentitionType === 'deciduous' ? -0.46 : -0.56) - curveOfSpee;

            if (isUpper && unit === 2) {
                baseY += 0.045;
            } else if (isUpper && unit === 3) {
                baseY -= 0.01;
            }

            const tiltX = unit <= 2
                ? (isUpper ? -0.14 : 0.10)
                : unit === 3
                    ? (isUpper ? -0.08 : 0.06)
                    : 0;

            placements.push({
                tooth,
                jaw,
                kind: getToothKind(tooth),
                t,
                halfT,
                x: pt.x,
                y: baseY,
                z: pt.z,
                rotY: pt.rotY,
                tiltX,
                scaleX: effW,
                scaleY: dims.h,
                scaleZ: dims.d * fitScale,
                isRightSide: sign === -1,
            });

            cursor += effW + baseGap * fitScale;
        }
    };

    buildHalf(rightHalf, -1);
    buildHalf(leftHalf, 1);

    return placements;
}

export function computeArchLayout(dentitionType: 'adult' | 'deciduous'): ToothPlacement[] {
    const isDeciduous = dentitionType === 'deciduous';
    const upper = isDeciduous ? DECIDUOUS_UPPER : ADULT_UPPER;
    const lower = isDeciduous ? DECIDUOUS_LOWER : ADULT_LOWER;
    return [
        ...layoutSingleArch(upper, 'upper', dentitionType),
        ...layoutSingleArch(lower, 'lower', dentitionType),
    ];
}

function detectTreatmentStyle(record: ToothRecord): TreatmentVisualStyle {
    const cat = (record.procedure_category ?? '').toLowerCase();
    const name = record.procedure_name.toLowerCase();
    const hay = `${cat} ${name}`;

    if (hay.includes('implant') || hay.includes('زراع')) return 'implant';
    if (hay.includes('bridge') || hay.includes('pontic') || hay.includes('جسر')) return 'bridge';
    if (hay.includes('ortho') || hay.includes('brace') || hay.includes('aligner') || hay.includes('تقويم')) return 'orthodontics';
    if (hay.includes('veneer') || hay.includes('فينير') || hay.includes('قشرة')) return 'veneer';
    if (hay.includes('crown') || hay.includes('تاج') || hay.includes('زيركون') || hay.includes('zircon')) return 'crown';
    if (hay.includes('endo') || hay.includes('root canal') || hay.includes('عصب')) return 'root_canal';
    if (hay.includes('restor') || hay.includes('fill') || hay.includes('composite') || hay.includes('حشو') || hay.includes('كمبوزيت')) {
        return 'filling';
    }
    if (hay.includes('extract') || hay.includes('خلع') || hay.includes('surgery')) return 'extraction_planned';
    return 'generic';
}

export function classifyToothVisualState(
    records: ToothRecord[],
    findings: ToothFinding[],
    previewShade?: string | null,
    viewStage: ChartViewStage = 'combined',
): ToothVisualState {
    const decayFindings = findings.filter((f) => f.finding_type === 'decay');
    const rawIsMissing = findings.some((f) => f.finding_type === 'missing');
    const rawHasOldWork = findings.some((f) => f.finding_type === 'old_work');

    const decaySurfaceSet = new Set<ToothSurface>();
    for (const f of decayFindings) {
        const parsed = parseSurfaces(f.surface);
        if (parsed.length === 0) decaySurfaceSet.add('O');
        else parsed.forEach((s) => decaySurfaceSet.add(s));
    }

    if (viewStage === 'current') {
        const previewHex = previewShade ? (VITA_SHADE_HEX[previewShade.toUpperCase()] ?? null) : null;
        return {
            isMissing: rawIsMissing,
            hasDecay: decayFindings.length > 0,
            decaySurface: decayFindings[0]?.surface ?? null,
            decaySurfaces: Array.from(decaySurfaceSet),
            hasOldWork: rawHasOldWork,
            treatmentStyle: null,
            fillingSurface: null,
            fillingSurfaces: [],
            hasOrthodontics: false,
            hasBridge: false,
            hasRootCanal: false,
            shadeHex: previewHex,
            accentColor: null,
            status: null,
            recordCount: 0,
        };
    }

    const latest = records[0] ?? null;
    const implantRec = records.find((r) => detectTreatmentStyle(r) === 'implant');
    const bridgeRec = records.find((r) => detectTreatmentStyle(r) === 'bridge');
    const orthoRec = records.find((r) => detectTreatmentStyle(r) === 'orthodontics');
    const crownRec = records.find((r) => detectTreatmentStyle(r) === 'crown');
    const veneerRec = records.find((r) => detectTreatmentStyle(r) === 'veneer');
    const rctRec = records.find((r) => detectTreatmentStyle(r) === 'root_canal');
    const fillingRecs = records.filter((r) => detectTreatmentStyle(r) === 'filling');
    const fillingRec = fillingRecs[0] ?? null;
    const extractRec = records.find((r) => detectTreatmentStyle(r) === 'extraction_planned');

    const fillingSurfaceSet = new Set<ToothSurface>();
    for (const r of fillingRecs) {
        const parsed = parseSurfaces(r.surface);
        if (parsed.length === 0) fillingSurfaceSet.add('O');
        else parsed.forEach((s) => fillingSurfaceSet.add(s));
    }

    let treatmentStyle: TreatmentVisualStyle | null = null;
    if (implantRec) treatmentStyle = 'implant';
    else if (bridgeRec) treatmentStyle = 'bridge';
    else if (crownRec) treatmentStyle = 'crown';
    else if (veneerRec) treatmentStyle = 'veneer';
    else if (rctRec) treatmentStyle = 'root_canal';
    else if (fillingRec) treatmentStyle = 'filling';
    else if (extractRec) treatmentStyle = 'extraction_planned';
    else if (orthoRec) treatmentStyle = 'orthodontics';
    else if (latest) treatmentStyle = 'generic';

    const isAfter = viewStage === 'after';
    const hasAnyTreatment = records.length > 0;
    const isMissing = isAfter && (implantRec || bridgeRec)
        ? false
        : rawIsMissing;
    const hasDecay = isAfter && hasAnyTreatment ? false : decayFindings.length > 0;
    const hasOldWork = isAfter && hasAnyTreatment ? false : rawHasOldWork;

    const shadeCode = previewShade || crownRec?.shade || bridgeRec?.shade || veneerRec?.shade || latest?.shade || null;
    const shadeHex = shadeCode ? (VITA_SHADE_HEX[shadeCode.toUpperCase()] ?? null) : null;

    return {
        isMissing,
        hasDecay,
        decaySurface: decayFindings[0]?.surface ?? null,
        decaySurfaces: hasDecay ? Array.from(decaySurfaceSet) : [],
        hasOldWork,
        treatmentStyle,
        fillingSurface: fillingRec?.surface ?? null,
        fillingSurfaces: Array.from(fillingSurfaceSet),
        hasOrthodontics: Boolean(orthoRec),
        hasBridge: Boolean(bridgeRec),
        hasRootCanal: Boolean(rctRec),
        shadeHex,
        accentColor: latest?.color_code ?? null,
        status: isAfter ? null : (latest?.status ?? null),
        recordCount: records.length,
    };
}
