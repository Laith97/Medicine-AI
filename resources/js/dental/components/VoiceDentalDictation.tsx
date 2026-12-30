import React, { useRef, useState } from 'react';
import { Mic, Square, Sparkles, Check, AlertTriangle, FlaskConical, Loader2 } from 'lucide-react';
import type {
    ChartState,
    CreatedLabOrderSummary,
    DentalProcedure,
    LabOrderDraft,
    ToothStatus,
    VoiceApplyPayload,
    VoiceParseResult,
    VoiceToothAction,
} from '../types';
import { getErrorMessage } from '../utils';

interface Props {
    state: ChartState;
    csrfToken: string;
    onApplied: (newState: ChartState, message: string, createdLabOrder?: CreatedLabOrderSummary | null) => void;
}

export const VoiceDentalDictation: React.FC<Props> = ({ state, csrfToken, onApplied }) => {
    const isAr = state.locale === 'ar';
    const [open, setOpen] = useState(false);
    const [language, setLanguage] = useState<'auto' | 'ar' | 'en'>(isAr ? 'ar' : 'auto');
    const [recording, setRecording] = useState(false);
    const [analyzing, setAnalyzing] = useState(false);
    const [applying, setApplying] = useState(false);
    const [textDraft, setTextDraft] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [result, setResult] = useState<VoiceParseResult | null>(null);
    const [selectedActions, setSelectedActions] = useState<VoiceToothAction[]>([]);
    const [selectedAllergies, setSelectedAllergies] = useState<string[]>([]);
    const [includeLabDraft, setIncludeLabDraft] = useState(false);
    const [labDraft, setLabDraft] = useState<LabOrderDraft | null>(null);

    const mediaRecorderRef = useRef<MediaRecorder | null>(null);
    const chunksRef = useRef<Blob[]>([]);

    const t = {
        btn: isAr ? 'الإملاء الصوتي للأسنان (AI)' : 'Hands-Free Dental Dictation',
        stop: isAr ? 'إيقاف وتحليل' : 'Stop & Analyze',
        hint: isAr
            ? 'مثال: "السن 21 تاج زيركونيا لون A2، علاج عصب على 36، المريض لديه حساسية بنسلين"'
            : 'e.g. "Tooth 21 zirconia crown shade A2, root canal on 36, patient is allergic to penicillin"',
        placeholder: isAr ? 'أو اكتب الملاحظة السريرية هنا للتحليل الفوري...' : 'Or type/paste dictation here to parse with AI...',
        analyze: isAr ? 'تحليل الإملاء' : 'Analyze Dictation',
        reviewTitle: isAr ? 'مراجعة وتطبيق نتائج الذكاء الاصطناعي' : 'Review & Apply AI Findings',
        applyBtn: isAr ? 'تطبيق المحدد على المخطط' : 'Apply Selected',
        allergies: isAr ? 'الحساسية المكتشفة' : 'Detected Allergies',
        labDraft: isAr ? 'مسودة طلب معمل' : 'Lab Order Draft',
        cancel: isAr ? 'إغلاق' : 'Close',
        recording: isAr ? 'جاري التسجيل... تحدث الآن' : 'Listening... speak now',
        labName: isAr ? 'اسم المعمل' : 'Lab Name',
        labWa: isAr ? 'واتساب المعمل' : 'Lab WhatsApp',
    };

    const parsePayload = async (formData: FormData) => {
        setAnalyzing(true);
        setError(null);
        try {
            const res = await fetch(state.endpoints.voiceParse, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
                body: formData,
            });
            const json = (await res.json()) as { success?: boolean; message?: string; data?: VoiceParseResult };
            if (!res.ok || !json.success || !json.data) {
                throw new Error(json.message || 'Failed to parse dictation');
            }
            const parsed = json.data;
            setResult(parsed);
            setSelectedActions((parsed.teeth_actions || []).map((a) => ({ ...a, selected: true })));
            setSelectedAllergies(parsed.allergies || []);
            if (parsed.lab_order_draft) {
                setLabDraft({
                    ...parsed.lab_order_draft,
                    lab_name: parsed.lab_order_draft.lab_name || '',
                    lab_whatsapp: parsed.lab_order_draft.lab_whatsapp || '',
                });
                setIncludeLabDraft(true);
            } else {
                setLabDraft(null);
                setIncludeLabDraft(false);
            }
        } catch (err: unknown) {
            setError(getErrorMessage(err, 'Voice analysis failed.'));
        } finally {
            setAnalyzing(false);
        }
    };

    const startRecording = async () => {
        setError(null);
        setOpen(true);
        if (!navigator.mediaDevices?.getUserMedia) {
            setError(isAr ? 'الميكروفون غير متاح في هذا المتصفح. استخدم الإدخال النصي.' : 'Microphone unavailable in this browser. Use the text box below.');
            return;
        }
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            const recorder = new MediaRecorder(stream);
            chunksRef.current = [];
            recorder.ondataavailable = (ev) => {
                if (ev.data.size > 0) chunksRef.current.push(ev.data);
            };
            recorder.onstop = async () => {
                stream.getTracks().forEach((tr) => tr.stop());
                const blob = new Blob(chunksRef.current, { type: recorder.mimeType || 'audio/webm' });
                const fd = new FormData();
                fd.append('audio', blob, 'dictation.webm');
                fd.append('language', language);
                if (textDraft.trim()) fd.append('transcript', textDraft.trim());
                await parsePayload(fd);
            };
            recorder.start();
            mediaRecorderRef.current = recorder;
            setRecording(true);
        } catch {
            setError(isAr ? 'تعذر الوصول للميكروفون.' : 'Could not access microphone permission.');
        }
    };

    const stopRecording = () => {
        if (mediaRecorderRef.current && recording) {
            mediaRecorderRef.current.stop();
            setRecording(false);
        }
    };

    const handleTextAnalyze = async () => {
        if (!textDraft.trim()) return;
        const fd = new FormData();
        fd.append('transcript', textDraft.trim());
        fd.append('language', language);
        await parsePayload(fd);
    };

    const handleApply = async () => {
        setApplying(true);
        setError(null);
        try {
            const chosenActions = selectedActions.filter((a) => a.selected !== false);
            const payload: VoiceApplyPayload = {
                teeth_actions: chosenActions.map(({ selected: _selected, ...rest }) => {
                    void _selected;
                    return rest;
                }),
                allergies: selectedAllergies,
            };
            if (includeLabDraft && labDraft && labDraft.material.trim()) {
                payload.lab_order_draft = {
                    ...labDraft,
                    lab_name: labDraft.lab_name?.trim() || 'Partner Dental Lab',
                };
            }
            const res = await fetch(state.endpoints.voiceApply, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
                body: JSON.stringify(payload),
            });
            const json = (await res.json()) as {
                success?: boolean;
                message?: string;
                state?: ChartState;
                applied?: { created_records_count?: number; lab_order?: CreatedLabOrderSummary | null };
            };
            if (!res.ok || !json.success || !json.state) {
                throw new Error(json.message || 'Failed to apply AI findings.');
            }
            const count = json.applied?.created_records_count ?? 0;
            onApplied(
                json.state,
                isAr ? `تم تطبيق ${count} إجراء على المخطط بنجاح.` : `Applied ${count} procedure(s) to the chart.`,
                json.applied?.lab_order ?? null
            );
            setResult(null);
            setTextDraft('');
            setOpen(false);
        } catch (err: unknown) {
            setError(getErrorMessage(err, 'Failed to apply changes.'));
        } finally {
            setApplying(false);
        }
    };

    const toggleAction = (idx: number) => {
        setSelectedActions((prev) =>
            prev.map((a, i) => (i === idx ? { ...a, selected: a.selected === false } : a))
        );
    };

    const updateActionField = <K extends keyof VoiceToothAction>(
        idx: number,
        field: K,
        value: VoiceToothAction[K]
    ) => {
        setSelectedActions((prev) => prev.map((a, i) => (i === idx ? { ...a, [field]: value } : a)));
    };

    const handleProcedureChange = (idx: number, procId: number) => {
        const proc: DentalProcedure | undefined = state.procedures.find((p) => p.id === procId);
        if (!proc) return;
        setSelectedActions((prev) =>
            prev.map((a, i) =>
                i === idx
                    ? { ...a, procedure_id: proc.id, procedure_name: proc.name, price: proc.default_price }
                    : a
            )
        );
    };

    return (
        <div className="space-y-3">
            <div className="flex flex-wrap items-center gap-2">
                {!recording ? (
                    <button
                        type="button"
                        onClick={() => setOpen((v) => !v)}
                        className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-indigo-600 to-primary-600 hover:from-indigo-700 hover:to-primary-700 text-white text-sm font-semibold shadow-sm transition"
                    >
                        <Sparkles className="w-4 h-4" />
                        <span>{t.btn}</span>
                    </button>
                ) : (
                    <button
                        type="button"
                        onClick={stopRecording}
                        className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold shadow-sm animate-pulse"
                    >
                        <Square className="w-4 h-4 fill-current" />
                        <span>{t.stop}</span>
                    </button>
                )}
                {recording && <span className="text-xs font-medium text-rose-600">{t.recording}</span>}
            </div>

            {open && (
                <div className="bg-white rounded-2xl border border-indigo-200 shadow-sm p-4 space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <p className="text-xs text-slate-600">{t.hint}</p>
                        <div className="flex items-center gap-2">
                            <select
                                value={language}
                                onChange={(e) => setLanguage(e.target.value as 'auto' | 'ar' | 'en')}
                                className="rounded-lg border-slate-200 text-xs py-1 px-2"
                            >
                                <option value="auto">Auto (AR/EN)</option>
                                <option value="ar">العربية</option>
                                <option value="en">English</option>
                            </select>
                            {!recording ? (
                                <button
                                    type="button"
                                    onClick={startRecording}
                                    className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold"
                                >
                                    <Mic className="w-3.5 h-3.5" />
                                    <span>{isAr ? 'تسجيل صوتي' : 'Record'}</span>
                                </button>
                            ) : (
                                <button
                                    type="button"
                                    onClick={stopRecording}
                                    className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-rose-600 text-white text-xs font-semibold"
                                >
                                    <Square className="w-3.5 h-3.5 fill-current" />
                                    <span>{t.stop}</span>
                                </button>
                            )}
                        </div>
                    </div>

                    <div className="flex flex-col sm:flex-row gap-2">
                        <textarea
                            rows={2}
                            value={textDraft}
                            onChange={(e) => setTextDraft(e.target.value)}
                            placeholder={t.placeholder}
                            className="flex-1 rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500"
                        />
                        <button
                            type="button"
                            disabled={analyzing || !textDraft.trim()}
                            onClick={handleTextAnalyze}
                            className="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-white text-xs font-semibold shrink-0"
                        >
                            {analyzing ? <Loader2 className="w-4 h-4 animate-spin" /> : <Sparkles className="w-4 h-4" />}
                            <span>{t.analyze}</span>
                        </button>
                    </div>

                    {error && (
                        <div className="rounded-xl bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700">
                            {error}
                        </div>
                    )}

                    {result && (
                        <div className="rounded-xl bg-indigo-50/70 border border-indigo-200 p-4 space-y-4">
                            <div className="flex items-center justify-between gap-2">
                                <h4 className="text-sm font-bold text-indigo-950 flex items-center gap-2">
                                    <Sparkles className="w-4 h-4 text-indigo-600" />
                                    {t.reviewTitle}
                                </h4>
                                {result.transcript && (
                                    <span className="text-[11px] text-indigo-700 bg-white px-2 py-0.5 rounded-full border border-indigo-100 truncate max-w-[260px]">
                                        “{result.transcript}”
                                    </span>
                                )}
                            </div>

                            {selectedActions.length > 0 && (
                                <div className="space-y-2">
                                    {selectedActions.map((action, idx) => (
                                        <div
                                            key={`${action.tooth_number}-${idx}`}
                                            className={`grid grid-cols-1 sm:grid-cols-12 gap-2 items-center bg-white rounded-xl p-2.5 border ${
                                                action.selected === false ? 'border-slate-200 opacity-50' : 'border-indigo-200'
                                            }`}
                                        >
                                            <label className="sm:col-span-2 flex items-center gap-2 text-xs font-bold text-slate-900 cursor-pointer">
                                                <input
                                                    type="checkbox"
                                                    checked={action.selected !== false}
                                                    onChange={() => toggleAction(idx)}
                                                    className="rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                                                />
                                                <span>#{action.tooth_number}</span>
                                            </label>
                                            <div className="sm:col-span-4">
                                                <select
                                                    value={action.procedure_id ?? ''}
                                                    onChange={(e) => handleProcedureChange(idx, Number(e.target.value))}
                                                    className="w-full rounded-lg border-slate-200 text-xs py-1.5"
                                                >
                                                    <option value="">{action.procedure_name}</option>
                                                    {state.procedures.map((p) => (
                                                        <option key={p.id} value={p.id}>
                                                            {p.name} ({p.default_price})
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                            <div className="sm:col-span-2">
                                                <select
                                                    value={action.shade ?? ''}
                                                    onChange={(e) => updateActionField(idx, 'shade', e.target.value || null)}
                                                    className="w-full rounded-lg border-slate-200 text-xs py-1.5"
                                                >
                                                    <option value="">{isAr ? 'اللون' : 'Shade'}</option>
                                                    {state.shades.map((sh) => (
                                                        <option key={sh} value={sh}>{sh}</option>
                                                    ))}
                                                </select>
                                            </div>
                                            <div className="sm:col-span-2">
                                                <select
                                                    value={action.status}
                                                    onChange={(e) => updateActionField(idx, 'status', e.target.value as ToothStatus)}
                                                    className="w-full rounded-lg border-slate-200 text-xs py-1.5"
                                                >
                                                    <option value="planned">{isAr ? 'مخطط' : 'Planned'}</option>
                                                    <option value="in_progress">{isAr ? 'قيد التنفيذ' : 'In Progress'}</option>
                                                    <option value="completed">{isAr ? 'مكتمل' : 'Completed'}</option>
                                                </select>
                                            </div>
                                            <div className="sm:col-span-2">
                                                <input
                                                    type="number"
                                                    step="0.01"
                                                    min="0"
                                                    value={action.price}
                                                    onChange={(e) => updateActionField(idx, 'price', Number(e.target.value))}
                                                    className="w-full rounded-lg border-slate-200 text-xs py-1.5"
                                                />
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}

                            {selectedAllergies.length > 0 && (
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="text-xs font-semibold text-rose-700 inline-flex items-center gap-1">
                                        <AlertTriangle className="w-3.5 h-3.5" /> {t.allergies}:
                                    </span>
                                    {selectedAllergies.map((allergy, idx) => (
                                        <span
                                            key={`${allergy}-${idx}`}
                                            className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 text-xs font-semibold"
                                        >
                                            {allergy}
                                            <button
                                                type="button"
                                                onClick={() => setSelectedAllergies((prev) => prev.filter((_, i) => i !== idx))}
                                                className="text-rose-500 hover:text-rose-900"
                                            >
                                                ×
                                            </button>
                                        </span>
                                    ))}
                                </div>
                            )}

                            {labDraft && (
                                <div className="bg-white rounded-xl border border-indigo-200 p-3 space-y-2">
                                    <label className="flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            checked={includeLabDraft}
                                            onChange={(e) => setIncludeLabDraft(e.target.checked)}
                                            className="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                        />
                                        <FlaskConical className="w-4 h-4 text-indigo-600" />
                                        <span>
                                            {t.labDraft}: {labDraft.material}
                                            {labDraft.tooth_number ? ` (#${labDraft.tooth_number})` : ''}
                                            {labDraft.shade ? ` • ${labDraft.shade}` : ''}
                                        </span>
                                    </label>
                                    {includeLabDraft && (
                                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                                            <input
                                                type="text"
                                                value={labDraft.lab_name ?? ''}
                                                onChange={(e) => setLabDraft({ ...labDraft, lab_name: e.target.value })}
                                                placeholder={t.labName}
                                                className="rounded-lg border-slate-200 text-xs py-1.5"
                                            />
                                            <input
                                                type="text"
                                                value={labDraft.lab_whatsapp ?? ''}
                                                onChange={(e) => setLabDraft({ ...labDraft, lab_whatsapp: e.target.value })}
                                                placeholder={t.labWa}
                                                className="rounded-lg border-slate-200 text-xs py-1.5"
                                            />
                                        </div>
                                    )}
                                </div>
                            )}

                            <div className="flex items-center justify-end gap-2">
                                <button
                                    type="button"
                                    onClick={() => setResult(null)}
                                    className="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700"
                                >
                                    {t.cancel}
                                </button>
                                <button
                                    type="button"
                                    disabled={applying}
                                    onClick={handleApply}
                                    className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-xs font-bold shadow-sm"
                                >
                                    {applying ? <Loader2 className="w-4 h-4 animate-spin" /> : <Check className="w-4 h-4" />}
                                    <span>{t.applyBtn}</span>
                                </button>
                            </div>
                        </div>
                    )}
                </div>
            )}
        </div>
    );
};
