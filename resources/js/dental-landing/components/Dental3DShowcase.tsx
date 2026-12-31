import React, { Suspense, useEffect, useMemo, useRef, useState } from 'react';
import { motion } from 'framer-motion';
import {
    ArrowRight,
    Baby,
    Box,
    Eye,
    Layers,
    Palette,
    RotateCcw,
    ScanLine,
    Sparkles,
    Trash2,
} from 'lucide-react';
import { getToothName, VITA_SHADE_HEX } from '../../dental/dentalAnatomy';
import type { ToothFinding, ToothFindingType, ToothRecord } from '../../dental/types';
import { MiniFdiChart, money } from './Mockups';
import type { LandingPageProps } from './types';

const DentalChart3D = React.lazy(() => import('../../dental/components/DentalChart3D'));

type ScenarioId = 'smile' | 'ortho' | 'pediatric';

interface DemoScenarioData {
    dentition: 'adult' | 'deciduous';
    selectedTooth: number;
    records: ToothRecord[];
    findings: ToothFinding[];
}

const DEMO_SHADES = ['BL1', 'A1', 'A2', 'A3', 'B1', 'C2'];

function buildScenario(id: ScenarioId, isAr: boolean): DemoScenarioData {
    if (id === 'ortho') {
        const orthoTeeth = [15, 14, 13, 12, 11, 21, 22, 23, 24, 25];
        const records: ToothRecord[] = orthoTeeth.map((tooth, idx) => ({
            id: 200 + idx,
            tooth_number: tooth,
            surface: null,
            procedure_id: 7,
            procedure_name: isAr ? 'تقويم أسنان' : 'Orthodontic Braces',
            procedure_category: 'orthodontics',
            color_code: '#06b6d4',
            status: 'in_progress',
            price: 180,
            shade: null,
            notes: null,
        }));
        records.push({
            id: 250,
            tooth_number: 46,
            surface: 'O',
            procedure_id: 4,
            procedure_name: isAr ? 'حشوة كمبوزيت' : 'Composite Filling',
            procedure_category: 'restorative',
            color_code: '#38bdf8',
            status: 'planned',
            price: 120,
            shade: 'A2',
            notes: null,
        });
        return {
            dentition: 'adult',
            selectedTooth: 11,
            records,
            findings: [
                {
                    id: 300,
                    tooth_number: 16,
                    finding_type: 'decay',
                    surface: 'O',
                    notes: isAr ? 'تسوس إطباقي' : 'Occlusal caries',
                },
            ],
        };
    }

    if (id === 'pediatric') {
        return {
            dentition: 'deciduous',
            selectedTooth: 55,
            records: [
                {
                    id: 401,
                    tooth_number: 55,
                    surface: 'MO',
                    procedure_id: 4,
                    procedure_name: isAr ? 'حشوة أطفال' : 'Pediatric Composite',
                    procedure_category: 'restorative',
                    color_code: '#38bdf8',
                    status: 'planned',
                    price: 90,
                    shade: 'A1',
                    notes: null,
                },
                {
                    id: 402,
                    tooth_number: 75,
                    surface: null,
                    procedure_id: 3,
                    procedure_name: isAr ? 'علاج عصب لبني' : 'Pulpotomy / Root Canal',
                    procedure_category: 'endodontics',
                    color_code: '#f43f5e',
                    status: 'in_progress',
                    price: 140,
                    shade: null,
                    notes: null,
                },
            ],
            findings: [
                {
                    id: 451,
                    tooth_number: 55,
                    finding_type: 'decay',
                    surface: 'MO',
                    notes: isAr ? 'تسوس عميق' : 'Deep caries',
                },
                {
                    id: 452,
                    tooth_number: 61,
                    finding_type: 'missing',
                    surface: null,
                    notes: isAr ? 'تبديل طبيعي' : 'Naturally shed',
                },
            ],
        };
    }

    return {
        dentition: 'adult',
        selectedTooth: 11,
        records: [
            {
                id: 101,
                tooth_number: 11,
                surface: null,
                procedure_id: 1,
                procedure_name: isAr ? 'تاج زيركون' : 'Zirconia Crown',
                procedure_category: 'prosthodontics',
                color_code: '#a78bfa',
                status: 'planned',
                price: 450,
                shade: 'A2',
                notes: null,
            },
            {
                id: 102,
                tooth_number: 21,
                surface: null,
                procedure_id: 2,
                procedure_name: isAr ? 'فينير إيماكس' : 'E-Max Veneer',
                procedure_category: 'cosmetic',
                color_code: '#f43f5e',
                status: 'completed',
                price: 400,
                shade: 'BL1',
                notes: null,
            },
            {
                id: 103,
                tooth_number: 36,
                surface: null,
                procedure_id: 5,
                procedure_name: isAr ? 'زرعة تيتانيوم' : 'Titanium Implant',
                procedure_category: 'implant',
                color_code: '#0ea5e9',
                status: 'in_progress',
                price: 1100,
                shade: 'A2',
                notes: null,
            },
            {
                id: 104,
                tooth_number: 46,
                surface: null,
                procedure_id: 3,
                procedure_name: isAr ? 'علاج عصب' : 'Root Canal Treatment',
                procedure_category: 'endodontics',
                color_code: '#f43f5e',
                status: 'planned',
                price: 300,
                shade: null,
                notes: null,
            },
            {
                id: 105,
                tooth_number: 26,
                surface: 'MOD',
                procedure_id: 4,
                procedure_name: isAr ? 'حشوة كمبوزيت' : 'Composite Filling',
                procedure_category: 'restorative',
                color_code: '#38bdf8',
                status: 'planned',
                price: 140,
                shade: 'A2',
                notes: null,
            },
            {
                id: 106,
                tooth_number: 44,
                surface: null,
                procedure_id: 6,
                procedure_name: isAr ? 'جسر زيركون' : 'Zirconia Bridge',
                procedure_category: 'prosthodontics',
                color_code: '#8b5cf6',
                status: 'planned',
                price: 450,
                shade: 'A2',
                notes: null,
            },
            {
                id: 107,
                tooth_number: 45,
                surface: null,
                procedure_id: 6,
                procedure_name: isAr ? 'جسر زيركون' : 'Zirconia Bridge',
                procedure_category: 'prosthodontics',
                color_code: '#8b5cf6',
                status: 'planned',
                price: 450,
                shade: 'A2',
                notes: null,
            },
        ],
        findings: [
            {
                id: 151,
                tooth_number: 16,
                finding_type: 'decay',
                surface: 'MOD',
                notes: isAr ? 'تسوس MOD' : 'MOD caries',
            },
            {
                id: 152,
                tooth_number: 36,
                finding_type: 'missing',
                surface: null,
                notes: isAr ? 'سن مفقود' : 'Missing molar',
            },
            {
                id: 153,
                tooth_number: 14,
                finding_type: 'old_work',
                surface: null,
                notes: isAr ? 'حشوة قديمة' : 'Old restoration',
            },
        ],
    };
}

