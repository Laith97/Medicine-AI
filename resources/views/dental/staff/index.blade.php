@extends('layouts.dental')

@section('title', __('dental.staff.title'))
@section('header', __('dental.staff.title'))

@section('content')
<div class="space-y-6">
    {{-- Add Staff Member --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <h2 class="text-sm font-bold text-slate-900">{{ __('dental.staff.add') }}</h2>

        <form method="POST" action="{{ route('dental.staff.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            @csrf
            <div class="sm:col-span-3">
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.staff.name') }}</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div class="sm:col-span-3">
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.staff.email') }}</label>
                <input type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.staff.phone') }}</label>
                <input type="text" name="phone" value="{{ old('phone') }}" class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.staff.role') }}</label>
                <select name="sub_user_role" class="w-full rounded-xl border-slate-200 text-sm">
                    @foreach(($roles ?? ['receptionist', 'associate_dentist', 'hygienist', 'dental_assistant']) as $roleKey)
                        <option value="{{ $roleKey }}" {{ old('sub_user_role', 'receptionist') === $roleKey ? 'selected' : '' }}>
                            {{ __('dental.staff.role_' . $roleKey) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.staff.license_number') }}</label>
                <input type="text" name="license_number" value="{{ old('license_number') }}" placeholder="—" class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.schedule.commission_rate') }}</label>
                <input type="number" step="0.01" min="0" max="100" name="commission_rate" value="{{ old('commission_rate', 0) }}" class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div class="sm:col-span-3">
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.staff.password') }}</label>
                <input type="password" name="password" required minlength="8" class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div class="sm:col-span-3">
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.staff.password_confirm') }}</label>
                <input type="password" name="password_confirmation" required minlength="8" class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div class="sm:col-span-6">
                <button type="submit" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold">
                    {{ __('dental.staff.add') }}
                </button>
            </div>
        </form>
    </div>

    {{-- Staff List --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-sm font-bold text-slate-900">{{ __('dental.staff.title') }}</h2>
        </div>

        @if($staff->isEmpty())
            <div class="px-5 py-12 text-center text-sm text-slate-400">{{ __('dental.staff.empty') }}</div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($staff as $member)
                    @php
                        $memberRole = $member->sub_user_role ?: 'receptionist';
                        $roleBadgeClass = match($memberRole) {
                            'associate_dentist' => 'bg-indigo-50 text-indigo-700',
                            'hygienist' => 'bg-emerald-50 text-emerald-700',
                            'dental_assistant' => 'bg-amber-50 text-amber-700',
                            default => 'bg-primary-50 text-primary-700',
                        };
                    @endphp
                    <div class="px-5 py-4 space-y-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-bold text-slate-900">{{ $member->name }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $roleBadgeClass }}">
                                {{ __('dental.staff.role_' . $memberRole) }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $member->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                {{ $member->is_active ? __('dental.staff.active') : __('dental.staff.inactive') }}
                            </span>
                            <span class="text-xs text-slate-500">{{ $member->email }}</span>
                            @if($member->phone)
                                <span class="text-xs text-slate-500">{{ $member->phone }}</span>
                            @endif
                            @if($member->doctor?->license_number)
                                <span class="text-[11px] font-mono text-slate-500 bg-slate-100 px-2 py-0.5 rounded-md">
                                    {{ __('dental.staff.license_number') }}: {{ $member->doctor->license_number }}
                                </span>
                            @endif
                            @if($member->doctor)
                                <span class="text-[11px] text-slate-500 bg-slate-100 px-2 py-0.5 rounded-md">
                                    {{ __('dental.schedule.commission_rate') }}: {{ number_format((float) ($member->doctor->dental_commission_rate ?? 0), 1) }}%
                                </span>
                            @endif
                        </div>

                        <details class="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                            <summary class="cursor-pointer text-xs font-semibold text-slate-700">{{ __('dental.common.edit') }}</summary>
                            <form method="POST" action="{{ route('dental.staff.update', $member) }}" class="mt-3 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                                @csrf
                                @method('PUT')
                                <div class="sm:col-span-3">
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.staff.name') }}</label>
                                    <input type="text" name="name" value="{{ $member->name }}" required class="w-full rounded-xl border-slate-200 text-sm">
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.staff.email') }}</label>
                                    <input type="email" name="email" value="{{ $member->email }}" required class="w-full rounded-xl border-slate-200 text-sm">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.staff.phone') }}</label>
                                    <input type="text" name="phone" value="{{ $member->phone }}" class="w-full rounded-xl border-slate-200 text-sm">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.staff.role') }}</label>
                                    <select name="sub_user_role" class="w-full rounded-xl border-slate-200 text-sm">
                                        @foreach(($roles ?? ['receptionist', 'associate_dentist', 'hygienist', 'dental_assistant']) as $roleKey)
                                            <option value="{{ $roleKey }}" {{ $memberRole === $roleKey ? 'selected' : '' }}>
                                                {{ __('dental.staff.role_' . $roleKey) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.staff.license_number') }}</label>
                                    <input type="text" name="license_number" value="{{ $member->doctor?->license_number }}" class="w-full rounded-xl border-slate-200 text-sm">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.schedule.commission_rate') }}</label>
                                    <input type="number" step="0.01" min="0" max="100" name="commission_rate" value="{{ $member->doctor?->dental_commission_rate ?? 0 }}" class="w-full rounded-xl border-slate-200 text-sm">
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.staff.password') }}</label>
                                    <input type="password" name="password" minlength="8" autocomplete="new-password" class="w-full rounded-xl border-slate-200 text-sm">
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.staff.password_confirm') }}</label>
                                    <input type="password" name="password_confirmation" minlength="8" autocomplete="new-password" class="w-full rounded-xl border-slate-200 text-sm">
                                </div>
                                <div class="sm:col-span-6">
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                                        {{ __('dental.common.save') }}
                                    </button>
                                </div>
                            </form>
                        </details>

                        <div class="flex flex-wrap items-center gap-2">
                            <form method="POST" action="{{ route('dental.staff.toggle', $member) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $member->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-700' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700' }}">
                                    {{ $member->is_active ? __('dental.staff.deactivate') : __('dental.staff.activate') }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('dental.staff.destroy', $member) }}" onsubmit="return confirm('{{ __('dental.staff.delete_confirm') }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold">
                                    {{ __('dental.common.delete') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
