import React, { useMemo, useState } from 'react';
import { Check, Columns2, CreditCard, Plus, Printer, X } from 'lucide-react';
import type { ChartState, ToothRecord } from '../types';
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
    onSwitchPlan: (planId: number) => void;
    onCreatePlanOption: (payload: { title: string; option_label: string; clone: boolean }) => Promise<void>;
    onAcceptPlan: (planId: number) => void;
}

const phaseLabel = (phase: number, isAr: boolean): string => {
    if (phase === 2) return isAr ? 'المرحلة 2 — الترميم والعلاج الأساسي' : 'Phase 2 — Restorative / Core';
    if (phase === 3) return isAr ? 'المرحلة 3 — التجميل والمتابعة' : 'Phase 3 — Cosmetic / Maintenance';
    return isAr ? 'المرحلة 1 — العاجل والألم' : 'Phase 1 — Urgent / Pain';
};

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
    onSwitchPlan,
    onCreatePlanOption,
    onAcceptPlan,
}) => {
    const [showNewOptionModal, setShowNewOptionModal] = useState(false);
    const [optionTitle, setOptionTitle] = useState('');
    const [optionLabel, setOptionLabel] = useState('');
    const [cloneCurrent, setCloneCurrent] = useState(true);

    const canSync = state.plan.status === 'active'
        && (state.plan.net_amount > 0 || state.installments_summary.remaining_total > 0 || state.installments_summary.count > 0);
    const findingsCount = state.findings?.length ?? 0;
    const plans = state.plans ?? [];

    const groupedRecords = useMemo(() => {
        const groups = new Map<number, ToothRecord[]>();
        for (const rec of state.records) {
            const p = rec.phase && [1, 2, 3].includes(rec.phase) ? rec.phase : 1;
            const list = groups.get(p) ?? [];
            list.push(rec);
            groups.set(p, list);
        }
        return Array.from(groups.entries()).sort(([a], [b]) => a - b);
    }, [state.records]);

    const handleCreateOptionSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!optionTitle.trim()) return;
        void onCreatePlanOption({
            title: optionTitle.trim(),
            option_label: optionLabel.trim() || optionTitle.trim(),
            clone: cloneCurrent,
        }).then(() => {
            setOptionTitle('');
            setOptionLabel('');
            setShowNewOptionModal(false);
        });
    };

    return (
        <>
            <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
                <div className="flex items-center justify-between gap-2">
                    <h3 className="text-sm font-bold text-slate-900">
                        {isAr ? 'خطة العلاج والتكلفة' : 'Treatment Plan Total'}
                    </h3>
                    <div className="flex items-center gap-1.5">
                        {findingsCount > 0 && (
                            <span className="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">
                                {findingsCount} {isAr ? 'فحص' : 'exam'}
                            </span>
                        )}
                        <span className="text-xs font-semibold px-2 py-0.5 rounded-full bg-primary-50 text-primary-700">
                            {state.records.length} {isAr ? 'إجراء' : 'items'}
                        </span>
                    </div>
                </div>

                {/* Multi-Option Plan Switcher */}
                <div className="space-y-2 pb-3 border-b border-slate-100">
                    <div className="flex flex-wrap items-center gap-1.5">
                        {plans.map((p) => {
                            const active = p.id === state.plan.id;
                            return (
                                <button
                                    key={p.id}
                                    type="button"
                                    onClick={() => onSwitchPlan(p.id)}
                                    className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition ${
                                        active
                                            ? 'bg-primary-600 text-white border-primary-600 shadow-sm'
                                            : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-primary-300'
                                    }`}
                                >
                                    {p.is_accepted && <Check className="w-3 h-3" />}
                                    <span>{p.option_label || p.title}</span>
                                </button>
                            );
                        })}
                        <button
                            type="button"
                            onClick={() => setShowNewOptionModal(true)}
                            className="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-semibold border border-dashed border-slate-300 text-slate-600 hover:border-primary-400 hover:text-primary-700"
                        >
                            <Plus className="w-3 h-3" />
                            {isAr ? 'خيار جديد' : 'New Option'}
                        </button>
                    </div>

                    {state.plan.status === 'draft' && (
                        <div className="flex items-center justify-between gap-2 rounded-lg bg-amber-50 border border-amber-200 px-2.5 py-1.5">
                            <span className="text-[11px] font-semibold text-amber-800">
                                {isAr ? 'مسودة — لا تؤثر على الفوترة حتى الاعتماد' : 'Draft — not billed until accepted'}
                            </span>
                            <button
                                type="button"
                                disabled={saving}
                                onClick={() => onAcceptPlan(state.plan.id)}
                                className="px-2.5 py-1 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold shrink-0"
                            >
                                {isAr ? 'اعتماد الخطة' : 'Accept Plan'}
                            </button>
                        </div>
                    )}

                    {plans.length >= 2 && state.endpoints.comparePlansUrl && (
                        <a
                            href={state.endpoints.comparePlansUrl}
                            target="_blank"
                            rel="noopener"
                            className="inline-flex items-center gap-1.5 text-[11px] font-semibold text-indigo-700 hover:underline"
                        >
                            <Columns2 className="w-3.5 h-3.5" />
                            {isAr ? 'مقارنة جميع الخيارات' : 'Compare Options'}
                        </a>
                    )}
                </div>

                {/* Records Grouped by Phase */}
                <div className="max-h-72 overflow-y-auto space-y-3 dental-scrollbar pe-1">
                    {state.records.length === 0 ? (
                        <p className="text-xs text-slate-400 text-center py-6">
                            {isAr ? 'لم يتم تسجيل إجراءات بعد.' : 'No procedures recorded yet.'}
                        </p>
                    ) : (
                        groupedRecords.map(([phaseNum, phaseItems]) => {
                            const phaseSum = phaseItems.reduce((sum, r) => sum + r.price, 0);
                            return (
                                <div key={phaseNum} className="space-y-1">
                                    <div className="flex items-center justify-between text-[10px] font-bold uppercase tracking-wide text-slate-500 bg-slate-50 px-2 py-1 rounded-md">
                                        <span>{phaseLabel(phaseNum, isAr)}</span>
                                        <span className="tabular-nums">{phaseSum.toFixed(2)}</span>
                                    </div>
                                    {phaseItems.map((rec) => (
                                        <div key={rec.id} className="flex items-center justify-between gap-2 text-xs py-1.5 border-b border-slate-100 last:border-0 px-1">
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
                                    ))}
                                </div>
                            );
                        })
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
                    {state.plan.status === 'active' && (
                        <p className="text-[11px] text-emerald-700 bg-emerald-50 border border-emerald-100 rounded-lg px-2.5 py-1.5 text-center font-medium">
                            {isAr ? 'يتم تحديث دفتر الأقساط تلقائياً عند كل تعديل' : 'Billing ledger auto-syncs with every plan update'}
                        </p>
                    )}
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

            {/* New Plan Option Modal */}
            {showNewOptionModal && (
                <div className="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
                    <form onSubmit={handleCreateOptionSubmit} className="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                        <div className="flex items-center justify-between">
                            <h3 className="text-base font-bold text-slate-900">
                                {isAr ? 'إنشاء خيار خطة علاج جديد' : 'Create Treatment Plan Option'}
                            </h3>
                            <button type="button" onClick={() => setShowNewOptionModal(false)} className="text-slate-400 hover:text-slate-700">
                                <X className="w-5 h-5" />
                            </button>
                        </div>
                        <div className="space-y-3">
                            <div>
                                <label className="block text-xs font-semibold text-slate-700 mb-1">
                                    {isAr ? 'اسم الخيار (مثال: الخيار الأفضل)' : 'Option Label (e.g. Good / Better / Best)'}
                                </label>
                                <input
                                    type="text"
                                    value={optionLabel}
                                    onChange={(e) => setOptionLabel(e.target.value)}
                                    placeholder={isAr ? 'الأفضل / الزراعة' : 'Best / Implant'}
                                    className="w-full rounded-xl border-slate-200 text-sm"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-semibold text-slate-700 mb-1">
                                    {isAr ? 'عنوان الخطة' : 'Plan Title'}
                                </label>
                                <input
                                    type="text"
                                    value={optionTitle}
                                    onChange={(e) => setOptionTitle(e.target.value)}
                                    required
                                    placeholder={isAr ? 'خطة تجميلية متكاملة' : 'Full Smile Restoration'}
                                    className="w-full rounded-xl border-slate-200 text-sm"
                                />
                            </div>
                            <label className="flex items-center gap-2 text-xs font-semibold text-slate-700">
                                <input
                                    type="checkbox"
                                    checked={cloneCurrent}
                                    onChange={(e) => setCloneCurrent(e.target.checked)}
                                    className="rounded border-slate-300 text-primary-600"
                                />
                                {isAr ? 'نسخ إجراءات الخطة الحالية' : 'Clone procedures from current plan'}
                            </label>
                        </div>
                        <div className="flex justify-end gap-2 pt-2">
                            <button
                                type="button"
                                onClick={() => setShowNewOptionModal(false)}
                                className="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium text-slate-700"
                            >
                                {isAr ? 'إلغاء' : 'Cancel'}
                            </button>
                            <button
                                type="submit"
                                disabled={saving}
                                className="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold"
                            >
                                {isAr ? 'إنشاء الخيار' : 'Create Option'}
                            </button>
                        </div>
                    </form>
                </div>
            )}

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
