@extends('layouts.dental')

@section('title', __('dental.consents.title') . ' — ' . $patient->name)
@section('header', __('dental.consents.title') . ' — ' . $patient->name)

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('dental.patients.show', $patient) }}"
           class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
            ← {{ __('dental.patients.open_profile') }}
        </a>
    </div>

    {{-- Create New Consent Form --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <h2 class="text-sm font-bold text-slate-900">{{ __('dental.consents.create') }}</h2>

        <form method="POST" action="{{ route('dental.consents.store', $patient) }}" class="space-y-4">
            @csrf
            <input type="hidden" name="locale" value="{{ $dentalLocale ?? app()->getLocale() }}">
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                <div class="sm:col-span-5">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.consents.template') }}</label>
                    <select name="template_key" id="consent-template-select" class="w-full rounded-xl border-slate-200 text-sm">
                        @foreach($templates as $tpl)
                            <option value="{{ $tpl['key'] }}">{{ $tpl['title'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-4">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.consents.title') }}</label>
                    <input type="text" name="title" id="consent-title-input" value="{{ old('title', $templates[0]['title'] ?? '') }}" required class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.print_plan.title') }}</label>
                    <select name="treatment_plan_id" class="w-full rounded-xl border-slate-200 text-sm">
                        <option value="">—</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}">{{ $plan->option_label ?: $plan->title }} ({{ number_format((float) $plan->net_amount, 2) }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.consents.body') }}</label>
                <textarea name="body" id="consent-body-input" rows="6" required class="w-full rounded-xl border-slate-200 text-sm">{{ old('body', $templates[0]['body'] ?? '') }}</textarea>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold shadow-sm">
                    {{ __('dental.consents.create_and_sign') }}
                </button>
            </div>
        </form>
    </div>

    {{-- Existing Consents --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-sm font-bold text-slate-900">{{ __('dental.consents.history_title') }}</h2>
        </div>

        @if($consents->isEmpty())
            <div class="px-5 py-12 text-center text-sm text-slate-400">{{ __('dental.consents.empty') }}</div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($consents as $consent)
                    @php
                        $badge = match($consent->status) {
                            'signed' => 'bg-emerald-100 text-emerald-800',
                            'revoked' => 'bg-rose-100 text-rose-800',
                            default => 'bg-amber-100 text-amber-800',
                        };
                    @endphp
                    <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-bold text-slate-900">{{ $consent->title }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $badge }}">
                                    {{ __('dental.consents.status_' . $consent->status) }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ $consent->created_at?->format('Y-m-d H:i') }}
                                @if($consent->signed_at)
                                    • {{ __('dental.consents.signed_at') }}: {{ $consent->signed_at->format('Y-m-d H:i') }} ({{ $consent->signer_name }})
                                @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <a href="{{ route('dental.consents.show', $consent) }}"
                               class="px-3 py-1.5 rounded-lg {{ $consent->status === 'pending' ? 'bg-primary-600 hover:bg-primary-700 text-white' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }} text-xs font-semibold">
                                {{ $consent->status === 'pending' ? __('dental.consents.sign_now') : __('dental.common.view') }}
                            </a>
                            <a href="{{ route('dental.consents.pdf', $consent) }}" target="_blank" rel="noopener"
                               class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                                {{ __('dental.consents.download_pdf') }}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const templates = @json($templates);
        const select = document.getElementById('consent-template-select');
        const titleInput = document.getElementById('consent-title-input');
        const bodyInput = document.getElementById('consent-body-input');
        if (!select || !titleInput || !bodyInput) return;

        select.addEventListener('change', function () {
            const match = templates.find((t) => t.key === select.value);
            if (!match) return;
            titleInput.value = match.title || '';
            bodyInput.value = match.body || '';
        });
    })();
</script>
@endpush
