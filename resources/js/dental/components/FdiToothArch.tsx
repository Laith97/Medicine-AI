import React from 'react';
import type { ToothRecord, ToothStatus } from '../types';
import { toothStatusLabel } from '../utils';

const ADULT_UPPER = [18, 17, 16, 15, 14, 13, 12, 11, 21, 22, 23, 24, 25, 26, 27, 28];
const ADULT_LOWER = [48, 47, 46, 45, 44, 43, 42, 41, 31, 32, 33, 34, 35, 36, 37, 38];
const DECIDUOUS_UPPER = [55, 54, 53, 52, 51, 61, 62, 63, 64, 65];
const DECIDUOUS_LOWER = [85, 84, 83, 82, 81, 71, 72, 73, 74, 75];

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
    onSelectTooth: (tooth: number) => void;
    onToggleDentition: (type: 'adult' | 'deciduous') => void;
}

export const FdiToothArch: React.FC<Props> = ({
    dentitionType,
    isAr,
    selectedTooth,
    recordsByTooth,
    onSelectTooth,
    onToggleDentition,
}) => {
    const isDeciduous = dentitionType === 'deciduous';
    const upperTeeth = isDeciduous ? DECIDUOUS_UPPER : ADULT_UPPER;
    const lowerTeeth = isDeciduous ? DECIDUOUS_LOWER : ADULT_LOWER;

    const renderTooth = (tooth: number, isUpper: boolean) => {
        const recs = recordsByTooth.get(tooth) ?? [];
        const latest = recs[0];
        const isSelected = selectedTooth === tooth;
        const fillColor = latest ? latest.color_code : '#f1f5f9';
        const strokeColor = isSelected ? '#d14545' : latest ? latest.color_code : '#94a3b8';

        return (
            <button
                key={tooth}
                type="button"
                onClick={() => onSelectTooth(tooth)}
                className={`dental-tooth-btn relative flex flex-col items-center justify-center rounded-xl p-1.5 border ${
                    isSelected
                        ? 'bg-primary-50 border-primary-500 ring-2 ring-primary-200'
                        : 'bg-white border-slate-200 hover:border-primary-300'
                }`}
                title={`FDI #${tooth}${latest ? ` - ${latest.procedure_name}` : ''}`}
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
                            fill={latest ? fillColor : '#f8fafc'}
                            fillOpacity={latest ? 0.28 : 1}
                            stroke={strokeColor}
                            strokeWidth={isSelected ? 2.6 : 2}
                        />
                    </svg>
                    {latest && (
                        <span
                            className="absolute -top-0.5 -right-0.5 w-2.5 h-2.5 rounded-full ring-2 ring-white"
                            style={{ backgroundColor: statusDotColor[latest.status] }}
                        />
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
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 className="text-base font-bold text-slate-900">
                        {isAr ? 'مخطط FDI التفاعلي للأسنان' : 'Interactive FDI Dental Chart'}
                    </h2>
                    <p className="text-xs text-slate-500">
                        {isAr ? 'اضغط على أي سن لإضافة إجراء أو تحديد اللون (Shade)' : 'Tap any tooth to add a procedure, crown shade, or status.'}
                    </p>
                </div>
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
            </div>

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
            </div>
        </div>
    );
};
