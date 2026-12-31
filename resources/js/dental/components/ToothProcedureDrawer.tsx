import React, { useState } from 'react';
import { FlaskConical, Plus, SearchCheck, Stethoscope, Trash2, X } from 'lucide-react';
import { findingLabel, getToothName, parseSurfaces, VITA_SHADE_HEX } from '../dentalAnatomy';
import type { DentalProcedure, ToothFinding, ToothFindingType, ToothRecord, ToothStatus } from '../types';
import { toothStatusBadgeStyle, toothStatusLabel } from '../utils';

interface Props {
    selectedTooth: number;
    isAr: boolean;
    currency: string;
    procedures: DentalProcedure[];
    shades: string[];
    surfaces: string[];
    records: ToothRecord[];
    findings: ToothFinding[];
    procedureId: number;
    price: string;
    shade: string;
    surface: string;
    status: ToothStatus;
    phase: 1 | 2 | 3;
    notes: string;
    saving: boolean;
    error: string | null;
    onClose: () => void;
    onOpenLabModal: () => void;
    onProcedureSelect: (id: number) => void;
    onPriceChange: (val: string) => void;
    onShadeChange: (val: string) => void;
    onSurfaceChange: (val: string) => void;
    onStatusChange: (val: ToothStatus) => void;
    onPhaseChange: (val: 1 | 2 | 3) => void;
    onNotesChange: (val: string) => void;
    onSubmit: (e: React.FormEvent) => void;
    onRecordStatusChange: (record: ToothRecord, newStatus: ToothStatus) => void;
    onDeleteRecord: (recordId: number) => void;
    onAddFinding: (payload: { finding_type: ToothFindingType; surface: string; notes: string }) => Promise<void>;
    onDeleteFinding: (findingId: number) => void;
}

const FINDING_STYLES: Record<ToothFindingType, { active: string; idle: string; dot: string }> = {
    decay: {
        active: 'bg-amber-900/10 border-amber-700 text-amber-900 ring-1 ring-amber-600/40',
        idle: 'bg-white border-slate-200 text-slate-700 hover:border-amber-400',
        dot: 'bg-[#6b3e26]',
    },
    missing: {
        active: 'bg-slate-200/80 border-slate-600 text-slate-900 ring-1 ring-slate-500/40',
        idle: 'bg-white border-slate-200 text-slate-700 hover:border-slate-400',
        dot: 'bg-slate-400',
    },
    old_work: {
        active: 'bg-slate-100 border-slate-500 text-slate-900 ring-1 ring-slate-400/40',
        idle: 'bg-white border-slate-200 text-slate-700 hover:border-slate-400',
        dot: 'bg-slate-600',
    },
};

