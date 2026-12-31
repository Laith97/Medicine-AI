import React, { useEffect, useRef, useState } from 'react';
import {
    Camera,
    Eye,
    Hash,
    Maximize2,
    Minimize2,
    RotateCcw,
    ZoomIn,
    ZoomOut,
} from 'lucide-react';
import { findingLabel, getToothName, type ChartViewStage } from '../dentalAnatomy';
import {
    DentalArchScene,
    type ArchFilter,
    type CameraPreset,
    type ProjectedToothLabel,
} from '../three/DentalArchScene';
import type { ToothFinding, ToothRecord, ToothStatus } from '../types';
import { isWebGL2Available, toothStatusLabel } from '../utils';

interface DentalChart3DProps {
    dentitionType: 'adult' | 'deciduous';
    isAr: boolean;
    currency: string;
    selectedTooth: number | null;
    recordsByTooth: Map<number, ToothRecord[]>;
    findingsByTooth: Map<number, ToothFinding[]>;
    previewShade: string | null;
    onSelectTooth: (tooth: number) => void;
    onWebGLUnavailable: () => void;
    onCaptureReady?: (captureFn: (() => string | null) | null) => void;
}

const STATUS_DOT_COLOR: Record<ToothStatus, string> = {
    planned: '#f59e0b',
    in_progress: '#f43f5e',
    completed: '#10b981',
};

