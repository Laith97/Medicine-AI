import React from 'react';
import { ADULT_LOWER, ADULT_UPPER, DECIDUOUS_LOWER, DECIDUOUS_UPPER, findingLabel } from '../dentalAnatomy';
import type { ToothFinding, ToothRecord, ToothStatus } from '../types';
import { toothStatusLabel } from '../utils';

const toothShapePath = (tooth: number, isUpper: boolean): string => {
    const unit = tooth % 10;
    const isMolar = unit >= 6 || (tooth >= 54 && tooth <= 85 && unit >= 4);
    const isPremolar = unit === 4 || unit === 5;
    if (isUpper) {
        if (isMolar) return 'M10 18 C10 8, 22 6, 24 16 C26 6, 38 8, 38 18 L36 34 C35 42, 13 42, 12 34 Z';
        if (isPremolar) return 'M13 18 C13 8, 35 8, 35 18 L34 34 C33 42, 15 42, 14 34 Z';
        return 'M15 16 C15 8, 33 8, 33 16 L32 36 C30 43, 18 43, 16 36 Z';
    }
    if (isMolar) return 'M12 12 C13 4, 35 4, 36 12 L38 28 C38 38, 26 40, 24 30 C22 40, 10 38, 10 28 Z';
    if (isPremolar) return 'M14 12 C15 4, 33 4, 34 12 L35 28 C35 38, 13 38, 13 28 Z';
    return 'M16 10 C18 3, 30 3, 32 10 L33 30 C33 38, 15 38, 15 30 Z';
};

const statusDotColor: Record<ToothStatus, string> = {
    planned: '#f59e0b',
    in_progress: '#DE6262',
    completed: '#10b981',
};

interface Props {
    dentitionType: 'adult' | 'deciduous';
    isAr: boolean;
    selectedTooth: number | null;
    recordsByTooth: Map<number, ToothRecord[]>;
    findingsByTooth?: Map<number, ToothFinding[]>;
    onSelectTooth: (tooth: number) => void;
    onToggleDentition?: (type: 'adult' | 'deciduous') => void;
    hideHeader?: boolean;
}

