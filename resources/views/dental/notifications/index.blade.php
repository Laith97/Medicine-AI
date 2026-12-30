@extends('layouts.dental')

@section('title', __('dental.notifications.title'))
@section('header', __('dental.notifications.title'))

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <a href="{{ route('dental.notifications.index') }}"
               class="px-3.5 py-2 rounded-xl text-xs font-semibold {{ $filter === 'all' ? 'bg-primary-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                {{ __('dental.notifications.all') }}
            </a>
            <a href="{{ route('dental.notifications.index', ['filter' => 'unread']) }}"
               class="px-3.5 py-2 rounded-xl text-xs font-semibold {{ $filter === 'unread' ? 'bg-primary-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                {{ __('dental.notifications.unread') }}
                @if($unreadCount > 0)
                    <span class="ms-1 px-1.5 py-0.5 rounded-full bg-rose-500 text-white text-[10px] font-bold">{{ $unreadCount }}</span>
                @endif
            </a>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('dental.notifications.preferences') }}"
               class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
                {{ __('dental.notifications.preferences') }}
            </a>
            @if($unreadCount > 0)
                <form method="POST" action="{{ route('dental.notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                        {{ __('dental.notifications.mark_all_read') }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        @if($notifications->isEmpty())
            <div class="px-5 py-14 text-center">
                <p class="text-sm font-semibold text-slate-500">{{ __('dental.notifications.empty_title') }}</p>
                <p class="text-xs text-slate-400 mt-1">{{ __('dental.notifications.empty_subtitle') }}</p>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($notifications as $notification)
                    @php
                        $data = is_array($notification->data) ? $notification->data : (json_decode($notification->data, true) ?: []);
                        $title = $data['title'] ?? $data['subject'] ?? __('dental.notifications.default_title');
                        $message = $data['message'] ?? $data['body'] ?? '';
                        $isUnread = $notification->read_at === null;
                    @endphp
                    <div class="px-5 py-4 flex items-start gap-3 {{ $isUnread ? 'bg-primary-50/40' : '' }}">
                        <span class="mt-1 w-2 h-2 rounded-full shrink-0 {{ $isUnread ? 'bg-primary-600' : 'bg-slate-300' }}"></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-bold text-slate-900">{{ $title }}</p>
                                @if($isUnread)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-primary-100 text-primary-700">{{ __('dental.notifications.new') }}</span>
                                @endif
                                <span class="text-[11px] text-slate-400">{{ $notification->created_at?->diffForHumans() }}</span>
                            </div>
                            @if($message)
                                <p class="text-xs text-slate-600 mt-1 whitespace-pre-line">{{ $message }}</p>
                            @endif
                        </div>
                        @if($isUnread)
                            <form method="POST" action="{{ route('dental.notifications.read', $notification->id) }}">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-[11px] font-semibold text-slate-600 shrink-0">
                                    {{ __('dental.notifications.mark_read') }}
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
            @if($notifications->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">
                    {{ $notifications->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
