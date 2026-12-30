import React from 'react';
import { FlaskConical, Plus, Trash2, X } from 'lucide-react';
import type { DentalProcedure, ToothRecord, ToothStatus } from '../types';
import { toothStatusBadgeStyle, toothStatusLabel } from '../utils';

interface Props {
    selectedTooth: number;
    isAr: boolean;
    currency: string;
    procedures: DentalProcedure[];
    shades: string[];
    surfaces: string[];
    records: ToothRecord[];
    procedureId: number;
    price: string;
    shade: string;
    surface: string;
    status: ToothStatus;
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
    onNotesChange: (val: string) => void;
    onSubmit: (e: React.FormEvent) => void;
    onRecordStatusChange: (record: ToothRecord, newStatus: ToothStatus) => void;
    onDeleteRecord: (recordId: number) => void;
}

export const ToothProcedureDrawer: React.FC<Props> = ({
    selectedTooth,
    isAr,
    currency,
    procedures,
    shades,
    surfaces,
    records,
    procedureId,
    price,
    shade,
    surface,
    status,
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
    onNotesChange,
    onSubmit,
    onRecordStatusChange,
    onDeleteRecord,
}) => {
    return (
        <div className="rounded-2xl bg-slate-50 border border-primary-200 p-4 space-y-4">
            <div className="flex items-center justify-between gap-2">
                <div className="flex items-center gap-2">
                    <span className="px-2.5 py-1 rounded-lg bg-primary-600 text-white text-sm font-bold">
                        #{selectedTooth}
                    </span>
                    <h3 className="text-sm font-bold text-slate-900">
                        {isAr ? `إجراءات السن ${selectedTooth}` : `Tooth #${selectedTooth} Procedures`}
                    </h3>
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

            {error && (
                <div className="rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700">{error}</div>
            )}

            <form onSubmit={onSubmit} className="grid grid-cols-1 sm:grid-cols-12 gap-3">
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
                <div className="sm:col-span-2">
                    <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                        {isAr ? 'اللون' : 'Shade'}
                    </label>
                    <select
                        value={shade}
                        onChange={(e) => onShadeChange(e.target.value)}
                        className="w-full rounded-xl border-slate-200 text-sm"
                    >
                        <option value="">—</option>
                        {shades.map((s) => (
                            <option key={s} value={s}>{s}</option>
                        ))}
                    </select>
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
                <div className="sm:col-span-3">
                    <label className="block text-[11px] font-semibold text-slate-600 mb-1">
                        {isAr ? 'السطح' : 'Surface'}
                    </label>
                    <select
                        value={surface}
                        onChange={(e) => onSurfaceChange(e.target.value)}
                        className="w-full rounded-xl border-slate-200 text-sm"
                    >
                        <option value="">—</option>
                        {surfaces.map((sf) => (
                            <option key={sf} value={sf}>{sf}</option>
                        ))}
                    </select>
                </div>
                <div className="sm:col-span-6">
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
            </form>

            {records.length > 0 && (
                <div className="space-y-2 pt-2 border-t border-slate-200">
                    {records.map((rec) => (
                        <div key={rec.id} className="flex flex-wrap items-center justify-between gap-2 bg-white rounded-xl border border-slate-200 px-3 py-2">
                            <div className="min-w-0">
                                <p className="text-sm font-semibold text-slate-900 flex items-center gap-2">
                                    <span className="w-2.5 h-2.5 rounded-full" style={{ backgroundColor: rec.color_code }} />
                                    <span>{rec.procedure_name}</span>
                                    {rec.shade && <span className="text-xs px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">{rec.shade}</span>}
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
        </div>
    );
};
