import React from 'react';
import { Copy, ExternalLink, FlaskConical, X } from 'lucide-react';
import type { CreatedLabOrderSummary } from '../types';

interface ModalProps {
    open: boolean;
    isAr: boolean;
    selectedTooth: number | null;
    material: string;
    labName: string;
    labWhatsapp: string;
    saving: boolean;
    error: string | null;
    onMaterialChange: (val: string) => void;
    onLabNameChange: (val: string) => void;
    onLabWhatsappChange: (val: string) => void;
    onClose: () => void;
    onSubmit: (e: React.FormEvent) => void;
}

export const QuickLabOrderModal: React.FC<ModalProps> = ({
    open,
    isAr,
    selectedTooth,
    material,
    labName,
    labWhatsapp,
    saving,
    error,
    onMaterialChange,
    onLabNameChange,
    onLabWhatsappChange,
    onClose,
    onSubmit,
}) => {
    if (!open) {
        return null;
    }

    return (
        <div className="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
            <form onSubmit={onSubmit} className="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                <div className="flex items-center justify-between">
                    <h3 className="text-base font-bold text-slate-900">
                        {isAr ? 'إرسال طلب معمل جديد' : 'Create Dental Lab Order'} {selectedTooth ? `(#${selectedTooth})` : ''}
                    </h3>
                    <button type="button" onClick={onClose} className="text-slate-400 hover:text-slate-700">
                        <X className="w-5 h-5" />
                    </button>
                </div>
                {error && (
                    <div className="rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700">{error}</div>
                )}
                <div className="space-y-3">
                    <div>
                        <label className="block text-xs font-semibold text-slate-700 mb-1">{isAr ? 'المادة' : 'Material'}</label>
                        <input
                            type="text"
                            value={material}
                            onChange={(e) => onMaterialChange(e.target.value)}
                            className="w-full rounded-xl border-slate-200 text-sm"
                            required
                        />
                    </div>
                    <div>
                        <label className="block text-xs font-semibold text-slate-700 mb-1">{isAr ? 'اسم المعمل' : 'Lab Name'}</label>
                        <input
                            type="text"
                            value={labName}
                            onChange={(e) => onLabNameChange(e.target.value)}
                            className="w-full rounded-xl border-slate-200 text-sm"
                            required
                        />
                    </div>
                    <div>
                        <label className="block text-xs font-semibold text-slate-700 mb-1">{isAr ? 'واتساب المعمل' : 'Lab WhatsApp'}</label>
                        <input
                            type="text"
                            value={labWhatsapp}
                            onChange={(e) => onLabWhatsappChange(e.target.value)}
                            placeholder="+9665XXXXXXXX"
                            className="w-full rounded-xl border-slate-200 text-sm"
                        />
                    </div>
                </div>
                <div className="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        onClick={onClose}
                        className="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium text-slate-700"
                    >
                        {isAr ? 'إلغاء' : 'Cancel'}
                    </button>
                    <button
                        type="submit"
                        disabled={saving}
                        className="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold"
                    >
                        {isAr ? 'إنشاء الطلب' : 'Create Order'}
                    </button>
                </div>
            </form>
        </div>
    );
};

interface BannerProps {
    order: CreatedLabOrderSummary;
    isAr: boolean;
    onCopy: () => void;
    onDismiss: () => void;
}

export const LabOrderCreatedBanner: React.FC<BannerProps> = ({ order, isAr, onCopy, onDismiss }) => (
    <div className="rounded-2xl bg-indigo-50 border border-indigo-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div className="flex items-start gap-2.5 min-w-0">
            <FlaskConical className="w-5 h-5 text-indigo-600 shrink-0 mt-0.5" />
            <div className="min-w-0">
                <p className="text-sm font-bold text-indigo-950">
                    {isAr ? 'تم إنشاء رابط متابعة طلب المعمل' : 'Lab Order Tracking Link Ready'}
                </p>
                <a
                    href={order.tracking_url}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="text-xs font-mono text-indigo-700 hover:underline inline-flex items-center gap-1 break-all"
                >
                    <span>{order.tracking_url}</span>
                    <ExternalLink className="w-3 h-3 shrink-0" />
                </a>
            </div>
        </div>
        <div className="flex flex-wrap items-center gap-2 shrink-0">
            <button
                type="button"
                onClick={onCopy}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-indigo-200 text-indigo-800 text-xs font-semibold hover:bg-indigo-100"
            >
                <Copy className="w-3.5 h-3.5" />
                {isAr ? 'نسخ الرابط' : 'Copy Link'}
            </button>
            <a
                href={order.whatsapp_url}
                target="_blank"
                rel="noopener noreferrer"
                className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-green-600 hover:bg-green-700 text-white text-xs font-semibold"
            >
                {isAr ? 'إرسال للمعمل عبر واتساب' : 'Send to Lab via WhatsApp'}
            </a>
            <button
                type="button"
                onClick={onDismiss}
                className="p-1.5 rounded-lg text-indigo-400 hover:text-indigo-800"
                aria-label={isAr ? 'إغلاق' : 'Dismiss'}
            >
                <X className="w-4 h-4" />
            </button>
        </div>
    </div>
);
