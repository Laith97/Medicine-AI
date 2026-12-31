@extends('layouts.dental')

@section('title', __('dental.recalls.title'))
@section('header', __('dental.recalls.title'))

@section('content')
<div class="space-y-6">
    {{-- Upcoming 24h / 2h Automated Reminders --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">{{ __('dental.recalls.upcoming_reminders') }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">{{ __('dental.recalls.subtitle') }}</p>
            </div>
            <form method="POST" action="{{ route('dental.recalls.run') }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold shadow-sm">
                    {{ __('dental.recalls.run_now') }}
                </button>
            </form>
        </div>

        @if($upcomingAppointments->isEmpty())
            <div class="px-5 py-8 text-center text-sm text-slate-400">{{ __('dental.messages.no_upcoming') }}</div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($upcomingAppointments as $apt)
                    <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                        <div class="min-w-0">
                            <span class="font-bold text-slate-900">{{ $apt->patient_name ?: __('dental.common.patient_fallback') }}</span>
                            <span class="ms-2 text-xs text-slate-500">{{ $apt->appointment_date?->format('Y-m-d H:i') }}</span>
                            <span class="ms-2 text-xs text-slate-400">{{ __('dental.common.dr_prefix') }} {{ $apt->doctor?->user?->name }}</span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $apt->reminder_sent ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ $apt->reminder_sent ? __('dental.messages.sent') : __('dental.installment_statuses.pending') }}
                        </span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- 6-Month Recall Queue --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm font-bold text-slate-900">
                {{ __('dental.recalls.due_patients') }}
                <span class="ms-1.5 px-2 py-0.5 rounded-full bg-primary-50 text-primary-700 text-xs">{{ $dueRecalls->count() }}</span>
            </h2>

            <form method="GET" action="{{ route('dental.recalls.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('dental.appointments.search_patient') }}" class="rounded-xl border-slate-200 text-xs">
                <select name="months" onchange="this.form.submit()" class="rounded-xl border-slate-200 text-xs">
                    @foreach([3, 6, 9, 12] as $m)
                        <option value="{{ $m }}" {{ (int) $months === $m ? 'selected' : '' }}>
                            {{ __('dental.recalls.months_filter', ['months' => $m]) }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-semibold">
                    {{ __('dental.common.search') }}
                </button>
            </form>
        </div>

        @if($dueRecalls->isEmpty())
            <div class="px-5 py-12 text-center text-sm text-slate-400">{{ __('dental.recalls.empty') }}</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500">
                        <tr>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.appointments.patient') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.recalls.last_visit') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.recalls.months_overdue') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.recalls.last_outreach') }}</th>
                            <th class="px-5 py-2.5 text-end font-semibold">{{ __('dental.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($dueRecalls as $row)
                            @php
                                $patient = $row['patient'];
                                $latestLog = $row['latest_log'];
                            @endphp
                            <tr>
                                <td class="px-5 py-3">
                                    <a href="{{ route('dental.patients.show', $patient) }}" class="font-bold text-slate-900 hover:text-primary-700">{{ $patient->name }}</a>
                                    <p class="text-xs text-slate-500">{{ $patient->phone ?: __('dental.messages.no_phone') }}</p>
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-700 tabular-nums">{{ $row['last_visit_at']->format('Y-m-d') }}</td>
                                <td class="px-5 py-3">
                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-semibold tabular-nums">
                                        {{ $row['months_since_visit'] }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-500">
                                    @if($latestLog)
                                        @php
                                            $latestChannelKey = 'dental.recalls.channel_' . $latestLog->channel;
                                            $latestStatusKey = 'dental.recalls.status_' . $latestLog->status;
                                        @endphp
                                        <span class="font-semibold text-slate-700 uppercase">{{ \Illuminate\Support\Facades\Lang::has($latestChannelKey) ? __($latestChannelKey) : $latestLog->channel }}</span>
                                        · {{ \Illuminate\Support\Facades\Lang::has($latestStatusKey) ? __($latestStatusKey) : $latestLog->status }}
                                        <span class="block text-[11px] text-slate-400">{{ $latestLog->sent_at?->format('Y-m-d H:i') }}</span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        @if($row['whatsapp_url'])
                                            <a href="{{ $row['whatsapp_url'] }}" target="_blank" rel="noopener"
                                               class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                                                {{ __('dental.recalls.whatsapp') }}
                                            </a>
                                        @endif
                                        @if($patient->phone)
                                            <form method="POST" action="{{ route('dental.recalls.sms', $patient) }}">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold">
                                                    {{ __('dental.recalls.send_sms') }}
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('dental.recalls.log', $patient) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="channel" value="phone">
                                            <input type="hidden" name="status" value="booked">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                                                {{ __('dental.recalls.mark_booked') }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('dental.recalls.log', $patient) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="channel" value="phone">
                                            <input type="hidden" name="status" value="declined">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold">
                                                {{ __('dental.recalls.mark_declined') }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Clinical Follow-Up Queue (DoctorNote.follow_up_date) --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-sm font-bold text-slate-900">
                {{ __('dental.recalls.follow_up_queue') }}
                <span class="ms-1.5 px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 text-xs">{{ ($dueFollowUps ?? collect())->count() }}</span>
            </h2>
        </div>

        @if(($dueFollowUps ?? collect())->isEmpty())
            <div class="px-5 py-8 text-center text-sm text-slate-400">{{ __('dental.recalls.no_follow_ups') }}</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500">
                        <tr>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.appointments.patient') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.recalls.follow_up_date') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.recalls.days_overdue') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('dental.recalls.note_excerpt') }}</th>
                            <th class="px-5 py-2.5 text-end font-semibold">{{ __('dental.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($dueFollowUps as $row)
                            @php $fp = $row['patient']; $fn = $row['note']; @endphp
                            <tr>
                                <td class="px-5 py-3">
                                    <a href="{{ route('dental.patients.show', $fp) }}" class="font-bold text-slate-900 hover:text-primary-700">{{ $fp->name }}</a>
                                    <p class="text-xs text-slate-500">{{ $fp->phone ?: __('dental.messages.no_phone') }}</p>
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-700 tabular-nums">{{ $row['follow_up_date']?->format('Y-m-d') }}</td>
                                <td class="px-5 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold tabular-nums {{ $row['days_overdue'] > 0 ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $row['days_overdue'] }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-600 max-w-md">
                                    <p class="font-semibold text-slate-800">{{ $fn->title }}</p>
                                    <p class="truncate">{{ \Illuminate\Support\Str::limit($fn->note_text, 90) }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        @if($row['whatsapp_url'])
                                            <a href="{{ $row['whatsapp_url'] }}" target="_blank" rel="noopener"
                                               class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                                                {{ __('dental.recalls.whatsapp') }}
                                            </a>
                                        @endif
                                        @if($fp->phone)
                                            <form method="POST" action="{{ route('dental.recalls.sms', $fp) }}">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold">
                                                    {{ __('dental.recalls.send_sms') }}
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('dental.recalls.log', $fp) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="channel" value="phone">
                                            <input type="hidden" name="status" value="booked">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                                                {{ __('dental.recalls.mark_booked') }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Recent Reminder & Recall Logs --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-sm font-bold text-slate-900">{{ __('dental.recalls.recent_logs') }}</h2>
        </div>
        @if($recentLogs->isEmpty())
            <div class="px-5 py-8 text-center text-sm text-slate-400">{{ __('dental.messages.no_sms') }}</div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($recentLogs as $log)
                    @php
                        $statusKey = 'dental.recalls.status_' . $log->status;
                        $statusLabel = \Illuminate\Support\Facades\Lang::has($statusKey) ? __($statusKey) : $log->status;
                        $channelKey = 'dental.recalls.channel_' . $log->channel;
                        $channelLabel = \Illuminate\Support\Facades\Lang::has($channelKey) ? __($channelKey) : $log->channel;
                        $typeKey = 'dental.recalls.reminder_' . $log->reminder_type;
                        $typeLabel = \Illuminate\Support\Facades\Lang::has($typeKey) ? __($typeKey) : str_replace('_', ' ', $log->reminder_type);
                    @endphp
                    <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <span class="font-bold text-slate-900">{{ $log->patient?->name ?? $log->recipient ?? '—' }}</span>
                            <span class="ms-2 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold uppercase">{{ $channelLabel }}</span>
                            <span class="ms-1 text-slate-400">{{ $typeLabel }}</span>
                            @if($log->message)
                                <p class="text-slate-500 truncate mt-0.5 max-w-2xl">{{ $log->message }}</p>
                            @endif
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="px-2 py-0.5 rounded-full font-bold text-[10px] {{ in_array($log->status, ['sent', 'booked'], true) ? 'bg-emerald-100 text-emerald-700' : ($log->status === 'failed' ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-700') }}">
                                {{ $statusLabel }}
                            </span>
                            <span class="text-slate-400">{{ $log->sent_at?->format('Y-m-d H:i') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