export const ToothProcedureDrawer: React.FC<Props> = ({
    selectedTooth,
    isAr,
    currency,
    procedures,
    shades,
    surfaces,
    records,
    findings,
    procedureId,
    price,
    shade,
    surface,
    status,
    phase,
    notes,
    saving,
    error,
    onClose,
    onOpenLabModal,
    onProcedureSelect,
    onPriceChange,
    onShadeChange,
    onSurfaceChange,
    onStatusChange,
    onPhaseChange,
    onNotesChange,
    onSubmit,
    onRecordStatusChange,
    onDeleteRecord,
    onAddFinding,
    onDeleteFinding,
}) => {
    const [activeTab, setActiveTab] = useState<'treatment' | 'exam'>('treatment');
    const [findingType, setFindingType] = useState<ToothFindingType>('decay');
    const [findingSurface, setFindingSurface] = useState('');
    const [findingNotes, setFindingNotes] = useState('');

    const handleFindingSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        void onAddFinding({
            finding_type: findingType,
            surface: findingSurface,
            notes: findingNotes,
        }).then(() => {
            setFindingSurface('');
            setFindingNotes('');
        });
    };

    const toggleSurfaceCode = (current: string, code: string): string => {
        const list = parseSurfaces(current) as string[];
        const next = list.includes(code)
            ? list.filter((s) => s !== code)
            : [...list, code];
        return surfaces.filter((sf) => next.includes(sf)).join('');
    };

    return (
        <div className="rounded-2xl bg-slate-50 border border-primary-200 p-4 space-y-4">
            {/* Header */}
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="flex items-center gap-2 min-w-0">
                    <span className="px-2.5 py-1 rounded-lg bg-primary-600 text-white text-sm font-bold shrink-0">
                        #{selectedTooth}
                    </span>
                    <div className="min-w-0">
                        <h3 className="text-sm font-bold text-slate-900 truncate">
                            {getToothName(selectedTooth, isAr)}
                        </h3>
                        {findings.length > 0 && (
                            <div className="flex flex-wrap items-center gap-1 mt-0.5">
                                {findings.map((f) => (
                                    <span
                                        key={f.id}
                                        className="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[10px] font-semibold"
                                    >
                                        {findingLabel(f.finding_type, isAr)}
                                        {f.surface ? ` (${f.surface})` : ''}
                                    </span>
                                ))}
                            </div>
                        )}
                    </div>
                </div>
                <div className="flex items-center gap-2">
                    <button
                        type="button"
                        onClick={onOpenLabModal}
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold border border-indigo-200"
                    >
                        <FlaskConical className="w-3.5 h-3.5" />
                        {isAr ? 'إرسال للمعمل' : 'Lab Order'}
                    </button>
                    <button
                        type="button"
                        onClick={onClose}
                        className="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200"
                    >
                        <X className="w-4 h-4" />
                    </button>
                </div>
            </div>

            {/* Tabs: Treatment vs Found at Exam */}
            <div className="inline-flex rounded-xl bg-white border border-slate-200 p-1">
                <button
                    type="button"
                    onClick={() => setActiveTab('treatment')}
                    className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition ${
                        activeTab === 'treatment'
                            ? 'bg-primary-600 text-white shadow-sm'
                            : 'text-slate-600 hover:text-slate-900'
                    }`}
                >
                    <Stethoscope className="w-3.5 h-3.5" />
                    {isAr ? 'إجراء علاجي' : 'Treatment'}
                    {records.length > 0 && (
                        <span className="px-1.5 rounded-full bg-white/25 text-[10px]">{records.length}</span>
                    )}
                </button>
                <button
                    type="button"
                    onClick={() => setActiveTab('exam')}
                    className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition ${
                        activeTab === 'exam'
                            ? 'bg-slate-900 text-white shadow-sm'
                            : 'text-slate-600 hover:text-slate-900'
                    }`}
                >
                    <SearchCheck className="w-3.5 h-3.5" />
                    {isAr ? 'لقيت بالفحص' : 'Found at Exam'}
                    {findings.length > 0 && (
                        <span className="px-1.5 rounded-full bg-white/25 text-[10px]">{findings.length}</span>
                    )}
                </button>
            </div>

            {error && (
                <div className="rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700">{error}</div>
            )}

            {activeTab === 'treatment' ? (
                <>
                    <form onSubmit={onSubmit} className="space-y-3">
                        <div className="grid grid-cols-1 sm:grid-cols-12 gap-3">
                            <div className="sm:col-span-5">
                                <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                                    {isAr ? 'الإجراء' : 'Procedure'}
                                </label>
                                <select
                                    value={procedureId}
                                    onChange={(e) => onProcedureSelect(Number(e.target.value))}
                                    className="w-full rounded-xl border-slate-200 text-sm"
                                    required
                                >
                                    {procedures.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.name} — {p.default_price.toFixed(2)} {currency}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="sm:col-span-2">
                                <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                                    {isAr ? 'السعر' : 'Price'}
                                </label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    value={price}
                                    onChange={(e) => onPriceChange(e.target.value)}
                                    className="w-full rounded-xl border-slate-200 text-sm"
                                    required
                                />
                            </div>
                            <div className="sm:col-span-4">
                                <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                                    {isAr ? 'الأسطح (اختر واحداً أو أكثر مثل MOD)' : 'Surfaces (multi-select e.g. MOD)'}
                                </label>
                                <div className="flex flex-wrap items-center gap-1">
                                    {surfaces.map((sf) => {
                                        const active = parseSurfaces(surface).includes(sf as ReturnType<typeof parseSurfaces>[number]);
                                        return (
                                            <button
                                                key={sf}
                                                type="button"
                                                onClick={() => onSurfaceChange(toggleSurfaceCode(surface, sf))}
                                                className={`w-8 h-8 rounded-lg border text-xs font-bold transition ${
                                                    active
                                                        ? 'bg-primary-600 text-white border-primary-600 shadow-sm'
                                                        : 'bg-white text-slate-600 border-slate-200 hover:border-primary-400'
                                                }`}
                                            >
                                                {sf}
                                            </button>
                                        );
                                    })}
                                    {surface && (
                                        <button
                                            type="button"
                                            onClick={() => onSurfaceChange('')}
                                            className="px-2 h-8 rounded-lg border border-slate-200 bg-slate-100 text-[10px] font-bold text-slate-600 hover:bg-slate-200"
                                            title={isAr ? 'مسح' : 'Clear'}
                                        >
                                            {surface} ×
                                        </button>
                                    )}
                                </div>
                            </div>
                            <div className="sm:col-span-3">
                                <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                                    {isAr ? 'الحالة' : 'Status'}
                                </label>
                                <select
                                    value={status}
                                    onChange={(e) => onStatusChange(e.target.value as ToothStatus)}
                                    className="w-full rounded-xl border-slate-200 text-sm"
                                >
                                    <option value="planned">{toothStatusLabel('planned', isAr)}</option>
                                    <option value="in_progress">{toothStatusLabel('in_progress', isAr)}</option>
                                    <option value="completed">{toothStatusLabel('completed', isAr)}</option>
                                </select>
                            </div>
                            <div className="sm:col-span-12 flex flex-wrap items-center gap-1.5">
                                <span className="text-[11px] font-semibold text-slate-600 me-1">
                                    {isAr ? 'المرحلة:' : 'Phase:'}
                                </span>
                                {([1, 2, 3] as const).map((p) => (
                                    <button
                                        key={p}
                                        type="button"
                                        onClick={() => onPhaseChange(p)}
                                        className={`px-2.5 py-1 rounded-lg border text-[11px] font-semibold transition ${
                                            phase === p
                                                ? 'bg-slate-900 text-white border-slate-900'
                                                : 'bg-white text-slate-600 border-slate-200 hover:border-slate-400'
                                        }`}
                                    >
                                        {p === 1
                                            ? (isAr ? 'مرحلة 1: عاجل' : 'Phase 1: Urgent')
                                            : p === 2
                                                ? (isAr ? 'مرحلة 2: علاجي' : 'Phase 2: Restorative')
                                                : (isAr ? 'مرحلة 3: تجميلي' : 'Phase 3: Cosmetic')}
                                    </button>
                                ))}
                            </div>
                        </div>

                        {/* Visual VITA Crown Shade Swatches (live-previews on 3D tooth) */}
                        <div>
                            <div className="flex items-center justify-between mb-1.5">
                                <label className="text-[11px] font-semibold text-slate-600">
                                    {isAr ? 'لون التاج (Shade) — معاينة مباشرة على السن' : 'Crown Shade — live 3D preview'}
                                </label>
                                {shade && (
                                    <span className="text-[11px] font-bold text-primary-700">{shade}</span>
                                )}
                            </div>
                            <div className="flex flex-wrap items-center gap-1.5">
                                <button
                                    type="button"
                                    onClick={() => onShadeChange('')}
                                    className={`h-8 px-2.5 rounded-lg border text-[11px] font-semibold transition ${
                                        shade === ''
                                            ? 'bg-slate-900 text-white border-slate-900'
                                            : 'bg-white text-slate-500 border-slate-200 hover:border-slate-400'
                                    }`}
                                >
                                    —
                                </button>
                                {shades.map((s) => {
                                    const hex = VITA_SHADE_HEX[s] ?? '#ece2c6';
                                    const active = shade === s;
                                    return (
                                        <button
                                            key={s}
                                            type="button"
                                            onClick={() => onShadeChange(s)}
                                            className={`flex flex-col items-center justify-center w-11 py-1 rounded-lg border transition ${
                                                active
                                                    ? 'border-primary-600 bg-primary-50 ring-2 ring-primary-200 shadow-sm'
                                                    : 'border-slate-200 bg-white hover:border-primary-300'
                                            }`}
                                            title={s}
                                        >
                                            <span
                                                className="w-6 h-4 rounded border border-slate-300/80 shadow-inner"
                                                style={{ backgroundColor: hex }}
                                            />
                                            <span className={`text-[10px] font-bold mt-0.5 leading-none ${active ? 'text-primary-800' : 'text-slate-600'}`}>
                                                {s}
                                            </span>
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-12 gap-3">
                            <div className="sm:col-span-9">
                                <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                                    {isAr ? 'ملاحظات' : 'Notes'}
                                </label>
                                <input
                                    type="text"
                                    value={notes}
                                    onChange={(e) => onNotesChange(e.target.value)}
                                    className="w-full rounded-xl border-slate-200 text-sm"
                                />
                            </div>
                            <div className="sm:col-span-3 flex items-end">
                                <button
                                    type="submit"
                                    disabled={saving}
                                    className="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 disabled:opacity-50 text-white text-sm font-semibold shadow-sm"
                                >
                                    <Plus className="w-4 h-4" />
                                    {isAr ? 'إضافة' : 'Add'}
                                </button>
                            </div>
                        </div>
                    </form>

                    {records.length > 0 && (
                        <div className="space-y-2 pt-2 border-t border-slate-200">
                            {records.map((rec) => (
                                <div key={rec.id} className="flex flex-wrap items-center justify-between gap-2 bg-white rounded-xl border border-slate-200 px-3 py-2">
                                    <div className="min-w-0">
                                        <p className="text-sm font-semibold text-slate-900 flex items-center gap-2">
                                            <span className="w-2.5 h-2.5 rounded-full" style={{ backgroundColor: rec.color_code }} />
                                            <span>{rec.procedure_name}</span>
                                            {rec.shade && (
                                                <span className="inline-flex items-center gap-1 text-xs px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">
                                                    <span
                                                        className="w-2.5 h-2.5 rounded-sm border border-slate-300"
                                                        style={{ backgroundColor: VITA_SHADE_HEX[rec.shade] ?? '#ece2c6' }}
                                                    />
                                                    {rec.shade}
                                                </span>
                                            )}
                                            {rec.surface && <span className="text-xs px-1.5 py-0.5 rounded bg-slate-100 text-slate-600">{rec.surface}</span>}
                                        </p>
                                        {rec.notes && <p className="text-xs text-slate-500">{rec.notes}</p>}
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <select
                                            value={rec.status}
                                            onChange={(e) => onRecordStatusChange(rec, e.target.value as ToothStatus)}
                                            className={`rounded-lg border text-xs font-semibold py-1 px-2 ${toothStatusBadgeStyle[rec.status]}`}
                                        >
                                            <option value="planned">{toothStatusLabel('planned', isAr)}</option>
                                            <option value="in_progress">{toothStatusLabel('in_progress', isAr)}</option>
                                            <option value="completed">{toothStatusLabel('completed', isAr)}</option>
                                        </select>
                                        <span className="text-xs font-bold text-slate-900 tabular-nums">
                                            {rec.price.toFixed(2)} {currency}
                                        </span>
                                        <button
                                            type="button"
                                            onClick={() => onDeleteRecord(rec.id)}
                                            className="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50"
                                        >
                                            <Trash2 className="w-4 h-4" />
                                        </button>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </>
            ) : (
                <div className="space-y-4">
                    <p className="text-xs text-slate-500">
                        {isAr
                            ? 'سجّل ما وجدته في الفحص المبدئي بدون إضافته للفاتورة أو خطة الأسعار.'
                            : 'Record baseline exam observations separately — these do not affect the treatment plan total.'}
                    </p>

                    <form onSubmit={handleFindingSubmit} className="space-y-3">
                        <div className="grid grid-cols-3 gap-2">
                            {(['decay', 'missing', 'old_work'] as ToothFindingType[]).map((type) => {
                                const active = findingType === type;
                                const style = FINDING_STYLES[type];
                                return (
                                    <button
                                        key={type}
                                        type="button"
                                        onClick={() => setFindingType(type)}
                                        className={`flex items-center justify-center gap-2 rounded-xl border px-3 py-2.5 text-xs font-bold transition ${
                                            active ? style.active : style.idle
                                        }`}
                                    >
                                        <span className={`w-2.5 h-2.5 rounded-full ${style.dot}`} />
                                        {findingLabel(type, isAr)}
                                    </button>
                                );
                            })}
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-12 gap-3">
                            <div className="sm:col-span-5">
                                <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                                    {isAr ? 'الأسطح (اختياري — مثل MOD)' : 'Surfaces (optional — e.g. MOD)'}
                                </label>
                                <div className="flex flex-wrap items-center gap-1">
                                    {surfaces.map((sf) => {
                                        const active = parseSurfaces(findingSurface).includes(sf as ReturnType<typeof parseSurfaces>[number]);
                                        return (
                                            <button
                                                key={sf}
                                                type="button"
                                                onClick={() => setFindingSurface(toggleSurfaceCode(findingSurface, sf))}
                                                className={`w-8 h-8 rounded-lg border text-xs font-bold transition ${
                                                    active
                                                        ? 'bg-amber-800 text-white border-amber-800 shadow-sm'
                                                        : 'bg-white text-slate-600 border-slate-200 hover:border-amber-500'
                                                }`}
                                            >
                                                {sf}
                                            </button>
                                        );
                                    })}
                                    {findingSurface && (
                                        <button
                                            type="button"
                                            onClick={() => setFindingSurface('')}
                                            className="px-2 h-8 rounded-lg border border-slate-200 bg-slate-100 text-[10px] font-bold text-slate-600"
                                        >
                                            {findingSurface} ×
                                        </button>
                                    )}
                                </div>
                            </div>
                            <div className="sm:col-span-4">
                                <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                                    {isAr ? 'ملاحظة الفحص' : 'Exam Note'}
                                </label>
                                <input
                                    type="text"
                                    value={findingNotes}
                                    onChange={(e) => setFindingNotes(e.target.value)}
                                    placeholder={isAr ? 'مثال: تسوس عميق...' : 'e.g. Deep caries...'}
                                    className="w-full rounded-xl border-slate-200 text-sm"
                                />
                            </div>
                            <div className="sm:col-span-3 flex items-end">
                                <button
                                    type="submit"
                                    disabled={saving}
                                    className="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-white text-sm font-semibold shadow-sm"
                                >
                                    <Plus className="w-4 h-4" />
                                    {isAr ? 'حفظ' : 'Save'}
                                </button>
                            </div>
                        </div>
                    </form>

                    {findings.length > 0 && (
                        <div className="space-y-2 pt-2 border-t border-slate-200">
                            {findings.map((f) => (
                                <div key={f.id} className="flex items-center justify-between gap-2 bg-white rounded-xl border border-slate-200 px-3 py-2">
                                    <div className="min-w-0">
                                        <p className="text-sm font-semibold text-slate-900 flex items-center gap-2">
                                            <span className={`w-2.5 h-2.5 rounded-full ${FINDING_STYLES[f.finding_type].dot}`} />
                                            <span>{findingLabel(f.finding_type, isAr)}</span>
                                            {f.surface && (
                                                <span className="text-xs px-1.5 py-0.5 rounded bg-slate-100 text-slate-600">{f.surface}</span>
                                            )}
                                        </p>
                                        {f.notes && <p className="text-xs text-slate-500">{f.notes}</p>}
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => onDeleteFinding(f.id)}
                                        className="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50"
                                    >
                                        <Trash2 className="w-4 h-4" />
                                    </button>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            )}
        </div>
    );
};
