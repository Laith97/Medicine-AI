@extends('layouts.dental')

@section('title', __('dental.notes.title'))
@section('header', __('dental.notes.title'))

@section('content')
<div class="space-y-6">
    {{-- New Clinical Note --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <h2 class="text-sm font-bold text-slate-900">{{ __('dental.notes.new_note') }}</h2>
        <form method="POST" action="{{ route('dental.notes.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            @csrf
            <div class="sm:col-span-4">
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.notes.title_label') }}</label>
                <input type="text" name="title" value="{{ old('title') }}" required placeholder="{{ __('dental.notes.title_placeholder') }}" class="w-full rounded-xl border-slate-200 text-sm">
            </div>
            <div class="sm:col-span-4">
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.notes.patient') }}</label>
                <select name="patient_id" class="w-full rounded-xl border-slate-200 text-sm">
                    <option value="">{{ __('dental.notes.general_note') }}</option>
                    @foreach($patients as $patient)
                        <option value="{{ $patient->id }}" {{ (int) old('patient_id') === (int) $patient->id ? 'selected' : '' }}>{{ $patient->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-4">
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.notes.category') }}</label>
                <select name="category" class="w-full rounded-xl border-slate-200 text-sm">
                    @foreach(['general', 'clinical', 'treatment', 'follow_up', 'administrative'] as $category)
                        <option value="{{ $category }}" {{ old('category', 'general') === $category ? 'selected' : '' }}>
                            {{ __('dental.notes.categories.' . $category) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-12">
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('dental.notes.note_text') }}</label>
                <textarea name="note_text" rows="3" required placeholder="{{ __('dental.notes.note_placeholder') }}" class="w-full rounded-xl border-slate-200 text-sm">{{ old('note_text') }}</textarea>
            </div>
            <div class="sm:col-span-12 flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                <input type="file" id="note-audio" accept="audio/*" class="text-xs text-slate-600">
                <button type="button" id="note-dictate" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                    {{ __('dental.notes.dictate') }}
                </button>
                <span id="note-dictate-status" class="text-xs text-slate-500"></span>
            </div>
            <div class="sm:col-span-12 flex flex-wrap items-center gap-5">
                <label class="flex items-center gap-2 text-xs font-semibold text-slate-600 cursor-pointer">
                    <input type="hidden" name="is_private" value="0">
                    <input type="checkbox" name="is_private" value="1" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500" {{ old('is_private') ? 'checked' : '' }}>
                    {{ __('dental.notes.private') }}
                </label>
                <label class="flex items-center gap-2 text-xs font-semibold text-slate-600 cursor-pointer">
                    <input type="hidden" name="follow_up_required" value="0">
                    <input type="checkbox" name="follow_up_required" value="1" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500" {{ old('follow_up_required') ? 'checked' : '' }}>
                    {{ __('dental.notes.follow_up_required') }}
                </label>
                <input type="date" name="follow_up_date" value="{{ old('follow_up_date') }}" class="rounded-xl border-slate-200 text-xs" aria-label="{{ __('dental.notes.follow_up_date') }}">
                <button type="submit" class="ms-auto px-5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold">
                    {{ __('dental.notes.add') }}
                </button>
            </div>
        </form>
    </div>

    {{-- Notes List --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">{{ __('dental.notes.list_title') }}</h2>
            <span class="text-xs text-slate-500">{{ $notes->total() }}</span>
        </div>

        @if($notes->isEmpty())
            <div class="px-5 py-14 text-center text-sm text-slate-400">{{ __('dental.notes.empty') }}</div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($notes as $note)
                    <div class="px-5 py-4 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-bold text-slate-900">{{ $note->title ?: __('dental.notes.untitled') }}</p>
                            @if($note->patient)
                                <a href="{{ route('dental.patients.show', $note->patient) }}" class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-primary-50 text-primary-700 hover:bg-primary-100">
                                    {{ $note->patient->name }}
                                </a>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600">{{ __('dental.notes.general_note') }}</span>
                            @endif
                            @if($note->is_private)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800">{{ __('dental.notes.private') }}</span>
                            @endif
                            @if($note->follow_up_required)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-700">
                                    {{ __('dental.notes.follow_up') }}: {{ $note->follow_up_date?->format('Y-m-d') }}
                                </span>
                            @endif
                            <span class="text-[11px] text-slate-400">
                                {{ __('dental.common.dr_prefix') }} {{ $note->doctor->name ?? '—' }} · {{ $note->created_at?->format('Y-m-d H:i') }}
                            </span>
                        </div>
                        <p class="text-sm text-slate-700 whitespace-pre-line">{{ $note->note_text }}</p>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <details class="flex-1 min-w-[220px]">
                                <summary class="inline-flex cursor-pointer px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700">
                                    {{ __('dental.common.edit') }}
                                </summary>
                                <form method="POST" action="{{ route('dental.notes.update', $note) }}" class="mt-2 grid grid-cols-1 sm:grid-cols-12 gap-2 bg-slate-50 rounded-xl p-3">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="title" value="{{ $note->title }}" required class="sm:col-span-5 rounded-lg border-slate-200 text-xs">
                                    <select name="patient_id" class="sm:col-span-4 rounded-lg border-slate-200 text-xs">
                                        <option value="">{{ __('dental.notes.general_note') }}</option>
                                        @foreach($patients as $patient)
                                            <option value="{{ $patient->id }}" {{ (int) $note->patient_id === (int) $patient->id ? 'selected' : '' }}>{{ $patient->name }}</option>
                                        @endforeach
                                    </select>
                                    <select name="category" class="sm:col-span-3 rounded-lg border-slate-200 text-xs">
                                        @foreach(['general', 'clinical', 'treatment', 'follow_up', 'administrative'] as $category)
                                            <option value="{{ $category }}" {{ $note->category === $category ? 'selected' : '' }}>{{ __('dental.notes.categories.' . $category) }}</option>
                                        @endforeach
                                    </select>
                                    <textarea name="note_text" rows="2" required class="sm:col-span-12 rounded-lg border-slate-200 text-xs">{{ $note->note_text }}</textarea>
                                    <label class="sm:col-span-3 flex items-center gap-1.5 text-xs text-slate-600">
                                        <input type="hidden" name="is_private" value="0">
                                        <input type="checkbox" name="is_private" value="1" class="rounded border-slate-300 text-primary-600" {{ $note->is_private ? 'checked' : '' }}>
                                        {{ __('dental.notes.private') }}
                                    </label>
                                    <label class="sm:col-span-3 flex items-center gap-1.5 text-xs text-slate-600">
                                        <input type="hidden" name="follow_up_required" value="0">
                                        <input type="checkbox" name="follow_up_required" value="1" class="rounded border-slate-300 text-primary-600" {{ $note->follow_up_required ? 'checked' : '' }}>
                                        {{ __('dental.notes.follow_up_required') }}
                                    </label>
                                    <input type="date" name="follow_up_date" value="{{ $note->follow_up_date?->format('Y-m-d') }}" class="sm:col-span-3 rounded-lg border-slate-200 text-xs">
                                    <button type="submit" class="sm:col-span-3 px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold">
                                        {{ __('dental.common.save') }}
                                    </button>
                                </form>
                            </details>

                            <form method="POST" action="{{ route('dental.notes.destroy', $note) }}" onsubmit="return confirm('{{ __('dental.notes.delete_confirm') }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold">
                                    {{ __('dental.common.delete') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
            @if($notes->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">{{ $notes->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const input = document.getElementById('note-audio');
    const button = document.getElementById('note-dictate');
    const status = document.getElementById('note-dictate-status');
    const textarea = document.querySelector('textarea[name="note_text"]');
    if (! input || ! button || ! textarea) {
        return;
    }

    const dictatingLabel = @json(__('dental.notes.dictating'));
    const failedLabel = @json(__('dental.notes.dictation_failed'));

    button.addEventListener('click', async function () {
        if (! input.files || ! input.files.length) {
            status.textContent = failedLabel;
            return;
        }

        const formData = new FormData();
        formData.append('audio', input.files[0]);
        formData.append('language', 'auto');

        button.disabled = true;
        status.textContent = dictatingLabel;

        try {
            const response = await fetch(@json(route('dental.notes.transcribe')), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: formData,
            });
            const data = await response.json().catch(function () { return {}; });

            if (response.ok) {
                const transcript = data.transcript || '';
                textarea.value = textarea.value.trim() !== ''
                    ? textarea.value.replace(/\s+$/, '') + '\n' + transcript
                    : transcript;
                status.textContent = '';
            } else {
                status.textContent = data.message || failedLabel;
            }
        } catch (error) {
            status.textContent = failedLabel;
        } finally {
            button.disabled = false;
        }
    });
})();
</script>
@endpush
