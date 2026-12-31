import React from 'react';
import { CreditCard, Printer, X } from 'lucide-react';
import type { ChartState } from '../types';
import { toothStatusLabel } from '../utils';

interface Props {
    state: ChartState;
    isAr: boolean;
    discountInput: string;
    showSyncModal: boolean;
    installmentCount: number;
    firstDueDate: string;
    saving: boolean;
    onDiscountChange: (val: string) => void;
    onApplyDiscount: () => void;
    onSelectTooth: (tooth: number) => void;
    onOpenSyncModal: () => void;
    onCloseSyncModal: () => void;
    onInstallmentCountChange: (count: number) => void;
    onFirstDueDateChange: (date: string) => void;
    onSyncSubmit: (e: React.FormEvent) => void;
    onBeforePrintPlan?: () => void;
}

export const TreatmentPlanSidebar: React.FC<Props> = ({
    state,
    isAr,
    discountInput,
    showSyncModal,
    installmentCount,
    firstDueDate,
    saving,
    onDiscountChange,
    onApplyDiscount,
    onSelectTooth,
    onOpenSyncModal,
    onCloseSyncModal,
    onInstallmentCountChange,
    onFirstDueDateChange,
    onSyncSubmit,
    onBeforePrintPlan,
}) => {
    const canSync = state.plan.net_amount > 0 || state.installments_summary.remaining_total > 0 || state.installments_summary.count > 0;
    const findingsCount = state.findings?.length ?? 0;

    return (
        <>
            <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
                <div className="flex items-center justify-between gap-2">
                    <h3 className="text-sm font-bold text-slate-900">
                        {isAr ? 'خطة العلاج والتكلفة' : 'Treatment Plan Total'}
                    </h3>
                    <div className="flex items-center gap-1.5">
                        {findingsCount > 0 && (
                            <span className="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700" title={isAr ? 'نتائج فحص غير مفوترة' : 'Non-billed baseline findings'}>
                                {findingsCount} {isAr ? 'فحص' : 'exam'}
                            </span>
                        )}
                        <span className="text-xs font-semibold px-2 py-0.5 rounded-full bg-primary-50 text-primary-700">
                            {state.records.length} {isAr ? 'إجراء' : 'items'}
                        </span>
                    </div>
                </div>

                <div className="max-h-72 overflow-y-auto space-y-2 dental-scrollbar pe-1">
                    {state.records.length === 0 ? (
                        <p className="text-xs text-slate-400 text-center py-6">
                            {isAr ? 'لم يتم تسجيل إجراءات بعد.' : 'No procedures recorded yet.'}
                        </p>
                    ) : (
                        state.records.map((rec) => (
                            <div key={rec.id} className="flex items-center justify-between gap-2 text-xs py-2 border-b border-slate-100 last:border-0">
                                <button
                                    type="button"
                                    onClick={() => onSelectTooth(rec.tooth_number)}
                                    className="text-start min-w-0 flex-1"
                                >
                                    <span className="font-bold text-primary-700 me-1.5">#{rec.tooth_number}</span>
                                    <span className="font-medium text-slate-800">{rec.procedure_name}</span>
                                    <span className="block text-[11px] text-slate-400">
                                        {toothStatusLabel(rec.status, isAr)}{rec.shade ? ` • ${rec.shade}` : ''}
                                    </span>
                                </button>
                                <span className="font-bold text-slate-900 tabular-nums shrink-0">
                                    {rec.price.toFixed(2)}
                                </span>
                            </div>
                        ))
                    )}
                </div>

                <div className="pt-3 border-t border-slate-200 space-y-2 text-sm">
                    <div className="flex justify-between text-slate-600">
                        <span>{isAr ? 'المجموع الفرعي' : 'Subtotal'}</span>
                        <span className="font-semibold tabular-nums">
                            {state.plan.total_amount.toFixed(2)} {state.currency}
                        </span>
                    </div>
                    <div className="flex items-center justify-between gap-2 text-slate-600">
                        <span>{isAr ? 'الخصم' : 'Discount'}</span>
                        <div className="flex items-center gap-1.5">
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                value={discountInput}
                                onChange={(e) => onDiscountChange(e.target.value)}
                                className="w-24 rounded-lg border-slate-200 text-xs py-1 px-2 text-end"
                            />
                            <button
                                type="button"
                                onClick={onApplyDiscount}
                                className="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] font-semibold text-slate-700"
                            >
                                {isAr ? 'تطبيق' : 'Set'}
                            </button>
                        </div>
                    </div>
                    <div className="flex justify-between text-base font-bold text-slate-900 pt-2 border-t border-slate-100">
                        <span>{isAr ? 'الصافي المطلوب' : 'Net Total'}</span>
                        <span className="text-primary-700 tabular-nums">
                            {state.plan.net_amount.toFixed(2)} {state.currency}
                        </span>
                    </div>
                    <div className="flex justify-between text-xs text-emerald-700">
                        <span>{isAr ? 'المدفوع' : 'Paid'}</span>
                        <span className="font-semibold tabular-nums">
                            {state.installments_summary.paid_total.toFixed(2)} {state.currency}
                        </span>
                    </div>
                    <div className="flex justify-between text-xs text-amber-700">
                        <span>{isAr ? 'المتبقي' : 'Remaining'}</span>
                        <span className="font-semibold tabular-nums">
                            {state.installments_summary.remaining_total.toFixed(2)} {state.currency}
                        </span>
                    </div>
                    <p className="text-[11px] text-emerald-700 bg-emerald-50 border border-emerald-100 rounded-lg px-2.5 py-1.5 text-center font-medium">
                        {isAr ? 'يتم تحديث دفتر الأقساط تلقائياً عند كل تعديل' : 'Billing ledger auto-syncs with every plan update'}
                    </p>
                </div>

                <div className="space-y-2 pt-2">
                    <button
                        type="button"
                        onClick={onOpenSyncModal}
                        disabled={!canSync}
                        className="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-40 text-white text-sm font-semibold shadow-sm transition"
                    >
                        <CreditCard className="w-4 h-4" />
                        {isAr ? 'تقسيم الأقساط' : 'Split Installments'}
                    </button>
                    {state.endpoints.printTreatmentPlan && (
                        <a
                            href={state.endpoints.printTreatmentPlan}
                            target="_blank"
                            rel="noopener"
                            onClick={onBeforePrintPlan}
                            className="w-full inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-800 text-xs font-semibold transition"
                        >
                            <Printer className="w-4 h-4" />
                            {isAr ? 'طباعة / تحميل خطة العلاج' : 'Print / Download Plan'}
                        </a>
                    )}
                    <a
                        href={state.endpoints.financeUrl}
                        className="block text-center text-xs font-semibold text-primary-700 hover:underline"
                    >
                        {isAr ? 'عرض الدفعات وطلبات المعمل ←' : 'View Payments & Lab Orders →'}
                    </a>
                </div>
            </div>

            {showSyncModal && (
                <div className="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
                    <form onSubmit={onSyncSubmit} className="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                        <div className="flex items-center justify-between">
                            <h3 className="text-base font-bold text-slate-900">
                                {isAr ? 'تقسيم خطة العلاج إلى أقساط' : 'Sync Plan to Installments'}
                            </h3>
                            <button type="button" onClick={onCloseSyncModal} className="text-slate-400 hover:text-slate-700">
                                <X className="w-5 h-5" />
                            </button>
                        </div>
                        <p className="text-xs text-slate-500">
                            {isAr ? 'المبلغ المتبقي:' : 'Remaining balance:'}{' '}
                            <strong className="text-slate-900">{state.installments_summary.remaining_total.toFixed(2)} {state.currency}</strong>
                        </p>
                        <div className="space-y-3">
                            <div>
                                <label className="block text-xs font-semibold text-slate-700 mb-1">
                                    {isAr ? 'عدد الأقساط (1 - 12)' : 'Number of Installments (1 - 12)'}
                                </label>
                                <input
                                    type="number"
                                    min={1}
                                    max={12}
                                    value={installmentCount}
                                    onChange={(e) => onInstallmentCountChange(Number(e.target.value))}
                                    className="w-full rounded-xl border-slate-200 text-sm"
                                    required
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-semibold text-slate-700 mb-1">
                                    {isAr ? 'تاريخ أول قسط' : 'First Due Date'}
                                </label>
                                <input
                                    type="date"
                                    value={firstDueDate}
                                    onChange={(e) => onFirstDueDateChange(e.target.value)}
                                    className="w-full rounded-xl border-slate-200 text-sm"
                                    required
                                />
                            </div>
                        </div>
                        <div className="flex justify-end gap-2 pt-2">
                            <button
                                type="button"
                                onClick={onCloseSyncModal}
                                className="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium text-slate-700"
                            >
                                {isAr ? 'إلغاء' : 'Cancel'}
                            </button>
                            <button
                                type="submit"
                                disabled={saving}
                                className="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold"
                            >
                                {isAr ? 'تأكيد التقسيم' : 'Create Installments'}
                            </button>
                        </div>
                    </form>
                </div>
            )}
        </>
    );
};
