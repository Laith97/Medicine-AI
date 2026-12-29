import React, { useMemo, useState } from 'react';
import { AlertTriangle, CheckCircle2 } from 'lucide-react';
import type { ChartState, CreatedLabOrderSummary, ToothRecord, ToothStatus } from '../types';
import { getErrorMessage } from '../utils';
import { FdiToothArch } from './FdiToothArch';
import { LabOrderCreatedBanner, QuickLabOrderModal } from './QuickLabOrderModal';
import { ToothProcedureDrawer } from './ToothProcedureDrawer';
import { TreatmentPlanSidebar } from './TreatmentPlanSidebar';
import { VoiceDentalDictation } from './VoiceDentalDictation';

interface Props {
    initialState: ChartState;
}

interface ChartApiResponse {
    success?: boolean;
    message?: string;
    state?: ChartState;
    lab_order?: CreatedLabOrderSummary;
}

export const FdiDentalChart: React.FC<Props> = ({ initialState }) => {
    const [state, setState] = useState<ChartState>(initialState);
    const [selectedTooth, setSelectedTooth] = useState<number | null>(null);
    const [saving, setSaving] = useState(false);
    const [toast, setToast] = useState<string | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [labError, setLabError] = useState<string | null>(null);
    const [createdLabOrder, setCreatedLabOrder] = useState<CreatedLabOrderSummary | null>(null);

    // Drawer form state
    const [procedureId, setProcedureId] = useState<number>(initialState.procedures[0]?.id ?? 0);
    const [price, setPrice] = useState<string>(String(initialState.procedures[0]?.default_price ?? 0));
    const [shade, setShade] = useState<string>('');
    const [surface, setSurface] = useState<string>('');
    const [status, setStatus] = useState<ToothStatus>('planned');
    const [notes, setNotes] = useState<string>('');

    // Sync installments modal
    const [showSyncModal, setShowSyncModal] = useState(false);
    const [installmentCount, setInstallmentCount] = useState(3);
    const [firstDueDate, setFirstDueDate] = useState(new Date().toISOString().slice(0, 10));

    // Quick lab order modal
    const [showLabModal, setShowLabModal] = useState(false);
    const [labMaterial, setLabMaterial] = useState('Zirconia Crown');
    const [labName, setLabName] = useState('');
    const [labWhatsapp, setLabWhatsapp] = useState('');

    // Discount input
    const [discountInput, setDiscountInput] = useState(String(initialState.plan.discount_amount ?? 0));

    const csrfToken = useMemo(() => {
        const el = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
        return el?.content ?? '';
    }, []);

    const isAr = state.locale === 'ar';

    const recordsByTooth = useMemo(() => {
        const map = new Map<number, ToothRecord[]>();
        for (const r of state.records) {
            const list = map.get(r.tooth_number) ?? [];
            list.push(r);
            map.set(r.tooth_number, list);
        }
        return map;
    }, [state.records]);

    const showToastMessage = (msg: string) => {
        setToast(msg);
        window.setTimeout(() => setToast(null), 3500);
    };

    const jsonHeaders = () => ({
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
        Accept: 'application/json',
    });

    const openTooth = (tooth: number) => {
        setSelectedTooth(tooth);
        setError(null);
        const firstProc = state.procedures[0];
        if (firstProc) {
            setProcedureId(firstProc.id);
            setPrice(String(firstProc.default_price));
        }
        setShade('');
        setSurface('');
        setStatus('planned');
        setNotes('');
    };

    const handleProcedureSelect = (id: number) => {
        setProcedureId(id);
        const proc = state.procedures.find((p) => p.id === id);
        if (proc) {
            setPrice(String(proc.default_price));
        }
    };

    const handleAddRecord = async (e: React.FormEvent) => {
        e.preventDefault();
        if (!selectedTooth || !procedureId) return;
        setSaving(true);
        setError(null);
        try {
            const res = await fetch(state.endpoints.storeRecord, {
                method: 'POST',
                headers: jsonHeaders(),
                body: JSON.stringify({
                    tooth_number: selectedTooth,
                    procedure_id: procedureId,
                    price: Number(price) || 0,
                    shade: shade || null,
                    surface: surface || null,
                    status,
                    notes: notes || null,
                }),
            });
            const json = (await res.json()) as ChartApiResponse;
            if (!res.ok || !json.success || !json.state) {
                throw new Error(json.message || 'Failed to save tooth procedure.');
            }
            setState(json.state);
            setDiscountInput(String(json.state.plan.discount_amount ?? 0));
            setNotes('');
            showToastMessage(isAr ? 'تم إضافة الإجراء وتحديث خطة العلاج.' : 'Procedure added & treatment plan updated.');
        } catch (err: unknown) {
            setError(getErrorMessage(err, 'Error saving procedure.'));
        } finally {
            setSaving(false);
        }
    };

    const handleStatusChange = async (record: ToothRecord, newStatus: ToothStatus) => {
        try {
            const res = await fetch(`${state.endpoints.updateRecordBase}/${record.id}`, {
                method: 'PUT',
                headers: jsonHeaders(),
                body: JSON.stringify({ status: newStatus }),
            });
            const json = (await res.json()) as ChartApiResponse;
            if (res.ok && json.success && json.state) {
                setState(json.state);
            }
        } catch {
            showToastMessage(isAr ? 'تعذر تحديث الحالة.' : 'Could not update status.');
        }
    };

    const handleDeleteRecord = async (recordId: number) => {
        try {
            const res = await fetch(`${state.endpoints.updateRecordBase}/${recordId}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
            });
            const json = (await res.json()) as ChartApiResponse;
            if (res.ok && json.success && json.state) {
                setState(json.state);
                showToastMessage(isAr ? 'تم حذف الإجراء.' : 'Procedure removed.');
            }
        } catch {
            showToastMessage(isAr ? 'تعذر حذف الإجراء.' : 'Could not remove procedure.');
        }
    };

    const handleToggleDentition = async (type: 'adult' | 'deciduous') => {
        const res = await fetch(state.endpoints.chartSettings, {
            method: 'PATCH',
            headers: jsonHeaders(),
            body: JSON.stringify({ dentition_type: type }),
        });
        const json = (await res.json()) as ChartApiResponse;
        if (res.ok && json.success && json.state) {
            setState(json.state);
        }
    };

    const handleApplyDiscount = async () => {
        const res = await fetch(state.endpoints.chartSettings, {
            method: 'PATCH',
            headers: jsonHeaders(),
            body: JSON.stringify({ discount_amount: Number(discountInput) || 0 }),
        });
        const json = (await res.json()) as ChartApiResponse;
        if (res.ok && json.success && json.state) {
            setState(json.state);
            setDiscountInput(String(json.state.plan.discount_amount ?? 0));
            showToastMessage(isAr ? 'تم تحديث الخصم.' : 'Discount updated.');
        }
    };

    const handleSyncInstallments = async (e: React.FormEvent) => {
        e.preventDefault();
        setSaving(true);
        try {
            const res = await fetch(state.endpoints.syncInstallments, {
                method: 'POST',
                headers: jsonHeaders(),
                body: JSON.stringify({
                    installment_count: installmentCount,
                    first_due_date: firstDueDate,
                }),
            });
            const json = (await res.json()) as ChartApiResponse;
            if (res.ok && json.success && json.state) {
                setState(json.state);
                setShowSyncModal(false);
                showToastMessage(
                    isAr
                        ? `تم تقسيم خطة العلاج إلى ${installmentCount} أقساط.`
                        : `Treatment plan synced into ${installmentCount} installment(s).`
                );
            }
        } finally {
            setSaving(false);
        }
    };

    const handleCreateLabOrder = async (e: React.FormEvent) => {
        e.preventDefault();
        if (!labName.trim() || !labMaterial.trim()) return;
        setSaving(true);
        setLabError(null);
        try {
            const res = await fetch(state.endpoints.labOrderStore, {
                method: 'POST',
                headers: jsonHeaders(),
                body: JSON.stringify({
                    tooth_number: selectedTooth,
                    material: labMaterial.trim(),
                    shade: shade || null,
                    lab_name: labName.trim(),
                    lab_whatsapp: labWhatsapp.trim() || null,
                }),
            });
            const json = (await res.json()) as ChartApiResponse;
            if (!res.ok || !json.success || !json.lab_order) {
                throw new Error(json.message || (isAr ? 'تعذر إنشاء طلب المعمل.' : 'Failed to create lab order.'));
            }
            setCreatedLabOrder(json.lab_order);
            setShowLabModal(false);
            showToastMessage(isAr ? 'تم إنشاء طلب المعمل ورابط المتابعة.' : 'Lab order created with public tracking link.');
        } catch (err: unknown) {
            setLabError(getErrorMessage(err, 'Failed to create lab order.'));
        } finally {
            setSaving(false);
        }
    };

    const selectedToothRecords = selectedTooth ? recordsByTooth.get(selectedTooth) ?? [] : [];

    return (
        <div className="space-y-5">
            {toast && (
                <div className="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-2.5 text-sm font-medium text-emerald-800 flex items-center gap-2">
                    <CheckCircle2 className="w-4 h-4" />
                    {toast}
                </div>
            )}

            {createdLabOrder && (
                <LabOrderCreatedBanner
                    order={createdLabOrder}
                    isAr={isAr}
                    onCopy={() => {
                        void navigator.clipboard.writeText(createdLabOrder.tracking_url);
                        showToastMessage(isAr ? 'تم نسخ رابط المتابعة!' : 'Tracking link copied!');
                    }}
                    onDismiss={() => setCreatedLabOrder(null)}
                />
            )}

            {state.patient.allergies.length > 0 && (
                <div className="rounded-xl bg-rose-50 border border-rose-200 px-4 py-2.5 text-sm text-rose-800 flex flex-wrap items-center gap-2">
                    <AlertTriangle className="w-4 h-4 text-rose-600 shrink-0" />
                    <span className="font-bold">{isAr ? 'تنبيه حساسية:' : 'Allergy Alert:'}</span>
                    {state.patient.allergies.map((a) => (
                        <span key={a} className="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 text-xs font-semibold">
                            {a}
                        </span>
                    ))}
                </div>
            )}

            <VoiceDentalDictation
                state={state}
                csrfToken={csrfToken}
                onApplied={(newState, msg, labOrder) => {
                    setState(newState);
                    setDiscountInput(String(newState.plan.discount_amount ?? 0));
                    if (labOrder) {
                        setCreatedLabOrder(labOrder);
                    }
                    showToastMessage(msg);
                }}
            />

            <div className="grid grid-cols-1 xl:grid-cols-12 gap-5">
                <div className="xl:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-5">
                    <FdiToothArch
                        dentitionType={state.chart.dentition_type}
                        isAr={isAr}
                        selectedTooth={selectedTooth}
                        recordsByTooth={recordsByTooth}
                        onSelectTooth={openTooth}
                        onToggleDentition={(type) => { void handleToggleDentition(type); }}
                    />

                    {selectedTooth !== null && (
                        <ToothProcedureDrawer
                            selectedTooth={selectedTooth}
                            isAr={isAr}
                            currency={state.currency}
                            procedures={state.procedures}
                            shades={state.shades}
                            surfaces={state.surfaces}
                            records={selectedToothRecords}
                            procedureId={procedureId}
                            price={price}
                            shade={shade}
                            surface={surface}
                            status={status}
                            notes={notes}
                            saving={saving}
                            error={error}
                            onClose={() => setSelectedTooth(null)}
                            onOpenLabModal={() => { setLabError(null); setShowLabModal(true); }}
                            onProcedureSelect={handleProcedureSelect}
                            onPriceChange={setPrice}
                            onShadeChange={setShade}
                            onSurfaceChange={setSurface}
                            onStatusChange={setStatus}
                            onNotesChange={setNotes}
                            onSubmit={(e) => { void handleAddRecord(e); }}
                            onRecordStatusChange={(rec, st) => { void handleStatusChange(rec, st); }}
                            onDeleteRecord={(id) => { void handleDeleteRecord(id); }}
                        />
                    )}
                </div>

                <div className="xl:col-span-4 space-y-4">
                    <TreatmentPlanSidebar
                        state={state}
                        isAr={isAr}
                        discountInput={discountInput}
                        showSyncModal={showSyncModal}
                        installmentCount={installmentCount}
                        firstDueDate={firstDueDate}
                        saving={saving}
                        onDiscountChange={setDiscountInput}
                        onApplyDiscount={() => { void handleApplyDiscount(); }}
                        onSelectTooth={openTooth}
                        onOpenSyncModal={() => setShowSyncModal(true)}
                        onCloseSyncModal={() => setShowSyncModal(false)}
                        onInstallmentCountChange={setInstallmentCount}
                        onFirstDueDateChange={setFirstDueDate}
                        onSyncSubmit={(e) => { void handleSyncInstallments(e); }}
                    />
                </div>
            </div>

            <QuickLabOrderModal
                open={showLabModal}
                isAr={isAr}
                selectedTooth={selectedTooth}
                material={labMaterial}
                labName={labName}
                labWhatsapp={labWhatsapp}
                saving={saving}
                error={labError}
                onMaterialChange={setLabMaterial}
                onLabNameChange={setLabName}
                onLabWhatsappChange={setLabWhatsapp}
                onClose={() => setShowLabModal(false)}
                onSubmit={(e) => { void handleCreateLabOrder(e); }}
            />
        </div>
    );
};
