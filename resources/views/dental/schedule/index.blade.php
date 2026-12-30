@extends('layouts.dental')

@section('title', __('dental.schedule.title'))
@section('header', __('dental.schedule.title'))

@section('content')
@php
    $canManageSchedule = \App\Support\DentalPermissions::can(auth()->user(), 'schedule.manage');
    $dayLabels = [
        'monday' => __('dental.schedule.days.monday'),
        'tuesday' => __('dental.schedule.days.tuesday'),
        'wednesday' => __('dental.schedule.days.wednesday'),
        'thursday' => __('dental.schedule.days.thursday'),
        'friday' => __('dental.schedule.days.friday'),
        'saturday' => __('dental.schedule.days.saturday'),
        'sunday' => __('dental.schedule.days.sunday'),
    ];
@endphp

<div class="space-y-6">
    {{-- Appointment Settings --}}
    @if($canManageSchedule && $actingDoctor)
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">{{ __('dental.schedule.appointment_settings') }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ __('dental.schedule.doctor_label') }}: {{ $actingDoctor->user?->name ?? __('dental.common.dr_prefix') }}
                    </p>
                </div>
                <form method="POST" action="{{ route('dental.appointment-settings.update') }}" class="flex items-center gap-3">
                    @csrf
                    @method('PUT')
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="hidden" name="auto_approve_appointments" value="0">
                        <input type="checkbox" name="auto_approve_appointments" value="1"
                               class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                               {{ $actingDoctor->auto_approve_appointments ? 'checked' : '' }}>
                        {{ __('dental.schedule.auto_approve') }}
                    </label>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold">
                        {{ __('dental.common.save') }}
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- Add Availability Slot --}}
    @if($canManageSchedule)
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <h2 class="text-sm font-bold text-slate-900">{{ __('dental.schedule.add_slot') }}</h2>

        @if($doctors->isEmpty())
            <p class="text-sm text-slate-500">{{ __('dental.schedule.no_doctors') }}</p>
        @else
            <form method="POST" action="{{ route('dental.availability.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                @csrf
                @if($doctors->count() > 1)
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.schedule.doctor_label') }}</label>
                        <select name="doctor_id" class="w-full rounded-xl border-slate-200 text-sm">
                            @foreach($doctors as $doc)
                                <option value="{{ $doc->id }}" {{ (int) old('doctor_id', $actingDoctor?->id) === (int) $doc->id ? 'selected' : '' }}>
                                    {{ __('dental.common.dr_prefix') }} {{ $doc->user?->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.schedule.day') }}</label>
                    <select name="day_of_week" required class="w-full rounded-xl border-slate-200 text-sm">
                        @foreach($days as $day)
                            <option value="{{ $day }}" {{ old('day_of_week') === $day ? 'selected' : '' }}>{{ $dayLabels[$day] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.schedule.start_time') }}</label>
                    <input type="time" name="start_time" value="{{ old('start_time', '09:00') }}" required class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.schedule.end_time') }}</label>
                    <input type="time" name="end_time" value="{{ old('end_time', '17:00') }}" required class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.schedule.duration') }}</label>
                    <input type="number" name="slot_duration" min="10" max="240" value="{{ old('slot_duration', 30) }}" required class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.schedule.max_bookings') }}</label>
                    <input type="number" name="max_bookings_per_slot" min="1" max="10" value="{{ old('max_bookings_per_slot', 1) }}" required class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div class="sm:col-span-1">
                    <button type="submit" class="w-full px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">
                        +
                    </button>
                </div>
            </form>
        @endif
    </div>
    @endif

    {{-- Weekly Slots --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-sm font-bold text-slate-900">{{ __('dental.schedule.weekly_slots') }}</h2>
        </div>

        @if($slotsByDay->isEmpty())
            <div class="px-5 py-12 text-center text-sm text-slate-400">{{ __('dental.schedule.empty') }}</div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($days as $day)
                    @continue(! $slotsByDay->has($day))
                    <div class="px-5 py-4 space-y-3">
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $dayLabels[$day] }}</p>
                        @foreach($slotsByDay[$day] as $slot)
                            <div class="flex flex-col xl:flex-row xl:items-center gap-2">
                                @if($canManageSchedule)
                                    <form method="POST" action="{{ route('dental.availability.update', $slot) }}" class="flex-1 grid grid-cols-2 sm:grid-cols-12 gap-2 items-center">
                                        @csrf
                                        @method('PUT')
                                        <select name="day_of_week" class="sm:col-span-3 rounded-lg border-slate-200 text-xs">
                                            @foreach($days as $d)
                                                <option value="{{ $d }}" {{ $slot->day_of_week === $d ? 'selected' : '' }}>{{ $dayLabels[$d] }}</option>
                                            @endforeach
                                        </select>
                                        <input type="time" name="start_time" value="{{ \Carbon\Carbon::parse($slot->start_time)->format('H:i') }}" required class="sm:col-span-2 rounded-lg border-slate-200 text-xs">
                                        <input type="time" name="end_time" value="{{ \Carbon\Carbon::parse($slot->end_time)->format('H:i') }}" required class="sm:col-span-2 rounded-lg border-slate-200 text-xs">
                                        <input type="number" name="slot_duration" min="10" max="240" value="{{ $slot->slot_duration }}" required class="sm:col-span-2 rounded-lg border-slate-200 text-xs" title="{{ __('dental.schedule.duration') }}">
                                        <input type="number" name="max_bookings_per_slot" min="1" max="10" value="{{ $slot->max_bookings_per_slot }}" required class="sm:col-span-1 rounded-lg border-slate-200 text-xs" title="{{ __('dental.schedule.max_bookings') }}">
                                        <button type="submit" class="sm:col-span-2 px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold">
                                            {{ __('dental.common.save') }}
                                        </button>
                                    </form>
                                @else
                                    <div class="flex-1 text-xs font-medium text-slate-700">
                                        {{ \Carbon\Carbon::parse($slot->start_time)->format('H:i') }} – {{ \Carbon\Carbon::parse($slot->end_time)->format('H:i') }}
                                        <span class="text-slate-400">({{ $slot->slot_duration }} {{ __('dental.schedule.duration') }})</span>
                                    </div>
                                @endif

                                <div class="flex items-center gap-2">
                                    <span class="text-[11px] text-slate-500 truncate max-w-[150px]">
                                        {{ __('dental.common.dr_prefix') }} {{ $doctorsById[$slot->doctor_id]->user->name ?? '—' }}
                                    </span>
                                    @if($canManageSchedule)
                                        <form method="POST" action="{{ route('dental.availability.toggle', $slot) }}">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold {{ $slot->is_active ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                                {{ $slot->is_active ? __('dental.schedule.active') : __('dental.schedule.inactive') }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('dental.availability.destroy', $slot) }}" onsubmit="return confirm('{{ __('dental.schedule.delete_confirm') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold">
                                                {{ __('dental.common.delete') }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="px-2.5 py-1.5 rounded-lg text-xs font-semibold {{ $slot->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                            {{ $slot->is_active ? __('dental.schedule.active') : __('dental.schedule.inactive') }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