const DentalChart3D: React.FC<DentalChart3DProps> = ({
    dentitionType,
    isAr,
    currency,
    selectedTooth,
    recordsByTooth,
    findingsByTooth,
    previewShade,
    onSelectTooth,
    onWebGLUnavailable,
    onCaptureReady,
}) => {
    const mountRef = useRef<HTMLDivElement | null>(null);
    const sceneRef = useRef<DentalArchScene | null>(null);
    const onSelectRef = useRef(onSelectTooth);
    const onWebGLFailRef = useRef(onWebGLUnavailable);
    const onCaptureReadyRef = useRef(onCaptureReady);
    onSelectRef.current = onSelectTooth;
    onWebGLFailRef.current = onWebGLUnavailable;
    onCaptureReadyRef.current = onCaptureReady;

    const [archFilter, setArchFilter] = useState<ArchFilter>('both');
    const [viewStage, setViewStage] = useState<ChartViewStage>('combined');
    const [gumOpacity, setGumOpacity] = useState<number>(1.0);
    const [jawOpen, setJawOpen] = useState<number>(0.32);
    const [showLabels, setShowLabels] = useState(true);
    const [patientView, setPatientView] = useState(false);
    const [labels, setLabels] = useState<ProjectedToothLabel[]>([]);
    const [hoveredInfo, setHoveredInfo] = useState<{
        tooth: number;
        x: number;
        y: number;
        w: number;
        h: number;
    } | null>(null);

    useEffect(() => {
        const container = mountRef.current;
        if (!container) return;

        if (!isWebGL2Available()) {
            onWebGLFailRef.current();
            return;
        }

        let instance: DentalArchScene | null = null;
        try {
            instance = new DentalArchScene(container, dentitionType, {
                onSelectTooth: (tooth) => onSelectRef.current(tooth),
                onHoverTooth: (tooth, clientX, clientY) => {
                    if (tooth === null) {
                        setHoveredInfo(null);
                    } else {
                        const rect = container.getBoundingClientRect();
                        setHoveredInfo({
                            tooth,
                            x: clientX - rect.left,
                            y: clientY - rect.top,
                            w: rect.width,
                            h: rect.height,
                        });
                    }
                },
                onLabelsUpdate: (nextLabels) => {
                    setLabels(nextLabels);
                },
                onUnavailable: () => {
                    onWebGLFailRef.current();
                },
            });
            sceneRef.current = instance;
            onCaptureReadyRef.current?.(() => {
                try {
                    return instance?.captureSnapshot() ?? null;
                } catch {
                    return null;
                }
            });
        } catch {
            container.querySelectorAll('canvas').forEach((canvasEl) => canvasEl.remove());
            onWebGLFailRef.current();
            return;
        }

        const canvas = container.querySelector('canvas');
        const handleContextLost = () => {
            onWebGLFailRef.current();
        };
        canvas?.addEventListener('webglcontextlost', handleContextLost);

        return () => {
            canvas?.removeEventListener('webglcontextlost', handleContextLost);
            onCaptureReadyRef.current?.(null);
            instance?.dispose();
            sceneRef.current = null;
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    useEffect(() => {
        sceneRef.current?.setDentition(dentitionType);
    }, [dentitionType]);

    useEffect(() => {
        sceneRef.current?.setGumOpacity(gumOpacity);
    }, [gumOpacity]);

    useEffect(() => {
        sceneRef.current?.setJawOpen(jawOpen);
    }, [jawOpen]);

    useEffect(() => {
        sceneRef.current?.updateVisualState({
            selectedTooth,
            hoveredTooth: hoveredInfo?.tooth ?? null,
            recordsByTooth,
            findingsByTooth,
            previewShade,
            viewStage,
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [selectedTooth, recordsByTooth, findingsByTooth, previewShade, dentitionType, viewStage]);

    useEffect(() => {
        if (!patientView) return;
        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        const onKey = (e: KeyboardEvent) => {
            if (e.key === 'Escape') setPatientView(false);
        };
        window.addEventListener('keydown', onKey);
        return () => {
            document.body.style.overflow = previousOverflow;
            window.removeEventListener('keydown', onKey);
        };
    }, [patientView]);

    useEffect(() => {
        sceneRef.current?.resize();
        const rafId = window.requestAnimationFrame(() => {
            sceneRef.current?.resize();
        });
        return () => window.cancelAnimationFrame(rafId);
    }, [patientView]);

    const handleArchFilter = (next: ArchFilter) => {
        setArchFilter(next);
        sceneRef.current?.setArchFilter(next);
    };

    const handlePreset = (preset: CameraPreset) => {
        if (preset === 'occlusal' && archFilter === 'both') {
            setArchFilter('lower');
            sceneRef.current?.setArchFilter('lower');
        }
        sceneRef.current?.setCameraPreset(preset);
    };

    const handleToggleXRay = () => {
        setGumOpacity((prev) => (prev < 0.6 ? 1.0 : 0.34));
    };

    const handleDownloadSnapshot = () => {
        const dataUrl = sceneRef.current?.captureSnapshot();
        if (!dataUrl) return;
        const link = document.createElement('a');
        link.href = dataUrl;
        link.download = `dental-chart-3d-${dentitionType}-${new Date().toISOString().slice(0, 10)}.png`;
        link.click();
    };

    const hoveredRecords = hoveredInfo ? (recordsByTooth.get(hoveredInfo.tooth) ?? []) : [];
    const hoveredFindings = hoveredInfo ? (findingsByTooth.get(hoveredInfo.tooth) ?? []) : [];

    // Dynamic edge-aware tooltip position so it never detaches on wide screens or clips right/bottom edge
    const tooltipStyle = hoveredInfo
        ? {
            left: `${
                hoveredInfo.x + 250 > hoveredInfo.w
                    ? Math.max(12, hoveredInfo.x - 240)
                    : Math.max(12, hoveredInfo.x + 14)
            }px`,
            top: `${Math.min(Math.max(12, hoveredInfo.y - 14), Math.max(12, hoveredInfo.h - 120))}px`,
        }
        : undefined;

    const isXRayActive = gumOpacity < 0.6;

    return (
        <div className="relative w-full">
            <div
                className={`fixed inset-0 z-[80] bg-slate-950/80 backdrop-blur-sm ${
                    patientView ? '' : 'hidden'
                }`}
                onClick={() => setPatientView(false)}
                aria-hidden={!patientView}
            />
            <div
                role={patientView ? 'dialog' : undefined}
                aria-modal={patientView ? true : undefined}
                aria-label={
                    patientView
                        ? (isAr ? 'عرض المريض ثلاثي الأبعاد' : '3D Patient View')
                        : undefined
                }
                className={`flex flex-col rounded-2xl border border-slate-800 bg-gradient-to-b from-slate-900 via-[#0f172a] to-slate-950 overflow-hidden ${
                    patientView
                        ? 'fixed inset-4 z-[90] rounded-3xl shadow-2xl'
                        : 'relative w-full shadow-lg'
                }`}
            >
            {/* Top HUD Bar */}
            <div className="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 bg-slate-950/70 border-b border-slate-800/80 backdrop-blur-sm z-10">
                {/* Jaw Filter */}
                <div className="inline-flex items-center rounded-xl bg-slate-900/90 border border-slate-700/80 p-0.5">
                    {(
                        [
                            { id: 'both', ar: 'الفكين', en: 'Both' },
                            { id: 'upper', ar: 'العلوي', en: 'Upper' },
                            { id: 'lower', ar: 'السفلي', en: 'Lower' },
                        ] as { id: ArchFilter; ar: string; en: string }[]
                    ).map((item) => (
                        <button
                            key={item.id}
                            type="button"
                            onClick={() => handleArchFilter(item.id)}
                            className={`px-2.5 py-1 rounded-lg text-[11px] font-semibold transition ${
                                archFilter === item.id
                                    ? 'bg-primary-500 text-white shadow-sm'
                                    : 'text-slate-300 hover:text-white'
                            }`}
                        >
                            {isAr ? item.ar : item.en}
                        </button>
                    ))}
                </div>

                {/* Before / Combined / After Patient Simulation Toggle */}
                <div className="inline-flex items-center rounded-xl bg-slate-900/90 border border-slate-700/80 p-0.5">
                    {(
                        [
                            { id: 'current', ar: 'قبل (الفحص)', en: 'Before' },
                            { id: 'combined', ar: 'الكل', en: 'All' },
                            { id: 'after', ar: 'بعد العلاج', en: 'After' },
                        ] as { id: ChartViewStage; ar: string; en: string }[]
                    ).map((st) => (
                        <button
                            key={st.id}
                            type="button"
                            onClick={() => setViewStage(st.id)}
                            className={`px-2.5 py-1 rounded-lg text-[11px] font-semibold transition ${
                                viewStage === st.id
                                    ? st.id === 'after'
                                        ? 'bg-emerald-500 text-white shadow-sm'
                                        : st.id === 'current'
                                            ? 'bg-amber-600 text-white shadow-sm'
                                            : 'bg-slate-700 text-white shadow-sm'
                                    : 'text-slate-300 hover:text-white'
                            }`}
                        >
                            {isAr ? st.ar : st.en}
                        </button>
                    ))}
                </div>

                {/* Camera Presets */}
                <div className="inline-flex items-center gap-1">
                    {(
                        [
                            { id: 'front', ar: 'أمامي', en: 'Front' },
                            { id: 'right', ar: 'يمين', en: 'Right' },
                            { id: 'left', ar: 'يسار', en: 'Left' },
                            { id: 'occlusal', ar: 'إطباقي', en: 'Occlusal' },
                        ] as { id: CameraPreset; ar: string; en: string }[]
                    ).map((p) => (
                        <button
                            key={p.id}
                            type="button"
                            onClick={() => handlePreset(p.id)}
                            className="px-2 py-1 rounded-lg bg-slate-800/80 hover:bg-slate-700 text-slate-200 text-[11px] font-medium border border-slate-700/70 transition"
                        >
                            {isAr ? p.ar : p.en}
                        </button>
                    ))}
                </div>

                {/* Utility Controls */}
                <div className="inline-flex items-center gap-1">
                    <button
                        type="button"
                        onClick={handleToggleXRay}
                        title={isAr ? 'وضع الأشعة / إظهار الجذور' : 'X-Ray / Show Roots'}
                        className={`inline-flex items-center gap-1 px-2 py-1.5 rounded-lg border text-[11px] font-semibold transition ${
                            isXRayActive
                                ? 'bg-cyan-500/25 border-cyan-400/60 text-cyan-200'
                                : 'bg-slate-800/80 border-slate-700/70 text-slate-300 hover:text-white'
                        }`}
                    >
                        <Eye className="w-3.5 h-3.5" />
                        <span className="hidden sm:inline">{isAr ? 'الجذور' : 'X-Ray'}</span>
                    </button>
                    <button
                        type="button"
                        onClick={() => setShowLabels((v) => !v)}
                        title={isAr ? 'إظهار/إخفاء أرقام FDI' : 'Toggle FDI Labels'}
                        className={`p-1.5 rounded-lg border text-xs transition ${
                            showLabels
                                ? 'bg-primary-500/20 border-primary-400/50 text-primary-300'
                                : 'bg-slate-800/80 border-slate-700/70 text-slate-400 hover:text-white'
                        }`}
                    >
                        <Hash className="w-3.5 h-3.5" />
                    </button>
                    <button
                        type="button"
                        onClick={handleDownloadSnapshot}
                        title={isAr ? 'حفظ صورة 3D' : 'Save 3D Snapshot PNG'}
                        className="p-1.5 rounded-lg bg-slate-800/80 hover:bg-slate-700 border border-slate-700/70 text-slate-200 transition"
                    >
                        <Camera className="w-3.5 h-3.5" />
                    </button>
                    <button
                        type="button"
                        onClick={() => sceneRef.current?.zoomBy(0.84)}
                        title={isAr ? 'تكبير' : 'Zoom In'}
                        className="p-1.5 rounded-lg bg-slate-800/80 hover:bg-slate-700 border border-slate-700/70 text-slate-200 transition"
                    >
                        <ZoomIn className="w-3.5 h-3.5" />
                    </button>
                    <button
                        type="button"
                        onClick={() => sceneRef.current?.zoomBy(1.18)}
                        title={isAr ? 'تصغير' : 'Zoom Out'}
                        className="p-1.5 rounded-lg bg-slate-800/80 hover:bg-slate-700 border border-slate-700/70 text-slate-200 transition"
                    >
                        <ZoomOut className="w-3.5 h-3.5" />
                    </button>
                    <button
                        type="button"
                        onClick={() => handlePreset('reset')}
                        title={isAr ? 'إعادة ضبط المنظور' : 'Reset View'}
                        className="p-1.5 rounded-lg bg-slate-800/80 hover:bg-slate-700 border border-slate-700/70 text-slate-200 transition"
                    >
                        <RotateCcw className="w-3.5 h-3.5" />
                    </button>
                    <button
                        type="button"
                        onClick={() => setPatientView((v) => !v)}
                        aria-pressed={patientView}
                        title={isAr ? 'وضع عرض المريض' : 'Patient View'}
                        className={`inline-flex items-center gap-1 px-2 py-1.5 rounded-lg border text-[11px] font-semibold transition ${
                            patientView
                                ? 'bg-rose-500/20 border-rose-400/50 text-rose-200'
                                : 'bg-slate-800/80 hover:bg-slate-700 border-slate-700/70 text-slate-200'
                        }`}
                    >
                        {patientView ? <Minimize2 className="w-3.5 h-3.5" /> : <Maximize2 className="w-3.5 h-3.5" />}
                        <span className="hidden md:inline">
                            {patientView
                                ? (isAr ? 'إغلاق' : 'Close')
                                : (isAr ? 'عرض المريض' : 'Patient View')}
                        </span>
                    </button>
                </div>
            </div>

            {/* 3D Canvas Stage (forced LTR for deterministic pointer coordinates) */}
            <div
                dir="ltr"
                className={`relative w-full ${patientView ? 'flex-1 min-h-[240px]' : 'h-[390px] sm:h-[460px]'}`}
                style={{
                    background:
                        'radial-gradient(circle at 50% 42%, rgba(56,189,248,0.16) 0%, rgba(15,23,42,0.92) 56%, rgba(2,6,23,1) 100%)',
                }}
            >
                <div ref={mountRef} className="w-full h-full cursor-grab active:cursor-grabbing" />

                {/* Projected Crisp HTML FDI Labels */}
                {showLabels && (
                    <div className="pointer-events-none absolute inset-0 overflow-hidden">
                        {labels.map((lbl) =>
                            lbl.visible ? (
                                <button
                                    key={lbl.tooth}
                                    type="button"
                                    onClick={() => onSelectTooth(lbl.tooth)}
                                    style={{
                                        left: `${lbl.x}px`,
                                        top: `${lbl.y}px`,
                                        transform: 'translate(-50%, -50%)',
                                    }}
                                    className={`pointer-events-auto absolute inline-flex items-center gap-0.5 px-1.5 py-[1px] rounded-full text-[9px] font-bold leading-none border transition ${
                                        lbl.isSelected
                                            ? 'bg-primary-500 text-white border-primary-300 shadow-md shadow-primary-500/40 scale-110 z-20 opacity-100'
                                            : lbl.isHovered
                                                ? 'bg-slate-700 text-white border-slate-400 z-10 opacity-100'
                                                : lbl.isMissing
                                                    ? 'bg-slate-900/70 text-slate-400 border-slate-600/70 border-dashed'
                                                    : 'bg-slate-950/75 text-slate-200 border-slate-700/80 hover:border-primary-400'
                                    } ${!lbl.isSelected && !lbl.isHovered && lbl.dimmed ? 'opacity-25 hover:opacity-100' : ''}`}
                                >
                                    <span>{lbl.tooth}</span>
                                    {lbl.status && (
                                        <span
                                            className="w-1.5 h-1.5 rounded-full"
                                            style={{ backgroundColor: STATUS_DOT_COLOR[lbl.status] }}
                                        />
                                    )}
                                    {!lbl.status && lbl.hasDecay && (
                                        <span className="w-1.5 h-1.5 rounded-full bg-amber-800 ring-1 ring-amber-400/60" />
                                    )}
                                    {!lbl.status && !lbl.hasDecay && lbl.hasOldWork && (
                                        <span className="w-1.5 h-1.5 rounded-full bg-slate-400" />
                                    )}
                                </button>
                            ) : null,
                        )}
                    </div>
                )}

                {/* Stage Watermark Pill when comparing Before/After */}
                {viewStage !== 'combined' && (
                    <div
                        dir={isAr ? 'rtl' : 'ltr'}
                        className={`pointer-events-none absolute top-3 start-3 rounded-full px-3 py-1 text-[11px] font-bold border ${
                            viewStage === 'after'
                                ? 'bg-emerald-500/20 border-emerald-400/50 text-emerald-200'
                                : 'bg-amber-500/20 border-amber-400/50 text-amber-200'
                        }`}
                    >
                        {viewStage === 'after'
                            ? (isAr ? 'محاكاة بعد العلاج' : 'After Treatment Simulation')
                            : (isAr ? 'الوضع الحالي بالفحص' : 'Before — Current Exam Findings')}
                    </div>
                )}

                {/* Floating Hover Tooltip */}
                {hoveredInfo && (
                    <div
                        dir={isAr ? 'rtl' : 'ltr'}
                        style={tooltipStyle}
                        className="pointer-events-none absolute z-30 max-w-[235px] rounded-xl bg-slate-950/95 border border-slate-700 px-3 py-2 text-xs text-slate-100 shadow-xl"
                    >
                        <div className="flex items-center gap-1.5 font-bold text-primary-300">
                            <span>#{hoveredInfo.tooth}</span>
                            <span className="text-slate-200 font-semibold truncate">
                                {getToothName(hoveredInfo.tooth, isAr)}
                            </span>
                        </div>
                        {hoveredFindings.length > 0 && (
                            <div className="mt-1 flex flex-wrap gap-1">
                                {hoveredFindings.map((f) => (
                                    <span
                                        key={f.id}
                                        className="px-1.5 py-0.5 rounded bg-amber-950/80 border border-amber-700/60 text-amber-200 text-[10px]"
                                    >
                                        {findingLabel(f.finding_type, isAr)}
                                        {f.surface ? ` (${f.surface})` : ''}
                                    </span>
                                ))}
                            </div>
                        )}
                        {hoveredRecords.length > 0 && (
                            <div className="mt-1.5 space-y-0.5 border-t border-slate-800 pt-1">
                                {hoveredRecords.slice(0, 3).map((r) => (
                                    <div key={r.id} className="flex items-center justify-between gap-2 text-[10px]">
                                        <span className="truncate text-slate-200">
                                            {r.procedure_name} ({toothStatusLabel(r.status, isAr)})
                                        </span>
                                        <span className="font-bold text-emerald-300 tabular-nums shrink-0">
                                            {r.price.toFixed(0)} {currency}
                                        </span>
                                    </div>
                                ))}
                                {hoveredRecords.length > 3 && (
                                    <div className="text-[10px] text-slate-400">
                                        +{hoveredRecords.length - 3} {isAr ? 'إجراءات أخرى' : 'more'}
                                    </div>
                                )}
                            </div>
                        )}
                    </div>
                )}

                {/* Live Shade Preview Badge */}
                {selectedTooth !== null && previewShade && (
                    <div className="pointer-events-none absolute top-3 end-3 rounded-lg bg-slate-950/80 border border-primary-400/40 px-2.5 py-1 text-[11px] font-semibold text-primary-200">
                        {isAr ? `معاينة اللون على #${selectedTooth}: ${previewShade}` : `Shade preview on #${selectedTooth}: ${previewShade}`}
                    </div>
                )}
            </div>

            {/* Clinical Sliders Bar: Jaw Open + Gum Opacity */}
            <div className="flex flex-wrap items-center justify-between gap-x-5 gap-y-2 px-3.5 py-2 bg-slate-900/90 border-t border-slate-800/80 text-[11px] text-slate-200">
                <label className="flex items-center gap-2 min-w-[170px] flex-1 max-w-[260px]">
                    <span className="text-slate-400 font-semibold whitespace-nowrap">
                        {isAr ? 'فتح الفك:' : 'Jaw Open:'}
                    </span>
                    <input
                        type="range"
                        min={0}
                        max={1}
                        step={0.02}
                        value={jawOpen}
                        onChange={(e) => setJawOpen(Number(e.target.value))}
                        className="flex-1 h-1.5 accent-primary-400 cursor-pointer"
                    />
                    <span className="w-8 text-end tabular-nums text-primary-300 font-semibold">
                        {Math.round(jawOpen * 100)}%
                    </span>
                </label>

                <label className="flex items-center gap-2 min-w-[180px] flex-1 max-w-[280px]">
                    <span className="text-slate-400 font-semibold whitespace-nowrap">
                        {isAr ? 'شفافية اللثة:' : 'Gum Opacity:'}
                    </span>
                    <input
                        type="range"
                        min={0.18}
                        max={1}
                        step={0.02}
                        value={gumOpacity}
                        onChange={(e) => setGumOpacity(Number(e.target.value))}
                        className="flex-1 h-1.5 accent-cyan-400 cursor-pointer"
                    />
                    <span className="w-8 text-end tabular-nums text-cyan-300 font-semibold">
                        {Math.round(gumOpacity * 100)}%
                    </span>
                </label>
            </div>

            {/* Bottom Legend & Scroll Guidance Strip */}
            <div className="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2 bg-slate-950/90 border-t border-slate-800/80 text-[10px] sm:text-[11px] text-slate-300">
                <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span className="inline-flex items-center gap-1">
                        <span className="w-2 h-2 rounded-full bg-amber-500" /> {toothStatusLabel('planned', isAr)}
                    </span>
                    <span className="inline-flex items-center gap-1">
                        <span className="w-2 h-2 rounded-full bg-rose-500" /> {toothStatusLabel('in_progress', isAr)}
                    </span>
                    <span className="inline-flex items-center gap-1">
                        <span className="w-2 h-2 rounded-full bg-emerald-500" /> {toothStatusLabel('completed', isAr)}
                    </span>
                    <span className="inline-flex items-center gap-1">
                        <span className="w-2 h-2 rounded-full bg-[#6b3e26] ring-1 ring-amber-400/50" /> {findingLabel('decay', isAr)}
                    </span>
                    <span className="inline-flex items-center gap-1">
                        <span className="w-2 h-2 rounded-full bg-slate-500 opacity-50 ring-1 ring-slate-400" /> {findingLabel('missing', isAr)}
                    </span>
                    <span className="inline-flex items-center gap-1">
                        <span className="w-2 h-2 rounded-full bg-slate-400" /> {findingLabel('old_work', isAr)}
                    </span>
                </div>
                <span className="text-slate-400 font-medium">
                    {isAr
                        ? 'اسحب للتدوير • Ctrl + العجلة للتكبير • اضغط على أي سن'
                        : 'Drag to rotate • Ctrl + wheel to zoom • Click any tooth'}
                </span>
            </div>
            </div>
        </div>
    );
};

export default DentalChart3D;
