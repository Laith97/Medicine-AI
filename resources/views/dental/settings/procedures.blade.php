@extends('layouts.dental')

@section('title', __('dental.settings.title'))
@section('header', __('dental.settings.title'))

@section('content')
@php
    $bookingUrl = route('dental.book.show', ['clinic_slug' => $clinic->slug]);
@endphp

<div class="space-y-6">
    {{-- Clinic Profile & Automation Settings --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <h2 class="text-sm font-bold text-slate-900">{{ __('dental.settings.clinic_section') }}</h2>
        <form method="POST" action="{{ route('dental.settings.clinic.update') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.settings.clinic_name') }}</label>
                <input type="text" name="name" value="{{ $clinic->name }}" required class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.settings.whatsapp_phone') }}</label>
                <input type="text" name="whatsapp_phone" value="{{ $clinic->whatsapp_phone }}" placeholder="+9665XXXXXXXX" class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.settings.currency') }}</label>
                <input type="text" name="currency" value="{{ $clinic->currency ?: 'USD' }}" required class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.settings.tax_rate') }}</label>
                <input type="number" name="tax_rate" step="0.01" min="0" max="100" value="{{ number_format((float) ($clinic->tax_rate ?? 0), 2, '.', '') }}" class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.settings.google_review_url') }}</label>
                <input type="url" name="google_review_url" value="{{ $clinic->google_review_url }}" placeholder="https://g.page/r/..." class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.settings.recall_interval_months') }}</label>
                <input type="number" name="recall_interval_months" min="1" max="36" value="{{ (int) ($clinic->recall_interval_months ?: 6) }}" class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div class="sm:col-span-2 lg:col-span-4 flex items-center pt-5">
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="hidden" name="auto_reminders_enabled" value="0">
                    <input type="checkbox" name="auto_reminders_enabled" value="1" {{ ($clinic->auto_reminders_enabled ?? true) ? 'checked' : '' }} class="rounded border-slate-300 text-primary-600">
                    {{ __('dental.settings.auto_reminders_enabled') }}
                </label>
            </div>
            <div class="sm:col-span-2 lg:col-span-5 flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
                <div class="text-xs text-slate-500">
                    <span class="font-semibold">{{ __('dental.settings.booking_link') }}:</span>
                    <a href="{{ $bookingUrl }}" target="_blank" class="font-mono text-primary-700 hover:underline">{{ $bookingUrl }}</a>
                </div>
                <button type="submit" class="px-5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold">
                    {{ __('dental.settings.save_clinic') }}
                </button>
            </div>
        </form>
    </div>

    {{-- Bilingual Dental Price List --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <h2 class="text-sm font-bold text-slate-900">{{ __('dental.settings.procedures_title') }}</h2>

        <form method="POST" action="{{ route('dental.procedures.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2 pb-4 border-b border-slate-100">
            @csrf
            <input type="text" name="name_en" placeholder="{{ __('dental.settings.name_en') }}" required class="sm:col-span-3 rounded-xl border-slate-200 text-sm">
            <input type="text" name="name_ar" placeholder="{{ __('dental.settings.name_ar') }}" required class="sm:col-span-2 rounded-xl border-slate-200 text-sm">
            <input type="text" name="category" placeholder="{{ __('dental.settings.category') }}" value="general" class="sm:col-span-2 rounded-xl border-slate-200 text-sm">
            <input type="text" name="cdt_code" placeholder="CDT (D2740)" class="sm:col-span-1 rounded-xl border-slate-200 text-xs font-mono">
            <input type="number" step="0.01" min="0" name="default_price" placeholder="{{ __('dental.settings.default_price') }}" required class="sm:col-span-2 rounded-xl border-slate-200 text-sm">
            <input type="color" name="color_code" value="#DE6262" class="sm:col-span-1 h-10 w-full rounded-xl border-slate-200 p-1">
            <button type="submit" class="sm:col-span-1 px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">+</button>
        </form>

        <div class="divide-y divide-slate-100">
            @foreach($procedures as $proc)
                <div class="py-3 flex flex-col lg:flex-row lg:items-center gap-2">
                    <form method="POST" action="{{ route('dental.procedures.update', $proc) }}" class="flex-1 grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                        @csrf
                        @method('PUT')
                        <input type="text" name="name_en" value="{{ $proc->name_en }}" required class="sm:col-span-3 rounded-lg border-slate-200 text-xs">
                        <input type="text" name="name_ar" value="{{ $proc->name_ar }}" required class="sm:col-span-2 rounded-lg border-slate-200 text-xs">
                        <input type="text" name="category" value="{{ $proc->category }}" class="sm:col-span-2 rounded-lg border-slate-200 text-xs">
                        <input type="text" name="cdt_code" value="{{ $proc->cdt_code }}" placeholder="CDT" class="sm:col-span-1 rounded-lg border-slate-200 text-xs font-mono">
                        <input type="number" step="0.01" min="0" name="default_price" value="{{ $proc->default_price }}" required class="sm:col-span-2 rounded-lg border-slate-200 text-xs">
                        <input type="color" name="color_code" value="{{ $proc->color_code }}" class="sm:col-span-1 h-8 w-full rounded-lg border-slate-200 p-0.5">
                        <button type="submit" class="sm:col-span-1 px-2 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold">
                            {{ __('dental.common.save') }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('dental.procedures.destroy', $proc) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold">
                            {{ __('dental.common.delete') }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