export const FdiToothArch: React.FC<Props> = ({
    dentitionType,
    isAr,
    selectedTooth,
    recordsByTooth,
    findingsByTooth,
    onSelectTooth,
    onToggleDentition,
    hideHeader = false,
}) => {
    const isDeciduous = dentitionType === 'deciduous';
    const upperTeeth = isDeciduous ? DECIDUOUS_UPPER : ADULT_UPPER;
    const lowerTeeth = isDeciduous ? DECIDUOUS_LOWER : ADULT_LOWER;

    const renderTooth = (tooth: number, isUpper: boolean) => {
        const recs = recordsByTooth.get(tooth) ?? [];
        const findings = findingsByTooth?.get(tooth) ?? [];
        const isMissing = findings.some((f) => f.finding_type === 'missing');
        const hasDecay = findings.some((f) => f.finding_type === 'decay');
        const hasOldWork = findings.some((f) => f.finding_type === 'old_work');
        const latest = recs[0];
        const isSelected = selectedTooth === tooth;
        const fillColor = latest ? latest.color_code : hasOldWork ? '#cbd5e1' : '#f1f5f9';
        const strokeColor = isSelected
            ? '#d14545'
            : latest
                ? latest.color_code
                : hasDecay
                    ? '#6b3e26'
                    : '#94a3b8';

        const tooltipParts = [`FDI #${tooth}`];
        if (findings.length > 0) {
            tooltipParts.push(findings.map((f) => findingLabel(f.finding_type, isAr)).join(', '));
        }
        if (latest) tooltipParts.push(latest.procedure_name);

        return (
            <button
                key={tooth}
                type="button"
                onClick={() => onSelectTooth(tooth)}
                className={`dental-tooth-btn relative flex flex-col items-center justify-center rounded-xl p-1.5 border ${
                    isSelected
                        ? 'bg-primary-50 border-primary-500 ring-2 ring-primary-200'
                        : isMissing
                            ? 'bg-slate-50 border-dashed border-slate-300 opacity-60 hover:opacity-90'
                            : 'bg-white border-slate-200 hover:border-primary-300'
                }`}
                title={tooltipParts.join(' - ')}
            >
                {isUpper && (
                    <span className={`text-[11px] font-bold mb-0.5 ${isSelected ? 'text-primary-700' : 'text-slate-600'}`}>
                        {tooth}
                    </span>
                )}
                <div className="relative">
                    <svg viewBox="0 0 48 48" className="w-8 h-8 sm:w-9 sm:h-9">
                        <path
                            d={toothShapePath(tooth, isUpper)}
                            fill={latest ? fillColor : hasOldWork ? '#e2e8f0' : '#f8fafc'}
                            fillOpacity={isMissing ? 0.25 : latest ? 0.28 : 1}
                            stroke={strokeColor}
                            strokeWidth={isSelected ? 2.6 : 2}
                            strokeDasharray={isMissing ? '4 2' : undefined}
                        />
                        {hasDecay && !isMissing && (
                            <circle cx="24" cy={isUpper ? 26 : 22} r="4.5" fill="#6b3e26" />
                        )}
                    </svg>
                    {latest && (
                        <span
                            className="absolute -top-0.5 -right-0.5 w-2.5 h-2.5 rounded-full ring-2 ring-white"
                            style={{ backgroundColor: statusDotColor[latest.status] }}
                        />
                    )}
                    {!latest && hasOldWork && !isMissing && (
                        <span className="absolute -top-0.5 -right-0.5 w-2.5 h-2.5 rounded-full ring-2 ring-white bg-slate-500" />
                    )}
                    {recs.length > 1 && (
                        <span className="absolute -bottom-0.5 -left-0.5 text-[9px] font-bold bg-slate-800 text-white rounded-full w-3.5 h-3.5 flex items-center justify-center">
                            {recs.length}
                        </span>
                    )}
                </div>
                {!isUpper && (
                    <span className={`text-[11px] font-bold mt-0.5 ${isSelected ? 'text-primary-700' : 'text-slate-600'}`}>
                        {tooth}
                    </span>
                )}
            </button>
        );
    };

    return (
        <div className="space-y-5">
            {!hideHeader && (
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 className="text-base font-bold text-slate-900">
                            {isAr ? 'مخطط FDI التفاعلي للأسنان' : 'Interactive FDI Dental Chart'}
                        </h2>
                        <p className="text-xs text-slate-500">
                            {isAr ? 'اضغط على أي سن لإضافة إجراء أو تحديد اللون (Shade)' : 'Tap any tooth to add a procedure, crown shade, or status.'}
                        </p>
                    </div>
                    {onToggleDentition && (
                        <div className="inline-flex rounded-xl bg-slate-100 p-1">
                            <button
                                type="button"
                                onClick={() => onToggleDentition('adult')}
                                className={`px-3 py-1 rounded-lg text-xs font-semibold transition ${
                                    !isDeciduous ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600'
                                }`}
                            >
                                {isAr ? 'البالغين (32)' : 'Adult (32)'}
                            </button>
                            <button
                                type="button"
                                onClick={() => onToggleDentition('deciduous')}
                                className={`px-3 py-1 rounded-lg text-xs font-semibold transition ${
                                    isDeciduous ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600'
                                }`}
                            >
                                {isAr ? 'اللبنية (20)' : 'Primary (20)'}
                            </button>
                        </div>
                    )}
                </div>
            )}

            <div dir="ltr" className="overflow-x-auto pb-2 dental-scrollbar space-y-4">
                <div className="min-w-[680px] space-y-2">
                    <div className="text-[11px] font-semibold uppercase tracking-wider text-slate-400 text-center">
                        {isAr ? 'الفك العلوي — Upper Jaw (Maxilla)' : 'Upper Jaw (Maxilla)'}
                    </div>
                    <div className="grid gap-1.5" style={{ gridTemplateColumns: `repeat(${upperTeeth.length}, minmax(0, 1fr))` }}>
                        {upperTeeth.map((t) => renderTooth(t, true))}
                    </div>
                </div>

                <div className="min-w-[680px] border-t border-dashed border-slate-300 pt-3 space-y-2">
                    <div className="grid gap-1.5" style={{ gridTemplateColumns: `repeat(${lowerTeeth.length}, minmax(0, 1fr))` }}>
                        {lowerTeeth.map((t) => renderTooth(t, false))}
                    </div>
                    <div className="text-[11px] font-semibold uppercase tracking-wider text-slate-400 text-center">
                        {isAr ? 'الفك السفلي — Lower Jaw (Mandible)' : 'Lower Jaw (Mandible)'}
                    </div>
                </div>
            </div>

            <div className="flex flex-wrap items-center gap-4 pt-3 border-t border-slate-100 text-xs text-slate-600">
                <span className="inline-flex items-center gap-1.5">
                    <span className="w-2.5 h-2.5 rounded-full bg-amber-500" /> {toothStatusLabel('planned', isAr)}
                </span>
                <span className="inline-flex items-center gap-1.5">
                    <span className="w-2.5 h-2.5 rounded-full bg-primary-500" /> {toothStatusLabel('in_progress', isAr)}
                </span>
                <span className="inline-flex items-center gap-1.5">
                    <span className="w-2.5 h-2.5 rounded-full bg-emerald-500" /> {toothStatusLabel('completed', isAr)}
                </span>
                <span className="inline-flex items-center gap-1.5">
                    <span className="w-2.5 h-2.5 rounded-full bg-[#6b3e26]" /> {findingLabel('decay', isAr)}
                </span>
                <span className="inline-flex items-center gap-1.5">
                    <span className="w-2.5 h-2.5 rounded-full border border-dashed border-slate-500 bg-slate-100" /> {findingLabel('missing', isAr)}
                </span>
                <span className="inline-flex items-center gap-1.5">
                    <span className="w-2.5 h-2.5 rounded-full bg-slate-500" /> {findingLabel('old_work', isAr)}
                </span>
            </div>
        </div>
    );
};
