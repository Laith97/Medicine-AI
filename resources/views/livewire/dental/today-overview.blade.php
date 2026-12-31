<div wire:poll.10s class="space-y-6">
    {{-- Quick Metrics Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">{{ __('dental.today.yesterday_revenue') }}</p>
            <p class="mt-2 text-2xl font-bold text-emerald-700 tabular-nums">
                {{ number_format($yesterdayRevenue, 2) }} <span class="text-xs font-semibold text-slate-400">{{ $clinic->currency ?: 'USD' }}</span>
            </p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">{{ __('dental.today.yesterday_treatments') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ $yesterdayTreatments }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">{{ __('dental.today.today_appointments') }}</p>
            <p class="mt-2 text-2xl font-bold text-primary-700 tabular-nums">{{ $todayCount }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">{{ __('dental.today.in_clinic_now') }}</p>
            <p class="mt-2 text-2xl font-bold text-amber-600 tabular-nums">{{ $inClinicCount }}</p>
        </div>
    </div>

    {{-- Public Self-Booking Share Bar --}}
    <div class="bg-gradient-to-r from-primary-600 to-indigo-600 rounded-2xl p-4 text-white flex flex-wrap items-center justify-between gap-3 shadow-sm">
        <div class="min-w-0">
            <p class="text-xs font-semibold text-primary-100">{{ __('dental.today.quick_book_link') }}</p>
            <p class="text-sm font-mono truncate">{{ $bookingUrl }}</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button"
                    onclick="navigator.clipboard.writeText('{{ $bookingUrl }}'); this.innerText='{{ __('dental.today.copied') }}';"
                    class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-semibold transition">
                {{ __('dental.finance.copy_tracking_link') }}
            </button>
            <a href="{{ $bookingUrl }}" target="_blank" rel="noopener"
               class="px-3.5 py-2 rounded-xl bg-white text-primary-700 hover:bg-primary-50 text-xs font-bold transition">
                ↗
            </a>
        </div>
    </div>

    {{-- Today's Schedule with Medical Alerts --}}
    @if($feedback)
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-2.5 text-sm font-medium text-emerald-800">
            {{ $feedback }}
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">{{ __('dental.today.schedule_title') }}</h2>
            <span class="text-xs text-slate-500">{{ today()->format('Y-m-d') }}</span>
        </div>

        @if($rows->isEmpty())
            <div class="px-5 py-12 text-center text-sm text-slate-400">
                {{ __('dental.today.no_appointments') }}
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($rows as $row)
                    @php
                        $apt = $row['appointment'];
                        $badgeClasses = match($apt->status) {
                            'confirmed' => 'bg-primary-100 text-primary-800',
                            'checked_in' => 'bg-amber-100 text-amber-800 ring-1 ring-amber-300',
                            'completed' => 'bg-emerald-100 text-emerald-800',
                            'cancelled' => 'bg-rose-100 text-rose-800',
                            default => 'bg-slate-100 text-slate-700',
                        };
                    @endphp
                    <div wire:key="today-apt-{{ $apt->id }}" class="px-5 py-4 flex flex-col md:flex-row md:items-center justify-between gap-3 hover:bg-slate-50/70 transition">
                        <div class="flex items-start gap-3 min-w-0">
                            <span class="px-2.5 py-1.5 rounded-xl bg-slate-100 text-slate-800 text-xs font-bold tabular-nums shrink-0">
                                {{ $apt->appointment_date?->format('H:i') }}
                            </span>
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-bold text-slate-900">{{ $apt->patient_name }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $badgeClasses }}">
                                        {{ __('dental.statuses.' . $apt->status) }}
                                    </span>
                                    @if($row['is_birthday'])
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800">
                                            🎂 {{ __('dental.today.birthday_badge') }}
                                        </span>
                                    @endif
                                    @foreach($row['allergies'] as $allergy)
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-800">
                                            ⚠ {{ __('dental.today.allergy_prefix') }}: {{ $allergy }}
                                        </span>
                                    @endforeach
                                </div>
                                <p class="text-xs text-slate-500">
                                    {{ $apt->doctor?->user?->name ? __('dental.common.dr_prefix') . ' ' . $apt->doctor->user->name : '' }}
                                    @if($apt->reason) • {{ $apt->reason }} @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if(!in_array($apt->status, ['checked_in', 'completed', 'cancelled', 'no_show'], true))
                                <button type="button" wire:click="updateStatus({{ $apt->id }}, 'checked_in')"
                                        class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold transition">
                                    {{ __('dental.today.mark_in_clinic') }}
                                </button>
                            @endif
                            @if(!in_array($apt->status, ['completed', 'cancelled', 'no_show'], true))
                                <button type="button" wire:click="updateStatus({{ $apt->id }}, 'completed')"
                                        class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition">
                                    {{ __('dental.today.mark_completed') }}
                                </button>
                                <button type="button" wire:click="updateStatus({{ $apt->id }}, 'no_show')"
                                        class="px-3 py-1.5 rounded-lg bg-slate-600 hover:bg-slate-700 text-white text-xs font-semibold transition">
                                    {{ __('dental.today.mark_no_show') }}
                                </button>
                            @endif
                            @if(!$apt->patient_id && \App\Support\DentalPermissions::can(auth()->user(), 'patients'))
                                <button type="button" wire:click="convertGuestToPatient({{ $apt->id }})"
                                        class="px-3 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-semibold transition">
                                    {{ __('dental.appointments.register_patient') }}
                                </button>
                            @endif
                            @if($apt->patient_id && \App\Support\DentalPermissions::can(auth()->user(), 'clinical'))
                                <a href="{{ route('dental.chart.show', $apt->patient_id) }}"
                                   class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                                    {{ __('dental.today.open_chart') }}
                                </a>
                            @endif
                            @if($apt->status === 'completed' && $row['wa_review'])
                                <a href="{{ $row['wa_review'] }}" target="_blank" rel="noopener"
                                   class="px-3 py-1.5 rounded-lg bg-green-600 hover:bg-green-700 text-white text-xs font-semibold transition">
                                    {{ __('dental.today.whatsapp_review') }}
                                </a>
                            @elseif($row['wa_reminder'])
                                <a href="{{ $row['wa_reminder'] }}" target="_blank" rel="noopener"
                                   class="px-3 py-1.5 rounded-lg bg-green-50 hover:bg-green-100 text-green-700 border border-green-200 text-xs font-semibold transition">
                                    {{ __('dental.today.whatsapp_reminder') }}
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
