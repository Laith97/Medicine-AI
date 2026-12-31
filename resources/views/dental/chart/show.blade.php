@extends('layouts.dental')

@section('title', __('dental.chart.title') . ' — ' . $patient->name)
@section('header', __('dental.chart.title') . ' — ' . $patient->name)

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <a href="{{ route('dental.patients.show', $patient) }}"
               class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
                ← {{ __('dental.patients.open_profile') }}
            </a>
            <a href="{{ route('dental.perio.index', $patient) }}"
               class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
                {{ __('dental.perio.title') }}
            </a>
            <a href="{{ route('dental.specialty-sheets.index', $patient) }}"
               class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
                {{ __('dental.specialty_sheets.title') }}
            </a>
            <a href="{{ route('dental.procedures.index') }}"
               class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
                {{ __('dental.nav.settings') }}
            </a>
        </div>

        <div class="relative w-full sm:w-72" id="dental-chart-patient-switcher" data-search-url="{{ route('dental.patients.search') }}">
            <input type="text"
                   id="dental-chart-patient-search"
                   autocomplete="off"
                   placeholder="{{ __('dental.appointments.search_patient') }}"
                   value=""
                   class="w-full rounded-xl border-slate-200 bg-white text-xs font-medium py-1.5 px-3">
            <div id="dental-chart-patient-results"
                 class="hidden absolute end-0 mt-1 w-full rounded-xl bg-white border border-slate-200 shadow-lg z-40 max-h-64 overflow-y-auto divide-y divide-slate-100"></div>
        </div>
    </div>

    @if(!empty($initialState['patient']['medical_red_flags']))
        <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-2.5 text-xs text-amber-900 flex flex-wrap items-center gap-2">
            <span class="font-bold">⚠ {{ __('dental.medical_intake.alert_banner') }}:</span>
            @foreach($initialState['patient']['medical_red_flags'] as $flag)
                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 font-semibold">
                    {{ __('dental.medical_intake.conditions.' . $flag) }}
                </span>
            @endforeach
        </div>
    @endif

    <script type="application/json" id="dental-chart-initial-state">
        @json(['initialState' => $initialState])
    </script>
    <div data-dental-component="fdi-chart" data-props-id="dental-chart-initial-state"></div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const wrap = document.getElementById('dental-chart-patient-switcher');
    const input = document.getElementById('dental-chart-patient-search');
    const results = document.getElementById('dental-chart-patient-results');
    if (!wrap || !input || !results) return;

    const searchUrl = wrap.dataset.searchUrl;
    let timer = null;
    let controller = null;

    const hide = () => results.classList.add('hidden');

    const render = (items) => {
        results.innerHTML = '';
        if (!items || !items.length) {
            hide();
            return;
        }
        items.forEach((p) => {
            const link = document.createElement('a');
            link.href = p.chart_url;
            link.className = 'block px-3 py-2 hover:bg-primary-50 transition';
            const name = document.createElement('div');
            name.className = 'text-xs font-bold text-slate-900 truncate';
            name.textContent = p.name;
            link.appendChild(name);
            if (p.phone) {
                const phone = document.createElement('div');
                phone.className = 'text-[11px] text-slate-500';
                phone.textContent = p.phone;
                link.appendChild(phone);
            }
            results.appendChild(link);
        });
        results.classList.remove('hidden');
    };

    const runSearch = () => {
        const q = input.value.trim();
        if (controller) controller.abort();
        controller = new AbortController();
        fetch(`${searchUrl}?q=${encodeURIComponent(q)}`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then((res) => (res.ok ? res.json() : { patients: [] }))
            .then((data) => render(data.patients || []))
            .catch(() => {});
    };

    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(runSearch, 200);
    });
    input.addEventListener('focus', () => {
        if (!results.children.length) runSearch();
        else results.classList.remove('hidden');
    });
    document.addEventListener('click', (e) => {
        if (!wrap.contains(e.target)) hide();
    });
})();
</script>
@endpush
