@extends('layouts.dental')

@section('title', $consent->title)
@section('header', $consent->title)

@section('content')
@php
    $badge = match($consent->status) {
        'signed' => 'bg-emerald-100 text-emerald-800',
        'revoked' => 'bg-rose-100 text-rose-800',
        default => 'bg-amber-100 text-amber-800',
    };
@endphp

<div class="space-y-6 max-w-4xl mx-auto">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('dental.consents.index', $consent->patient_id) }}"
           class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
            ← {{ __('dental.consents.title') }}
        </a>
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $badge }}">
                {{ __('dental.consents.status_' . $consent->status) }}
            </span>
            <a href="{{ route('dental.consents.pdf', $consent) }}" target="_blank" rel="noopener"
               class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                {{ __('dental.consents.download_pdf') }}
            </a>
            @if($consent->status !== 'revoked')
                <form method="POST" action="{{ route('dental.consents.revoke', $consent) }}" onsubmit="return confirm('{{ __('dental.consents.revoke_confirm') }}')">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold">
                        {{ __('dental.consents.revoke') }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Consent Document --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
        <div class="border-b border-slate-200 pb-4 flex flex-wrap justify-between gap-3">
            <div>
                <p class="text-xs font-semibold text-primary-700">{{ $clinic->name }}</p>
                <h2 class="text-xl font-bold text-slate-900 mt-1">{{ $consent->title }}</h2>
            </div>
            <div class="text-xs text-slate-500 text-end">
                <p><strong class="text-slate-800">{{ __('dental.receipt.patient') }}:</strong> {{ $consent->patient?->name }}</p>
                @if($consent->doctor?->user?->name)
                    <p><strong class="text-slate-800">{{ __('dental.common.dr_prefix') }} {{ $consent->doctor->user->name }}</strong></p>
                @endif
                <p>{{ $consent->created_at?->format('Y-m-d H:i') }}</p>
            </div>
        </div>

        <div class="prose prose-sm max-w-none text-slate-800 leading-relaxed whitespace-pre-line">
            {{ $consent->body }}
        </div>

        @if($consent->status === 'signed')
            <div class="pt-5 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                <div class="space-y-1 text-xs text-slate-600">
                    <p><strong class="text-slate-900">{{ __('dental.consents.signer_name') }}:</strong> {{ $consent->signer_name }}</p>
                    <p><strong class="text-slate-900">{{ __('dental.consents.signer_relationship') }}:</strong> {{ __('dental.consents.rel_' . ($consent->signer_relationship ?: 'self')) }}</p>
                    <p><strong class="text-slate-900">{{ __('dental.consents.signed_at') }}:</strong> {{ $consent->signed_at?->format('Y-m-d H:i:s') }}</p>
                    @if($consent->signed_ip)
                        <p class="text-[11px] text-slate-400">IP: {{ $consent->signed_ip }}</p>
                    @endif
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 flex items-center justify-center">
                    @if($consent->signature_data)
                        <img src="{{ $consent->signature_data }}" alt="{{ $consent->signer_name }}" class="max-h-32 w-auto object-contain">
                    @endif
                </div>
            </div>
        @endif
    </div>

    {{-- Digital Signature Pad (only when pending) --}}
    @if($consent->status === 'pending')
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            <h3 class="text-sm font-bold text-slate-900">{{ __('dental.consents.signature_pad') }}</h3>

            <form method="POST" action="{{ route('dental.consents.sign', $consent) }}" id="consent-sign-form" class="space-y-4">
                @csrf
                <input type="hidden" name="signature_data" id="signature-data-input">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.consents.signer_name') }}</label>
                        <input type="text" name="signer_name" value="{{ old('signer_name', $consent->patient?->name) }}" required class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.consents.signer_relationship') }}</label>
                        <select name="signer_relationship" required class="w-full rounded-xl border-slate-200 text-sm">
                            <option value="self">{{ __('dental.consents.rel_self') }}</option>
                            <option value="parent_guardian">{{ __('dental.consents.rel_parent_guardian') }}</option>
                            <option value="representative">{{ __('dental.consents.rel_representative') }}</option>
                        </select>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-xs font-semibold text-slate-600">{{ __('dental.consents.draw_hint') }}</span>
                        <button type="button" id="clear-signature-btn" class="text-xs font-semibold text-rose-600 hover:underline">
                            {{ __('dental.consents.clear_signature') }}
                        </button>
                    </div>
                    <div class="rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 overflow-hidden touch-none">
                        <canvas id="consent-signature-canvas" class="w-full h-48 block cursor-crosshair"></canvas>
                    </div>
                    <p id="signature-error-msg" class="hidden mt-1.5 text-xs font-semibold text-rose-600">
                        {{ __('dental.consents.signature_required') }}
                    </p>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm">
                        {{ __('dental.consents.sign_now') }}
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const canvas = document.getElementById('consent-signature-canvas');
        const form = document.getElementById('consent-sign-form');
        const input = document.getElementById('signature-data-input');
        const clearBtn = document.getElementById('clear-signature-btn');
        const errMsg = document.getElementById('signature-error-msg');
        if (!canvas || !form || !input) return;

        const ctx = canvas.getContext('2d');
        let drawing = false;
        let hasStrokes = false;

        function resizeCanvas() {
            const ratio = Math.max(window.devicePixelRatio || 1, 1);
            const rect = canvas.getBoundingClientRect();
            canvas.width = Math.max(300, Math.floor(rect.width * ratio));
            canvas.height = Math.max(160, Math.floor(rect.height * ratio));
            ctx.scale(ratio, ratio);
            ctx.lineWidth = 2.4;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.strokeStyle = '#0f172a';
            hasStrokes = false;
        }

        function getPoint(e) {
            const rect = canvas.getBoundingClientRect();
            return { x: e.clientX - rect.left, y: e.clientY - rect.top };
        }

        resizeCanvas();

        canvas.addEventListener('pointerdown', (e) => {
            drawing = true;
            canvas.setPointerCapture(e.pointerId);
            const p = getPoint(e);
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
            ctx.lineTo(p.x + 0.1, p.y + 0.1);
            ctx.stroke();
            hasStrokes = true;
            if (errMsg) errMsg.classList.add('hidden');
        });

        canvas.addEventListener('pointermove', (e) => {
            if (!drawing) return;
            const p = getPoint(e);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
            hasStrokes = true;
        });

        const stopDrawing = () => { drawing = false; };
        canvas.addEventListener('pointerup', stopDrawing);
        canvas.addEventListener('pointercancel', stopDrawing);

        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                hasStrokes = false;
                input.value = '';
            });
        }

        form.addEventListener('submit', (e) => {
            if (!hasStrokes) {
                e.preventDefault();
                if (errMsg) errMsg.classList.remove('hidden');
                return;
            }
            input.value = canvas.toDataURL('image/png');
        });
    })();
</script>
@endpush