export function Dental3DShowcase({ locale, t, currency, trialUrl }: LandingPageProps) {
    const isAr = locale === 'ar';
    const s = t.showcase3d;
    const nextIdRef = useRef(1000);

    const [scenarioId, setScenarioId] = useState<ScenarioId>('smile');
    const [demo, setDemo] = useState<DemoScenarioData>(() => buildScenario('smile', isAr));
    const [previewShade, setPreviewShade] = useState<string | null>(null);
    const [webglUnavailable, setWebglUnavailable] = useState(false);

    // Refresh localized demo procedure/finding labels when switching EN/AR
    useEffect(() => {
        setDemo(buildScenario(scenarioId, isAr));
        setPreviewShade(null);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [isAr]);

    const switchScenario = (nextId: ScenarioId) => {
        setScenarioId(nextId);
        setDemo(buildScenario(nextId, isAr));
        setPreviewShade(null);
    };

    const recordsByTooth = useMemo(() => {
        const map = new Map<number, ToothRecord[]>();
        for (const r of demo.records) {
            const list = map.get(r.tooth_number) ?? [];
            list.push(r);
            map.set(r.tooth_number, list);
        }
        return map;
    }, [demo.records]);

    const findingsByTooth = useMemo(() => {
        const map = new Map<number, ToothFinding[]>();
        for (const f of demo.findings) {
            const list = map.get(f.tooth_number) ?? [];
            list.push(f);
            map.set(f.tooth_number, list);
        }
        return map;
    }, [demo.findings]);

    const totalAmount = useMemo(
        () => demo.records.reduce((sum, r) => sum + r.price, 0),
        [demo.records],
    );

    const addQuickRecord = (
        kind: 'crown' | 'implant' | 'rct' | 'filling',
    ) => {
        const tooth = demo.selectedTooth;
        const id = nextIdRef.current++;
        const template: Record<typeof kind, Omit<ToothRecord, 'id' | 'tooth_number'>> = {
            crown: {
                surface: null,
                procedure_id: 1,
                procedure_name: isAr ? 'تاج زيركون' : 'Zirconia Crown',
                procedure_category: 'prosthodontics',
                color_code: '#a78bfa',
                status: 'planned',
                price: 450,
                shade: previewShade ?? 'A2',
                notes: null,
            },
            implant: {
                surface: null,
                procedure_id: 5,
                procedure_name: isAr ? 'زرعة تيتانيوم' : 'Titanium Implant',
                procedure_category: 'implant',
                color_code: '#0ea5e9',
                status: 'in_progress',
                price: 1100,
                shade: previewShade ?? 'A2',
                notes: null,
            },
            rct: {
                surface: null,
                procedure_id: 3,
                procedure_name: isAr ? 'علاج عصب' : 'Root Canal Treatment',
                procedure_category: 'endodontics',
                color_code: '#f43f5e',
                status: 'planned',
                price: 300,
                shade: null,
                notes: null,
            },
            filling: {
                surface: 'MOD',
                procedure_id: 4,
                procedure_name: isAr ? 'حشوة كمبوزيت' : 'Composite Filling',
                procedure_category: 'restorative',
                color_code: '#38bdf8',
                status: 'planned',
                price: 140,
                shade: previewShade ?? 'A2',
                notes: null,
            },
        };

        setDemo((prev) => ({
            ...prev,
            records: [
                { id, tooth_number: tooth, ...template[kind] },
                ...prev.records.filter(
                    (r) => !(r.tooth_number === tooth && r.procedure_category === template[kind].procedure_category),
                ),
            ],
        }));
    };

    const toggleQuickFinding = (type: ToothFindingType) => {
        const tooth = demo.selectedTooth;
        setDemo((prev) => {
            const exists = prev.findings.find(
                (f) => f.tooth_number === tooth && f.finding_type === type,
            );
            if (exists) {
                return {
                    ...prev,
                    findings: prev.findings.filter((f) => f.id !== exists.id),
                };
            }
            const id = nextIdRef.current++;
            return {
                ...prev,
                findings: [
                    ...prev.findings,
                    {
                        id,
                        tooth_number: tooth,
                        finding_type: type,
                        surface: type === 'decay' ? 'MOD' : null,
                        notes: null,
                    },
                ],
            };
        });
    };

    const clearSelectedTooth = () => {
        const tooth = demo.selectedTooth;
        setDemo((prev) => ({
            ...prev,
            records: prev.records.filter((r) => r.tooth_number !== tooth),
            findings: prev.findings.filter((f) => f.tooth_number !== tooth),
        }));
        setPreviewShade(null);
    };

    const applyShade = (shade: string) => {
        setPreviewShade(shade);
        const tooth = demo.selectedTooth;
        setDemo((prev) => ({
            ...prev,
            records: prev.records.map((r) =>
                r.tooth_number === tooth ? { ...r, shade } : r,
            ),
        }));
    };

    const selectedRecords = recordsByTooth.get(demo.selectedTooth) ?? [];
    const selectedFindings = findingsByTooth.get(demo.selectedTooth) ?? [];

    const highlightIcons = [Eye, Sparkles, Palette, Baby, Layers, ScanLine];
    const currencyCode = currency === '$' ? 'USD' : currency;

    return (
        <section
            id="demo-3d"
            className="scroll-mt-20 relative overflow-hidden bg-slate-950 py-16 text-white sm:py-24"
            aria-labelledby="dl-3d-title"
        >
            <div
                className="pointer-events-none absolute inset-0"
                style={{
                    background:
                        'radial-gradient(circle at 20% 18%, rgba(56,189,248,0.16) 0%, transparent 45%), radial-gradient(circle at 82% 24%, rgba(244,63,94,0.14) 0%, transparent 42%), radial-gradient(circle at 50% 90%, rgba(16,185,129,0.08) 0%, transparent 45%)',
                }}
                aria-hidden="true"
            />

            <div className="relative mx-auto max-w-6xl px-4 sm:px-6">
                {/* Section Header */}
                <motion.div
                    initial={{ opacity: 0, y: 20 }}
                    whileInView={{ opacity: 1, y: 0 }}
                    viewport={{ once: true }}
                    transition={{ duration: 0.45 }}
                    className="mx-auto max-w-3xl text-center"
                >
                    <span className="inline-flex items-center gap-2 rounded-full border border-sky-400/30 bg-sky-500/10 px-3.5 py-1.5 text-[11px] font-extrabold uppercase tracking-wider text-sky-300">
                        <span className="dl-live-dot h-1.5 w-1.5 rounded-full bg-sky-400" aria-hidden="true" />
                        {s.eyebrow}
                    </span>
                    <h2 id="dl-3d-title" className="dl-display mt-4 text-3xl font-extrabold leading-tight text-white sm:text-4xl lg:text-[2.65rem]">
                        {s.title}
                    </h2>
                    <p className="mx-auto mt-3 max-w-2xl text-base leading-relaxed text-slate-300">
                        {s.sub}
                    </p>
                </motion.div>

                {/* Scenario Switcher Bar */}
                <div className="mt-8 flex flex-wrap items-center justify-between gap-3">
                    <div className="inline-flex flex-wrap items-center gap-1.5 rounded-2xl border border-slate-800 bg-slate-900/90 p-1.5">
                        {(['smile', 'ortho', 'pediatric'] as ScenarioId[]).map((id) => {
                            const active = scenarioId === id;
                            return (
                                <button
                                    key={id}
                                    type="button"
                                    onClick={() => switchScenario(id)}
                                    className={`inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-bold transition ${
                                        active
                                            ? 'bg-gradient-to-r from-sky-500 to-cyan-500 text-white shadow-md shadow-sky-500/25'
                                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                                    }`}
                                >
                                    <Box className="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                    {s.scenarios[id]}
                                </button>
                            );
                        })}
                    </div>

                    <div className="flex items-center gap-2">
                        <span className="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/25 bg-emerald-500/10 px-3 py-1 text-[11px] font-bold text-emerald-300">
                            <span className="h-1.5 w-1.5 rounded-full bg-emerald-400" aria-hidden="true" />
                            {s.liveBadge}
                        </span>
                        <button
                            type="button"
                            onClick={() => switchScenario(scenarioId)}
                            className="inline-flex items-center gap-1.5 rounded-xl border border-slate-700 bg-slate-900 px-3 py-1.5 text-xs font-semibold text-slate-200 transition hover:bg-slate-800"
                        >
                            <RotateCcw className="h-3.5 w-3.5" aria-hidden="true" />
                            {s.reset}
                        </button>
                    </div>
                </div>

                {/* Live 3D Stage + Interactive Sandbox */}
                <div className="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-12">
                    <div className="lg:col-span-8">
                        {!webglUnavailable ? (
                            <Suspense
                                fallback={
                                    <div className="flex h-[460px] flex-col items-center justify-center gap-3 rounded-2xl border border-slate-800 bg-slate-900/80 text-sm font-medium text-slate-300">
                                        <Box className="h-7 w-7 animate-pulse text-sky-400" aria-hidden="true" />
                                        {s.loading}
                                    </div>
                                }
                            >
                                <DentalChart3D
                                    dentitionType={demo.dentition}
                                    isAr={isAr}
                                    currency={currencyCode}
                                    selectedTooth={demo.selectedTooth}
                                    recordsByTooth={recordsByTooth}
                                    findingsByTooth={findingsByTooth}
                                    previewShade={previewShade}
                                    onSelectTooth={(tooth) => {
                                        setDemo((prev) => ({ ...prev, selectedTooth: tooth }));
                                        setPreviewShade(null);
                                    }}
                                    onWebGLUnavailable={() => setWebglUnavailable(true)}
                                />
                            </Suspense>
                        ) : (
                            <div className="rounded-2xl border border-slate-800 bg-slate-900 p-6">
                                <p className="mb-4 text-center text-xs font-semibold text-amber-300">
                                    {s.webglFallback}
                                </p>
                                <div className="rounded-xl bg-white p-4">
                                    <MiniFdiChart highlighted={demo.records.map((r) => r.tooth_number)} />
                                </div>
                            </div>
                        )}
                    </div>

                    {/* Interactive Controls Panel */}
                    <div className="flex flex-col justify-between gap-4 rounded-2xl border border-slate-800 bg-slate-900/90 p-5 shadow-xl lg:col-span-4">
                        <div className="space-y-4">
                            {/* Selected Tooth Header */}
                            <div className="flex items-start justify-between gap-2 border-b border-slate-800 pb-3.5">
                                <div className="flex items-center gap-2.5 min-w-0">
                                    <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-500 text-sm font-extrabold text-white shadow-md shadow-sky-500/30">
                                        #{demo.selectedTooth}
                                    </span>
                                    <div className="min-w-0">
                                        <p className="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                            {s.inspector.selectedLabel}
                                        </p>
                                        <h3 className="truncate text-sm font-extrabold text-white">
                                            {getToothName(demo.selectedTooth, isAr)}
                                        </h3>
                                    </div>
                                </div>
                                {(selectedRecords.length > 0 || selectedFindings.length > 0) && (
                                    <button
                                        type="button"
                                        onClick={clearSelectedTooth}
                                        title={s.inspector.clearTooth}
                                        className="rounded-lg border border-slate-700 bg-slate-800 p-1.5 text-slate-300 transition hover:border-rose-500/60 hover:text-rose-300"
                                    >
                                        <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                                    </button>
                                )}
                            </div>

                            {/* Live VITA Crown Shade Picker */}
                            <div>
                                <div className="mb-2 flex items-center justify-between">
                                    <span className="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                        {s.inspector.shadeTitle}
                                    </span>
                                    {previewShade && (
                                        <span className="text-[11px] font-extrabold text-sky-300">{previewShade}</span>
                                    )}
                                </div>
                                <div className="grid grid-cols-6 gap-1.5">
                                    {DEMO_SHADES.map((shade) => {
                                        const hex = VITA_SHADE_HEX[shade] ?? '#ece2c6';
                                        const active = previewShade === shade;
                                        return (
                                            <button
                                                key={shade}
                                                type="button"
                                                onMouseEnter={() => setPreviewShade(shade)}
                                                onMouseLeave={() => {
                                                    if (!active) setPreviewShade(null);
                                                }}
                                                onClick={() => applyShade(shade)}
                                                className={`flex flex-col items-center rounded-lg border py-1.5 transition ${
                                                    active
                                                        ? 'border-sky-400 bg-sky-500/20 ring-1 ring-sky-400/50'
                                                        : 'border-slate-700 bg-slate-950/70 hover:border-slate-500'
                                                }`}
                                            >
                                                <span
                                                    className="h-4 w-7 rounded border border-slate-500/60"
                                                    style={{ backgroundColor: hex }}
                                                />
                                                <span className="mt-1 text-[10px] font-bold text-slate-200">{shade}</span>
                                            </button>
                                        );
                                    })}
                                </div>
                            </div>

                            {/* Quick Treatment Buttons */}
                            <div>
                                <p className="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                    {s.inspector.actionsTitle}
                                </p>
                                <div className="grid grid-cols-2 gap-1.5">
                                    <button
                                        type="button"
                                        onClick={() => addQuickRecord('crown')}
                                        className="rounded-xl border border-violet-400/30 bg-violet-500/15 px-3 py-2 text-xs font-bold text-violet-200 transition hover:bg-violet-500/25"
                                    >
                                        + {s.inspector.addCrown}
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => addQuickRecord('implant')}
                                        className="rounded-xl border border-sky-400/30 bg-sky-500/15 px-3 py-2 text-xs font-bold text-sky-200 transition hover:bg-sky-500/25"
                                    >
                                        + {s.inspector.addImplant}
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => addQuickRecord('rct')}
                                        className="rounded-xl border border-rose-400/30 bg-rose-500/15 px-3 py-2 text-xs font-bold text-rose-200 transition hover:bg-rose-500/25"
                                    >
                                        + {s.inspector.addRct}
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => addQuickRecord('filling')}
                                        className="rounded-xl border border-cyan-400/30 bg-cyan-500/15 px-3 py-2 text-xs font-bold text-cyan-200 transition hover:bg-cyan-500/25"
                                    >
                                        + {s.inspector.addFilling}
                                    </button>
                                </div>
                            </div>

                            {/* Baseline Exam Finding Toggles */}
                            <div>
                                <p className="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                    {s.inspector.findingsTitle}
                                </p>
                                <div className="flex flex-wrap gap-1.5">
                                    {(
                                        [
                                            { type: 'decay', label: s.inspector.findingDecay },
                                            { type: 'missing', label: s.inspector.findingMissing },
                                            { type: 'old_work', label: s.inspector.findingOldWork },
                                        ] as { type: ToothFindingType; label: string }[]
                                    ).map((item) => {
                                        const active = selectedFindings.some((f) => f.finding_type === item.type);
                                        return (
                                            <button
                                                key={item.type}
                                                type="button"
                                                onClick={() => toggleQuickFinding(item.type)}
                                                className={`rounded-lg border px-2.5 py-1.5 text-[11px] font-bold transition ${
                                                    active
                                                        ? 'border-amber-400/70 bg-amber-500/25 text-amber-200'
                                                        : 'border-slate-700 bg-slate-950/60 text-slate-300 hover:border-slate-500'
                                                }`}
                                            >
                                                {item.label}
                                            </button>
                                        );
                                    })}
                                </div>
                            </div>
                        </div>

                        {/* Live Auto-Priced Demo Plan Summary */}
                        <div className="space-y-3 rounded-xl border border-slate-800 bg-slate-950/80 p-3.5">
                            <div className="flex items-center justify-between gap-2 text-xs">
                                <span className="font-bold text-slate-300">{s.inspector.planTitle}</span>
                                <span className="rounded-full bg-slate-800 px-2 py-0.5 text-[10px] font-bold text-sky-300">
                                    {demo.records.length} {s.inspector.itemsCount}
                                </span>
                            </div>
                            <div className="flex items-center justify-between text-[11px] text-slate-400">
                                <span>{s.inspector.findingsCount} ({s.inspector.nonBilled})</span>
                                <span className="font-bold text-slate-200">{demo.findings.length}</span>
                            </div>
                            <div className="flex items-baseline justify-between border-t border-slate-800 pt-2.5">
                                <span className="text-xs font-semibold text-slate-400">{s.inspector.total}</span>
                                <span className="dl-display text-xl font-extrabold text-emerald-400 tabular-nums" dir="ltr">
                                    {money(totalAmount, currency, locale)}
                                </span>
                            </div>
                            <a
                                href={trialUrl}
                                className="dl-btn-rose inline-flex w-full items-center justify-center gap-2 rounded-full py-2.5 text-xs font-bold text-white"
                            >
                                {s.inspector.cta}
                                <ArrowRight className="h-3.5 w-3.5 rtl:rotate-180" aria-hidden="true" />
                            </a>
                        </div>
                    </div>
                </div>

                {/* 6 3D Feature Highlight Cards */}
                <div className="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {s.highlights.map((item, idx) => {
                        const Icon = highlightIcons[idx] ?? Box;
                        return (
                            <motion.article
                                key={item.title}
                                initial={{ opacity: 0, y: 18 }}
                                whileInView={{ opacity: 1, y: 0 }}
                                viewport={{ once: true, margin: '-40px' }}
                                transition={{ delay: idx * 0.06, duration: 0.4 }}
                                className="rounded-2xl border border-slate-800 bg-slate-900/70 p-5 backdrop-blur-sm transition hover:border-sky-500/40 hover:bg-slate-900"
                            >
                                <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-500/15 text-sky-300 ring-1 ring-sky-400/25">
                                    <Icon className="h-5 w-5" aria-hidden="true" />
                                </span>
                                <h3 className="dl-display mt-3.5 text-base font-extrabold text-white">
                                    {item.title}
                                </h3>
                                <p className="mt-1.5 text-sm leading-relaxed text-slate-400">
                                    {item.body}
                                </p>
                            </motion.article>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}
