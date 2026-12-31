import React, { Suspense, useMemo, useRef, useState } from 'react';
import { AlertTriangle, Box, CheckCircle2, Grid2X2, ScanLine } from 'lucide-react';
import {
    ADULT_LOWER,
    ADULT_UPPER,
    DECIDUOUS_LOWER,
    DECIDUOUS_UPPER,
} from '../dentalAnatomy';
import type {
    ChartState,
    CreatedLabOrderSummary,
    ToothFinding,
    ToothFindingType,
    ToothRecord,
    ToothStatus,
} from '../types';
import { getErrorMessage } from '../utils';
import { FdiToothArch } from './FdiToothArch';
import { LabOrderCreatedBanner, QuickLabOrderModal } from './QuickLabOrderModal';
import { ToothProcedureDrawer } from './ToothProcedureDrawer';
import { TreatmentPlanSidebar } from './TreatmentPlanSidebar';
import { VoiceDentalDictation } from './VoiceDentalDictation';

const DentalChart3D = React.lazy(() => import('./DentalChart3D'));
const DentalScanViewer3D = React.lazy(() => import('./DentalScanViewer3D'));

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
    const [viewMode, setViewMode] = useState<'3d' | '2d' | 'scan'>('3d');
    const [webglUnavailable, setWebglUnavailable] = useState(false);
    const snapshotGetterRef = useRef<(() => string | null) | null>(null);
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
    const [phase, setPhase] = useState<1 | 2 | 3>(1);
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

    const findingsByTooth = useMemo(() => {
        const map = new Map<number, ToothFinding[]>();
        for (const f of state.findings ?? []) {
            const list = map.get(f.tooth_number) ?? [];
            list.push(f);
            map.set(f.tooth_number, list);
        }
        return map;
    }, [state.findings]);

    const scans3d = useMemo(() => state.scans_3d ?? [], [state.scans_3d]);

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
        setPhase(1);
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
                    treatment_plan_id: state.plan.id,
                    phase,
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

    const handleAddFinding = async (payload: { finding_type: ToothFindingType; surface: string; notes: string }) => {
        if (!selectedTooth || !state.endpoints.storeFinding) return;
        setSaving(true);
        setError(null);
        try {
            const res = await fetch(state.endpoints.storeFinding, {
                method: 'POST',
                headers: jsonHeaders(),
                body: JSON.stringify({
                    tooth_number: selectedTooth,
                    finding_type: payload.finding_type,
                    surface: payload.surface || null,
                    notes: payload.notes || null,
                }),
            });
            const json = (await res.json()) as ChartApiResponse;
            if (!res.ok || !json.success || !json.state) {
                throw new Error(json.message || (isAr ? 'تعذر حفظ نتيجة الفحص.' : 'Failed to save exam finding.'));
            }
            setState(json.state);
            showToastMessage(isAr ? 'تم تسجيل نتيجة الفحص.' : 'Exam finding recorded.');
        } catch (err: unknown) {
            setError(getErrorMessage(err, 'Error saving exam finding.'));
        } finally {
            setSaving(false);
        }
    };

    const handleDeleteFinding = async (findingId: number) => {
        if (!state.endpoints.deleteFindingBase) return;
        try {
            const res = await fetch(`${state.endpoints.deleteFindingBase}/${findingId}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
            });
            const json = (await res.json()) as ChartApiResponse;
            if (res.ok && json.success && json.state) {
                setState(json.state);
                showToastMessage(isAr ? 'تم حذف نتيجة الفحص.' : 'Exam finding removed.');
            }
        } catch {
            showToastMessage(isAr ? 'تعذر حذف نتيجة الفحص.' : 'Could not remove exam finding.');
        }
    };

    const handleSwitchPlan = async (planId: number) => {
        try {
            const res = await fetch(`${state.endpoints.state}?plan_id=${planId}`, {
                headers: { Accept: 'application/json' },
            });
            const json = (await res.json()) as ChartState;
            if (res.ok && json.plan) {
                setState(json);
                setDiscountInput(String(json.plan.discount_amount ?? 0));
            }
        } catch {
            showToastMessage(isAr ? 'تعذر تبديل الخطة.' : 'Could not switch plan.');
        }
    };

    const handleCreatePlanOption = async (payload: { title: string; option_label: string; clone: boolean }) => {
        if (!state.endpoints.createPlanOption) return;
        setSaving(true);
        try {
            const res = await fetch(state.endpoints.createPlanOption, {
                method: 'POST',
                headers: jsonHeaders(),
                body: JSON.stringify({
                    title: payload.title,
                    option_label: payload.option_label,
                    clone_from_plan_id: payload.clone ? state.plan.id : null,
                }),
            });
            const json = (await res.json()) as ChartApiResponse;
            if (res.ok && json.success && json.state) {
                setState(json.state);
                setDiscountInput(String(json.state.plan.discount_amount ?? 0));
                showToastMessage(isAr ? 'تم إنشاء خيار جديد للخطة.' : 'New plan option created.');
            }
        } finally {
            setSaving(false);
        }
    };

    const handleAcceptPlan = async (planId: number) => {
        if (!state.endpoints.acceptPlanBase) return;
        setSaving(true);
        try {
            const res = await fetch(`${state.endpoints.acceptPlanBase}/${planId}/accept`, {
                method: 'POST',
                headers: jsonHeaders(),
            });
            const json = (await res.json()) as ChartApiResponse;
            if (res.ok && json.success && json.state) {
                setState(json.state);
                setDiscountInput(String(json.state.plan.discount_amount ?? 0));
                showToastMessage(isAr ? 'تم اعتماد الخطة وتحديث الفوترة.' : 'Plan accepted & ledger updated.');
            }
        } finally {
            setSaving(false);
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
            const allowed = type === 'deciduous'
                ? [...DECIDUOUS_UPPER, ...DECIDUOUS_LOWER]
                : [...ADULT_UPPER, ...ADULT_LOWER];
            if (selectedTooth !== null && !allowed.includes(selectedTooth)) {
                setSelectedTooth(null);
                setShade('');
            }
        }
    };

    const handleBeforePrintPlan = () => {
        const dataUrl = snapshotGetterRef.current?.();
        if (!dataUrl) return;
        try {
            window.localStorage.setItem(
                `dental_chart_snapshot_${state.patient.id}`,
                JSON.stringify({ dataUrl, capturedAt: Date.now() }),
            );
        } catch {
            // Storage quota exceeded — printable plan still opens cleanly without image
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
    const selectedToothFindings = selectedTooth ? findingsByTooth.get(selectedTooth) ?? [] : [];
    const isDeciduous = state.chart.dentition_type === 'deciduous';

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

            {(state.patient.medical_red_flags?.length ?? 0) > 0 && (
                <div className="rounded-xl bg-amber-50 border border-amber-200 px-4 py-2.5 text-sm text-amber-900 flex flex-wrap items-center gap-2">
                    <AlertTriangle className="w-4 h-4 text-amber-600 shrink-0" />
                    <span className="font-bold">{isAr ? 'تنبيهات طبية هامة:' : 'Medical Red Flags:'}</span>
                    {(state.patient.medical_red_flags ?? []).map((flag) => (
                        <span key={flag} className="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 text-xs font-semibold">
                            {flag.replace(/_/g, ' ')}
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
                    {/* Chart Mode Header: 3D/2D Switcher + Adult/Primary Dentition */}
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-base font-bold text-slate-900 flex flex-wrap items-center gap-2">
                                <span>{isAr ? 'مخطط الأسنان التفاعلي' : 'Interactive Dental Chart'}</span>
                                {typeof state.patient.age === 'number' && (
                                    <span className="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px] font-semibold">
                                        {state.patient.age} {isAr ? 'سنة' : 'yrs'}
                                    </span>
                                )}
                            </h2>
                            <p className="text-xs text-slate-500">
                                {isAr
                                    ? 'اضغط على أي سن لتسجيل الفحص المبدئي أو الإجراء العلاجي أو لون التاج.'
                                    : 'Tap any tooth to record exam findings, treatments, or preview crown shades.'}
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            {/* 3D / 2D / Scans Toggle */}
                            <div className="inline-flex rounded-xl bg-slate-100 p-1">
                                <button
                                    type="button"
                                    onClick={() => setViewMode('3d')}
                                    disabled={webglUnavailable}
                                    className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold transition disabled:opacity-40 ${
                                        viewMode === '3d' && !webglUnavailable
                                            ? 'bg-slate-900 text-white shadow-sm'
                                            : 'text-slate-600 hover:text-slate-900'
                                    }`}
                                >
                                    <Box className="w-3.5 h-3.5" />
                                    3D
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setViewMode('2d')}
                                    className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold transition ${
                                        viewMode === '2d' || (webglUnavailable && viewMode === '3d')
                                            ? 'bg-white text-slate-900 shadow-sm'
                                            : 'text-slate-600 hover:text-slate-900'
                                    }`}
                                >
                                    <Grid2X2 className="w-3.5 h-3.5" />
                                    2D
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setViewMode('scan')}
                                    disabled={webglUnavailable}
                                    className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold transition disabled:opacity-40 ${
                                        viewMode === 'scan'
                                            ? 'bg-primary-600 text-white shadow-sm'
                                            : 'text-slate-600 hover:text-slate-900'
                                    }`}
                                >
                                    <ScanLine className="w-3.5 h-3.5" />
                                    <span>{isAr ? 'STL/OBJ' : 'Scans'}</span>
                                    {(state.scans_3d?.length ?? 0) > 0 && (
                                        <span className="px-1 rounded-full bg-white/25 text-[10px]">
                                            {state.scans_3d?.length}
                                        </span>
                                    )}
                                </button>
                            </div>

                            {/* Adult / Primary Dentition Toggle */}
                            <div className="inline-flex rounded-xl bg-slate-100 p-1">
                                <button
                                    type="button"
                                    onClick={() => { void handleToggleDentition('adult'); }}
                                    className={`px-3 py-1 rounded-lg text-xs font-semibold transition ${
                                        !isDeciduous ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600'
                                    }`}
                                >
                                    {isAr ? 'البالغين (32)' : 'Adult (32)'}
                                </button>
                                <button
                                    type="button"
                                    onClick={() => { void handleToggleDentition('deciduous'); }}
                                    className={`px-3 py-1 rounded-lg text-xs font-semibold transition ${
                                        isDeciduous ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600'
                                    }`}
                                >
                                    {isAr ? 'اللبنية (20)' : 'Primary (20)'}
                                </button>
                            </div>
                        </div>
                    </div>

                    {viewMode === 'scan' && !webglUnavailable ? (
                        <Suspense
                            fallback={
                                <div className="h-[360px] rounded-2xl bg-slate-900 border border-slate-800 flex items-center justify-center text-sm font-medium text-slate-300">
                                    {isAr ? 'جاري تحميل عارض المسح ثلاثي الأبعاد...' : 'Loading 3D scan viewer...'}
                                </div>
                            }
                        >
                            <DentalScanViewer3D
                                scans={scans3d}
                                isAr={isAr}
                                uploadUrl={state.endpoints.patientProfileUrl}
                                compact
                            />
                        </Suspense>
                    ) : viewMode === '3d' && !webglUnavailable ? (
                        <Suspense
                            fallback={
                                <div className="h-[390px] sm:h-[460px] rounded-2xl bg-slate-900 border border-slate-800 flex items-center justify-center text-sm font-medium text-slate-300">
                                    {isAr ? 'جاري تحميل المخطط ثلاثي الأبعاد...' : 'Loading 3D dental chart...'}
                                </div>
                            }
                        >
                            <DentalChart3D
                                dentitionType={state.chart.dentition_type}
                                isAr={isAr}
                                currency={state.currency}
                                selectedTooth={selectedTooth}
                                recordsByTooth={recordsByTooth}
                                findingsByTooth={findingsByTooth}
                                previewShade={selectedTooth !== null && shade ? shade : null}
                                onSelectTooth={openTooth}
                                onCaptureReady={(fn) => { snapshotGetterRef.current = fn; }}
                                onWebGLUnavailable={() => {
                                    setWebglUnavailable(true);
                                    setViewMode('2d');
                                }}
                            />
                        </Suspense>
                    ) : (
                        <FdiToothArch
                            dentitionType={state.chart.dentition_type}
                            isAr={isAr}
                            selectedTooth={selectedTooth}
                            recordsByTooth={recordsByTooth}
                            findingsByTooth={findingsByTooth}
                            onSelectTooth={openTooth}
                            hideHeader
                        />
                    )}

                    {selectedTooth !== null && (
                        <ToothProcedureDrawer
                            selectedTooth={selectedTooth}
                            isAr={isAr}
                            currency={state.currency}
                            procedures={state.procedures}
                            shades={state.shades}
                            surfaces={state.surfaces}
                            records={selectedToothRecords}
                            findings={selectedToothFindings}
                            procedureId={procedureId}
                            price={price}
                            shade={shade}
                            surface={surface}
                            status={status}
                            phase={phase}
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
                            onPhaseChange={setPhase}
                            onNotesChange={setNotes}
                            onSubmit={(e) => { void handleAddRecord(e); }}
                            onRecordStatusChange={(rec, st) => { void handleStatusChange(rec, st); }}
                            onDeleteRecord={(id) => { void handleDeleteRecord(id); }}
                            onAddFinding={handleAddFinding}
                            onDeleteFinding={(id) => { void handleDeleteFinding(id); }}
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
                        onBeforePrintPlan={handleBeforePrintPlan}
                        onSwitchPlan={(id) => { void handleSwitchPlan(id); }}
                        onCreatePlanOption={handleCreatePlanOption}
                        onAcceptPlan={(id) => { void handleAcceptPlan(id); }}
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
