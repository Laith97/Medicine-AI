@extends('layouts.dental')

@section('title', __('dental.messages.title'))
@section('header', __('dental.messages.title'))

@section('content')
<div class="space-y-6">
    {{-- Compose SMS --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
        <h2 class="text-sm font-bold text-slate-900">{{ __('dental.messages.compose_title') }}</h2>
        <form method="POST" action="{{ route('dental.messages.sms') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            @csrf
            <input type="hidden" name="patient_id" id="sms-patient-id" value="{{ $selectedPatient?->id }}">
            <div class="sm:col-span-4">
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.messages.phone') }}</label>
                <input type="text" name="phone" id="sms-phone" value="{{ old('phone', $selectedPatient?->phone) }}" required placeholder="+9665XXXXXXXX" class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div class="sm:col-span-6">
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.messages.message') }}</label>
                <textarea name="message" id="sms-message" rows="2" required maxlength="500" placeholder="{{ __('dental.messages.message_placeholder') }}" class="w-full rounded-xl border-slate-200 text-sm">{{ old('message') }}</textarea>
            </div>
            <div class="sm:col-span-2 flex items-end">
                <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold">
                    {{ __('dental.messages.send_sms') }}
                </button>
            </div>
        </form>
        <p class="text-[11px] text-slate-400">{{ __('dental.messages.sms_note') }}</p>
    </div>

    {{-- Upcoming Appointments & WhatsApp Reminders --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-sm font-bold text-slate-900">{{ __('dental.messages.upcoming_title') }}</h2>
        </div>

        @if($appointmentRows->isEmpty())
            <div class="px-5 py-10 text-center text-sm text-slate-400">{{ __('dental.messages.no_upcoming') }}</div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($appointmentRows as $row)
                    @php $apt = $row['appointment']; @endphp
                    <div class="px-5 py-3.5 flex flex-col lg:flex-row lg:items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-bold text-slate-900">{{ $row['patient_name'] ?: __('dental.common.patient_fallback') }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700">
                                    {{ $apt->appointment_date?->format('Y-m-d H:i') }}
                                </span>
                                <span class="text-xs text-slate-500">{{ $row['patient_phone'] ?: '—' }}</span>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-0.5">
                                {{ __('dental.common.dr_prefix') }} {{ $apt->doctor?->user?->name }} · {{ __('dental.statuses.' . $apt->status) }}
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if($row['whatsapp_url'])
                                <a href="{{ $row['whatsapp_url'] }}" target="_blank" rel="noopener"
                                   class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                                    WhatsApp
                                </a>
                            @endif
                            @if($row['patient_phone'])
                                <button type="button"
                                        data-phone="{{ $row['patient_phone'] }}"
                                        data-message="{{ $row['reminder_text'] }}"
                                        onclick="fillSmsFromButton(this)"
                                        class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                                    {{ __('dental.messages.use_sms') }}
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Patients Directory --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">{{ __('dental.messages.patients_title') }}</h2>
            <span class="text-xs text-slate-500">{{ $patients->count() }}</span>
        </div>

        @if($patients->isEmpty())
            <div class="px-5 py-10 text-center text-sm text-slate-400">{{ __('dental.notes.empty') }}</div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($patients as $patient)
                    <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-2">
                        <div class="min-w-0">
                            <a href="{{ route('dental.patients.show', $patient) }}" class="text-sm font-semibold text-slate-900 hover:text-primary-700">{{ $patient->name }}</a>
                            <p class="text-xs text-slate-500">{{ $patient->phone ?: __('dental.messages.no_phone') }}</p>
                        </div>
                        @if($patient->phone)
                            <div class="flex items-center gap-2">
                                <a href="{{ \App\Support\WhatsAppLink::buildShareUrl($patient->phone, '') }}" target="_blank" rel="noopener"
                                   class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold">
                                    WhatsApp
                                </a>
                                <button type="button"
                                        data-phone="{{ $patient->phone }}"
                                        data-patient-id="{{ $patient->id }}"
                                        data-message=""
                                        onclick="fillSmsFromButton(this)"
                                        class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                                    {{ __('dental.messages.use_sms') }}
                                </button>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Recent SMS Log --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-sm font-bold text-slate-900">{{ __('dental.messages.recent_sms') }}</h2>
        </div>
        @if($smsLogs->isEmpty())
            <div class="px-5 py-10 text-center text-sm text-slate-400">{{ __('dental.messages.no_sms') }}</div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($smsLogs as $log)
                    <div class="px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-800">{{ $log->recipient }}</p>
                            <p class="text-xs text-slate-500 truncate">{{ $log->message }}</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $log->success ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                {{ $log->success ? __('dental.messages.sent') : __('dental.messages.failed') }}
                            </span>
                            <span class="text-[11px] text-slate-400">{{ \Carbon\Carbon::parse($log->created_at)->format('Y-m-d H:i') }}</span>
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
    function fillSmsFromButton(button) {
        var phone = button.getAttribute('data-phone') || '';
        var message = button.getAttribute('data-message') || '';
        var patientId = button.getAttribute('data-patient-id') || '';

        var phoneInput = document.getElementById('sms-phone');
        var messageInput = document.getElementById('sms-message');
        var patientInput = document.getElementById('sms-patient-id');

        if (phoneInput) phoneInput.value = phone;
        if (messageInput && message) messageInput.value = message;
        if (patientInput) patientInput.value = patientId;

        if (phoneInput) {
            phoneInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
            phoneInput.focus();
        }
    }
</script>
@endpush
