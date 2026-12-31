<div wire:poll.5s class="space-y-5">
    {{-- Toolbar --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3 shadow-sm">
        <div class="flex flex-wrap items-center gap-2.5">
            {{-- View Switcher --}}
            <div class="inline-flex rounded-xl bg-slate-100 p-1">
                <button type="button" wire:click="setViewMode('calendar')"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $viewMode === 'calendar' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    {{ __('dental.appointments.view_calendar') }}
                </button>
                <button type="button" wire:click="setViewMode('week')"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $viewMode === 'week' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    {{ __('dental.appointments.view_week') }}
                </button>
                <button type="button" wire:click="setViewMode('list')"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $viewMode === 'list' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    {{ __('dental.appointments.view_list') }}
                </button>
            </div>

            {{-- Period Nav --}}
            <div class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white p-0.5">
                <button type="button" wire:click="previousPeriod" class="px-2.5 py-1.5 rounded-lg hover:bg-slate-100 text-xs font-bold text-slate-700" aria-label="Previous">‹</button>
                <button type="button" wire:click="goToday" class="px-2.5 py-1.5 rounded-lg hover:bg-slate-100 text-xs font-semibold text-slate-700">{{ __('dental.appointments.today_btn') }}</button>
                <button type="button" wire:click="nextPeriod" class="px-2.5 py-1.5 rounded-lg hover:bg-slate-100 text-xs font-bold text-slate-700" aria-label="Next">›</button>
            </div>

            <input type="date" wire:model.live="selectedDate"
                   class="rounded-xl border-slate-200 text-sm py-1.5 px-3 focus:border-primary-500 focus:ring-primary-500">

            <select wire:model.live="selectedDoctorId"
                    class="rounded-xl border-slate-200 text-sm py-1.5 px-3 focus:border-primary-500 focus:ring-primary-500">
                <option value="">{{ __('dental.appointments.all_doctors') }}</option>
                @foreach($doctors as $doc)
                    <option value="{{ $doc->id }}">{{ __('dental.common.dr_prefix') }} {{ $doc->user?->name }}</option>
                @endforeach
            </select>

            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-semibold">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                {{ __('dental.appointments.live_sync') }}
            </span>
        </div>

        <button type="button" wire:click="openCreateAt()"
                class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold shadow-sm transition">
            + {{ __('dental.appointments.new_appointment') }}
        </button>
    </div>

    @if($flashMessage)
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-2.5 text-sm font-medium text-emerald-800">
            {{ $flashMessage }}
        </div>
    @endif

    @if(($dateBlocks ?? collect())->isNotEmpty())
        <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-900 space-y-1">
            <p class="font-bold">{{ __('dental.appointments.date_blocked_notice') }}</p>
            @foreach($dateBlocks as $blk)
                <p>
                    • {{ $blk->doctor_id ? (__('dental.common.dr_prefix').' '.($blk->doctor?->user?->name ?? '—')) : __('dental.schedule.block_scope_clinic') }}:
                    {{ $blk->isFullDay() ? __('dental.schedule.full_day') : (\Carbon\Carbon::parse($blk->start_time)->format('H:i').' – '.\Carbon\Carbon::parse($blk->end_time)->format('H:i')) }}
                    @if($blk->reason) ({{ $blk->reason }}) @endif
                </p>
            @endforeach
        </div>
    @endif

    {{-- DAY CALENDAR (PER-DOCTOR GRID) --}}
    @if($viewMode === 'calendar')
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            @if($visibleDoctors->isEmpty())
                <div class="px-5 py-14 text-center text-sm text-slate-400">
                    {{ __('dental.appointments.no_appointments') }}
                </div>
            @else
                <div class="overflow-x-auto dental-scrollbar">
                    <table class="w-full min-w-[680px] border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200">
                                <th class="w-20 px-3 py-3 text-xs font-bold text-slate-500 text-center border-e border-slate-200">
                                    {{ __('dental.appointments.time') }}
                                </th>
                                @foreach($visibleDoctors as $doc)
                                    <th class="px-4 py-3 text-sm font-bold text-slate-900 text-start border-e border-slate-200 last:border-e-0">
                                        {{ __('dental.common.dr_prefix') }} {{ $doc->user?->name }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($timeSlots as $slot)
                                <tr class="align-top">
                                    <td class="px-2 py-3 text-xs font-bold text-slate-500 text-center tabular-nums border-e border-slate-200 bg-slate-50/50">
                                        {{ $slot }}
                                    </td>
                                    @foreach($visibleDoctors as $doc)
                                        @php
                                            $cellItems = $calendarGrid[$slot][$doc->id] ?? [];
                                        @endphp
                                        <td class="p-2 border-e border-slate-100 last:border-e-0 min-h-[68px] align-top">
                                            @if(empty($cellItems))
                                                <button type="button"
                                                        wire:click="openCreateAt({{ $doc->id }}, '{{ $slot }}')"
                                                        class="w-full h-12 rounded-xl border border-dashed border-transparent hover:border-primary-300 hover:bg-primary-50/60 text-[11px] text-transparent hover:text-primary-600 font-medium transition">
                                                    + {{ __('dental.appointments.click_to_book') }}
                                                </button>
                                            @else
                                                <div class="space-y-2">
                                                    @foreach($cellItems as $item)
                                                        @php
                                                            $apt = $item['appointment'];
                                                            $cardStyle = match($apt->status) {
                                                                'confirmed' => 'bg-primary-50 border-primary-200',
                                                                'checked_in' => 'bg-amber-50 border-amber-300 ring-1 ring-amber-200',
                                                                'completed' => 'bg-emerald-50 border-emerald-200',
                                                                'cancelled' => 'bg-rose-50 border-rose-200 opacity-75',
                                                                default => 'bg-slate-50 border-slate-200',
                                                            };
                                                            $badgeStyle = match($apt->status) {
                                                                'confirmed' => 'bg-primary-100 text-primary-800 border-primary-200',
                                                                'checked_in' => 'bg-amber-100 text-amber-900 border-amber-300',
                                                                'completed' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                                                'cancelled' => 'bg-rose-100 text-rose-800 border-rose-200',
                                                                default => 'bg-white text-slate-700 border-slate-200',
                                                            };
                                                        @endphp
                                                        <div wire:key="cal-apt-{{ $apt->id }}" class="rounded-xl border p-2.5 space-y-2 {{ $cardStyle }}">
                                                            <div class="flex items-start justify-between gap-2">
                                                                <div class="min-w-0">
                                                                    <p class="text-xs font-bold text-slate-900 truncate">{{ $apt->patient_name }}</p>
                                                                    <p class="text-[10px] text-slate-500 tabular-nums">
                                                                        {{ $apt->appointment_date?->format('H:i') }} • {{ $apt->duration ?: 30 }}m
                                                                        @if(!$apt->patient_id) • {{ __('dental.appointments.guest_label') }} @endif
                                                                    </p>
                                                                </div>
                                                                <select wire:change="updateStatus({{ $apt->id }}, $event.target.value)"
                                                                        class="rounded-lg border text-[10px] font-semibold py-0.5 px-1.5 {{ $badgeStyle }}">
                                                                    <option value="pending" @selected($apt->status === 'pending')>{{ __('dental.statuses.pending') }}</option>
                                                                    <option value="confirmed" @selected($apt->status === 'confirmed')>{{ __('dental.statuses.confirmed') }}</option>
                                                                    <option value="checked_in" @selected($apt->status === 'checked_in')>{{ __('dental.statuses.checked_in') }}</option>
                                                                    <option value="completed" @selected($apt->status === 'completed')>{{ __('dental.statuses.completed') }}</option>
                                                                    <option value="cancelled" @selected($apt->status === 'cancelled')>{{ __('dental.statuses.cancelled') }}</option>
                                                                    <option value="no_show" @selected($apt->status === 'no_show')>{{ __('dental.statuses.no_show') }}</option>
                                                                </select>
                                                            </div>
                                                            <div class="flex flex-wrap items-center gap-1.5">
                                                                <button type="button" wire:click="openEditModal({{ $apt->id }})"
                                                                        class="px-2 py-0.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[10px] font-semibold">
                                                                    {{ __('dental.appointments.reschedule') }}
                                                                </button>
                                                                @if(!$apt->patient_id && \App\Support\DentalPermissions::can(auth()->user(), 'patients'))
                                                                    <button type="button" wire:click="convertGuestToPatient({{ $apt->id }})"
                                                                            class="px-2 py-0.5 rounded-md bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[10px] font-semibold">
                                                                        {{ __('dental.appointments.register_patient') }}
                                                                    </button>
                                                                @endif
                                                                @if(!in_array($apt->status, ['checked_in', 'completed', 'cancelled', 'no_show'], true))
                                                                    <button type="button" wire:click="updateStatus({{ $apt->id }}, 'checked_in')"
                                                                            class="px-2 py-0.5 rounded-md bg-amber-500 hover:bg-amber-600 text-white text-[10px] font-semibold">
                                                                        {{ __('dental.today.mark_in_clinic') }}
                                                                    </button>
                                                                @endif
                                                                @if($item['wa_reminder'])
                                                                    <a href="{{ $item['wa_reminder'] }}" target="_blank" rel="noopener"
                                                                       class="px-2 py-0.5 rounded-md bg-green-600 hover:bg-green-700 text-white text-[10px] font-semibold">
                                                                        {{ __('dental.appointments.whatsapp') }}
                                                                    </a>
                                                                @endif
                                                                @if($apt->patient_id && \App\Support\DentalPermissions::can(auth()->user(), 'clinical'))
                                                                    <a href="{{ route('dental.chart.show', $apt->patient_id) }}"
                                                                       class="px-2 py-0.5 rounded-md border border-slate-200 bg-white text-slate-700 text-[10px] font-semibold">
                                                                        {{ __('dental.today.open_chart') }}
                                                                    </a>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        @if($offHoursAppointments->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 space-y-2">
                <h3 class="text-xs font-bold text-slate-500 uppercase">{{ __('dental.appointments.off_hours') }}</h3>
                <div class="divide-y divide-slate-100">
                    @foreach($offHoursAppointments as $item)
                        @php $apt = $item['appointment']; @endphp
                        <div wire:key="off-apt-{{ $apt->id }}" class="py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-bold tabular-nums">{{ $apt->appointment_date?->format('H:i') }} — {{ $apt->patient_name }} ({{ __('dental.common.dr_prefix') }} {{ $apt->doctor?->user?->name }})</span>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold">{{ __('dental.statuses.' . $apt->status) }}</span>
                                <button type="button" wire:click="openEditModal({{ $apt->id }})"
                                        class="px-2 py-0.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[10px] font-semibold">
                                    {{ __('dental.appointments.reschedule') }}
                                </button>
                                @if(!$apt->patient_id && \App\Support\DentalPermissions::can(auth()->user(), 'patients'))
                                    <button type="button" wire:click="convertGuestToPatient({{ $apt->id }})"
                                            class="px-2 py-0.5 rounded-md bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[10px] font-semibold">
                                        {{ __('dental.appointments.register_patient') }}
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

    {{-- WEEK CALENDAR VIEW --}}
    @elseif($viewMode === 'week')
        <div class="grid grid-cols-1 md:grid-cols-7 gap-3">
            @foreach($weekDays as $day)
                <div class="bg-white rounded-2xl border {{ $day['is_selected'] ? 'border-primary-500 ring-1 ring-primary-200' : 'border-slate-200' }} shadow-sm flex flex-col min-h-[220px]">
                    <button type="button" wire:click="selectDay('{{ $day['date'] }}')"
                            class="px-3 py-2.5 border-b border-slate-100 flex items-center justify-between hover:bg-slate-50 rounded-t-2xl">
                        <span class="text-xs font-semibold text-slate-500">{{ $day['label'] }}</span>
                        <span class="w-6 h-6 rounded-full text-xs font-bold flex items-center justify-center {{ $day['is_today'] ? 'bg-primary-600 text-white' : 'text-slate-900' }}">
                            {{ $day['day_num'] }}
                        </span>
                    </button>
                    <div class="p-2 space-y-1.5 flex-1">
                        @forelse($day['items'] as $apt)
                            @php
                                $pillColor = match($apt->status) {
                                    'confirmed' => 'bg-primary-50 text-primary-900 border-primary-200',
                                    'checked_in' => 'bg-amber-50 text-amber-900 border-amber-300',
                                    'completed' => 'bg-emerald-50 text-emerald-900 border-emerald-200',
                                    'cancelled' => 'bg-rose-50 text-rose-900 border-rose-200 opacity-70',
                                    default => 'bg-slate-50 text-slate-800 border-slate-200',
                                };
                            @endphp
                            <button type="button" wire:click="selectDay('{{ $day['date'] }}')"
                                    class="w-full text-start p-2 rounded-lg border text-[11px] space-y-0.5 {{ $pillColor }}">
                                <p class="font-bold tabular-nums">{{ $apt->appointment_date?->format('H:i') }} • {{ $apt->patient_name }}</p>
                                <p class="text-[10px] opacity-80 truncate">{{ __('dental.common.dr_prefix') }} {{ $apt->doctor?->user?->name }} • {{ __('dental.statuses.' . $apt->status) }}</p>
                            </button>
                        @empty
                            <p class="text-[11px] text-slate-300 text-center py-6">—</p>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>

    {{-- LIST VIEW --}}
    @else
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            @if($appointments->isEmpty())
                <div class="px-5 py-14 text-center text-sm text-slate-400">
                    {{ __('dental.appointments.no_appointments') }}
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($appointments as $item)
                        @php
                            $apt = $item['appointment'];
                            $badgeColor = match($apt->status) {
                                'confirmed' => 'bg-primary-100 text-primary-800 border-primary-200',
                                'checked_in' => 'bg-amber-100 text-amber-900 border-amber-300',
                                'completed' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                'cancelled' => 'bg-rose-100 text-rose-800 border-rose-200',
                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                        @endphp
                        <div wire:key="list-apt-{{ $apt->id }}" class="px-5 py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="px-3 py-2 rounded-xl bg-slate-100 text-slate-900 text-xs font-bold tabular-nums text-center shrink-0">
                                    {{ $apt->appointment_date?->format('H:i') }}
                                    <span class="block text-[10px] font-medium text-slate-500">{{ $apt->duration ?: 30 }}m</span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-bold text-slate-900">{{ $apt->patient_name }}</span>
                                        @if(!$apt->patient_id)
                                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">{{ __('dental.appointments.guest_label') }}</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-500">
                                        {{ __('dental.common.dr_prefix') }} {{ $apt->doctor?->user?->name }}
                                        @if($apt->chair) • {{ $apt->chair->name }} @endif
                                        @if($apt->patient_phone) • {{ $apt->patient_phone }} @endif
                                        @if($apt->reason) • {{ $apt->reason }} @endif
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <select wire:change="updateStatus({{ $apt->id }}, $event.target.value)"
                                        class="rounded-xl border text-xs font-semibold py-1.5 px-3 {{ $badgeColor }}">
                                    <option value="pending" @selected($apt->status === 'pending')>{{ __('dental.statuses.pending') }}</option>
                                    <option value="confirmed" @selected($apt->status === 'confirmed')>{{ __('dental.statuses.confirmed') }}</option>
                                    <option value="checked_in" @selected($apt->status === 'checked_in')>{{ __('dental.statuses.checked_in') }}</option>
                                    <option value="completed" @selected($apt->status === 'completed')>{{ __('dental.statuses.completed') }}</option>
                                    <option value="cancelled" @selected($apt->status === 'cancelled')>{{ __('dental.statuses.cancelled') }}</option>
                                    <option value="no_show" @selected($apt->status === 'no_show')>{{ __('dental.statuses.no_show') }}</option>
                                </select>

                                <button type="button" wire:click="openEditModal({{ $apt->id }})"
                                        class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                                    {{ __('dental.appointments.reschedule') }}
                                </button>

                                @if(!$apt->patient_id && \App\Support\DentalPermissions::can(auth()->user(), 'patients'))
                                    <button type="button" wire:click="convertGuestToPatient({{ $apt->id }})"
                                            class="px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-semibold">
                                        {{ __('dental.appointments.register_patient') }}
                                    </button>
                                @endif

                                @if(!in_array($apt->status, ['checked_in', 'completed', 'cancelled', 'no_show'], true))
                                    <button type="button" wire:click="updateStatus({{ $apt->id }}, 'checked_in')"
                                            class="px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold">
                                        {{ __('dental.today.mark_in_clinic') }}
                                    </button>
                                @endif

                                @if($item['wa_reminder'])
                                    <a href="{{ $item['wa_reminder'] }}" target="_blank" rel="noopener"
                                       class="px-3 py-1.5 rounded-xl bg-green-600 hover:bg-green-700 text-white text-xs font-semibold">
                                        {{ __('dental.appointments.whatsapp') }}
                                    </a>
                                @endif

                                @if($apt->patient_id && \App\Support\DentalPermissions::can(auth()->user(), 'clinical'))
                                    <a href="{{ route('dental.chart.show', $apt->patient_id) }}"
                                       class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                                        {{ __('dental.today.open_chart') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- Create Appointment Modal --}}
    @if($showCreateModal)
        <div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
            <form wire:submit="createAppointment" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                <h3 class="text-base font-bold text-slate-900">{{ __('dental.appointments.new_appointment') }}</h3>
                @if($errors->any())
                    <div class="rounded-xl bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700">
                        @foreach($errors->all() as $err)
                            <p>{{ $err }}</p>
                        @endforeach
                    </div>
                @endif
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.appointments.patient') }}</label>
                        <input type="text"
                               wire:model.live.debounce.250ms="patientSearch"
                               placeholder="{{ __('dental.appointments.search_patient') }}"
                               class="w-full rounded-xl border-slate-200 text-xs mb-1.5">
                        <select wire:model="newPatientId" class="w-full rounded-xl border-slate-200 text-sm" required>
                            <option value="">—</option>
                            @foreach($patients as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} {{ $p->phone ? '(' . $p->phone . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.appointments.doctor') }}</label>
                        <select wire:model="newDoctorId" class="w-full rounded-xl border-slate-200 text-sm" required>
                            @foreach($doctors as $doc)
                                <option value="{{ $doc->id }}">{{ __('dental.common.dr_prefix') }} {{ $doc->user?->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if(($chairs ?? collect())->isNotEmpty())
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.appointments.chair') }}</label>
                            <select wire:model="newChairId" class="w-full rounded-xl border-slate-200 text-sm">
                                <option value="">{{ __('dental.appointments.no_chair') }}</option>
                                @foreach($chairs as $chairOption)
                                    <option value="{{ $chairOption->id }}">{{ $chairOption->name }}@if($chairOption->code) ({{ $chairOption->code }})@endif</option>
                                @endforeach
                            </select>
                            @error('newChairId') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.appointments.time') }}</label>
                            <input type="time" wire:model="newTime" class="w-full rounded-xl border-slate-200 text-sm" required>
                            @error('newTime') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.appointments.duration') }}</label>
                            <input type="number" min="10" max="240" step="5" wire:model="newDuration" class="w-full rounded-xl border-slate-200 text-sm" required>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.appointments.reason') }}</label>
                        <input type="text" wire:model="newReason" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showCreateModal', false)"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium text-slate-700">
                        {{ __('dental.common.cancel') }}
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold">
                        {{ __('dental.appointments.create') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Edit / Reschedule Appointment Modal --}}
    @if($editingAppointmentId)
        <div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
            <form wire:submit="updateAppointment" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                <h3 class="text-base font-bold text-slate-900">{{ __('dental.appointments.edit_appointment') }}</h3>
                @if($errors->any())
                    <div class="rounded-xl bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700">
                        @foreach($errors->all() as $err)
                            <p>{{ $err }}</p>
                        @endforeach
                    </div>
                @endif
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.appointments.doctor') }}</label>
                        <select wire:model="editDoctorId" class="w-full rounded-xl border-slate-200 text-sm" required>
                            @foreach($doctors as $doc)
                                <option value="{{ $doc->id }}">{{ __('dental.common.dr_prefix') }} {{ $doc->user?->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if(($chairs ?? collect())->isNotEmpty())
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.appointments.chair') }}</label>
                            <select wire:model="editChairId" class="w-full rounded-xl border-slate-200 text-sm">
                                <option value="">{{ __('dental.appointments.no_chair') }}</option>
                                @foreach($chairs as $chairOption)
                                    <option value="{{ $chairOption->id }}">{{ $chairOption->name }}@if($chairOption->code) ({{ $chairOption->code }})@endif</option>
                                @endforeach
                            </select>
                            @error('editChairId') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.appointments.date') }}</label>
                            <input type="date" wire:model="editDate" class="w-full rounded-xl border-slate-200 text-sm" required>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.appointments.time') }}</label>
                            <input type="time" wire:model="editTime" class="w-full rounded-xl border-slate-200 text-sm" required>
                            @error('editTime') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.appointments.duration') }}</label>
                        <input type="number" min="10" max="240" step="5" wire:model="editDuration" class="w-full rounded-xl border-slate-200 text-sm" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.appointments.reason') }}</label>
                        <input type="text" wire:model="editReason" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="closeEditModal"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium text-slate-700">
                        {{ __('dental.common.cancel') }}
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold">
                        {{ __('dental.common.save') }}
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
