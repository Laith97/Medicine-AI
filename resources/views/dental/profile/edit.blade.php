@extends('layouts.dental')

@section('title', __('dental.profile.title'))
@section('header', __('dental.profile.title'))

@section('content')
<div class="max-w-3xl space-y-6">
    {{-- Account Information --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <div class="flex items-center gap-3">
            <span class="w-11 h-11 rounded-2xl bg-primary-100 text-primary-700 text-sm font-bold flex items-center justify-center">
                {{ mb_substr($user->name ?? 'D', 0, 1) }}
            </span>
            <div class="min-w-0">
                <h2 class="text-sm font-bold text-slate-900">{{ $user->name }}</h2>
                <p class="text-xs text-slate-500">
                    {{ __('dental.profile.role_label') }}: {{ ucfirst(str_replace('_', ' ', $user->role ?? 'user')) }}
                    @if($user->doctor?->specialty)
                        · {{ $user->doctor->specialty->name }}
                    @endif
                    @if($user->hospital)
                        · {{ $user->hospital->name }}
                    @endif
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('dental.profile.update') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @csrf
            @method('PUT')
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.profile.name') }}</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.profile.email') }}</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.profile.phone') }}</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="+9665XXXXXXXX" class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div class="sm:col-span-2 flex justify-end">
                <button type="submit" class="px-5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold">
                    {{ __('dental.common.save') }}
                </button>
            </div>
        </form>
    </div>

    {{-- Password --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <h2 class="text-sm font-bold text-slate-900">{{ __('dental.profile.change_password') }}</h2>
        <form method="POST" action="{{ route('dental.profile.password') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.profile.current_password') }}</label>
                <input type="password" name="current_password" required autocomplete="current-password" class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.profile.new_password') }}</label>
                <input type="password" name="password" required autocomplete="new-password" class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.profile.confirm_password') }}</label>
                <input type="password" name="password_confirmation" required autocomplete="new-password" class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            @if($errors->has('current_password') || $errors->has('password'))
                <p class="sm:col-span-3 text-xs text-rose-600">{{ $errors->first('current_password') ?: $errors->first('password') }}</p>
            @endif
            <div class="sm:col-span-3 flex justify-end">
                <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold">
                    {{ __('dental.profile.update_password') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
