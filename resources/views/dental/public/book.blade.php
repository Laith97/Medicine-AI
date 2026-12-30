<!DOCTYPE html>
<html lang="{{ $dentalLocale ?? 'en' }}" dir="{{ ($isRtl ?? false) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('dental.booking.title') }} — {{ $clinic->name }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/medcura-ai-favicon.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/dental.css'])
</head>
<body class="min-h-screen bg-gradient-to-b from-primary-50 to-slate-50 text-slate-900 p-4 sm:p-8 {{ ($isRtl ?? false) ? 'dental-font-ar' : 'dental-font-en' }}">
@php
    $nextLocale = ($dentalLocale ?? 'en') === 'ar' ? 'en' : 'ar';
    $slotsUrl = route('dental.book.slots', ['clinic_slug' => $clinic->slug]);
@endphp
<div class="max-w-xl mx-auto space-y-6">
    <img src="{{ asset('images/medcura-ai-logo-transparent.png') }}" alt="MedCura AI" class="h-10 w-auto object-contain">
    <div class="flex items-center justify-between gap-3">
        <div>
            <p class="text-xs font-bold text-primary-700 uppercase tracking-wide">{{ $clinic->name }}</p>
            <h1 class="text-2xl font-bold text-slate-900">{{ __('dental.booking.title') }}</h1>
            <p class="text-xs text-slate-500 mt-1">{{ __('dental.booking.subtitle') }}</p>
        </div>
        <form method="POST" action="{{ route('dental.locale') }}">
            @csrf
            <input type="hidden" name="locale" value="{{ $nextLocale }}">
            <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold shrink-0">
                {{ $nextLocale === 'ar' ? 'العربية' : 'EN' }}
            </button>
        </form>
    </div>

    @if(!empty($bookedAppointment))
        <div class="bg-white rounded-2xl border border-emerald-200 shadow-sm p-6 text-center space-y-4">
            <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto text-xl font-bold">✓</div>
            <h2 class="text-lg font-bold text-slate-900">{{ __('dental.booking.success_title') }}</h2>
            <p class="text-sm text-slate-600">
                {{ __('dental.booking.success_body', ['number' => $bookedAppointment['appointment_number']]) }}
            </p>
            <p class="text-xs font-semibold text-slate-500">
                {{ __('dental.common.dr_prefix') }} {{ $bookedAppointment['doctor_name'] }} • {{ $bookedAppointment['date'] }}
            </p>
            <div class="flex flex-wrap justify-center gap-2 pt-2">
                @if($whatsappClinicUrl)
                    <a href="{{ $whatsappClinicUrl }}" target="_blank" rel="noopener"
                       class="px-4 py-2.5 rounded-xl bg-green-600 hover:bg-green-700 text-white text-sm font-semibold">
                        {{ __('dental.booking.whatsapp_clinic') }}
                    </a>
                @endif
                <a href="{{ route('dental.book.show', ['clinic_slug' => $clinic->slug]) }}"
                   class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700">
                    {{ __('dental.booking.book_another') }}
                </a>
            </div>
        </div>
    @else
        @if($errors->any())
            <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('dental.book.store', ['clinic_slug' => $clinic->slug]) }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.booking.select_doctor') }}</label>
                <select id="booking-doctor" name="doctor_id" required class="w-full rounded-xl border-slate-200 text-sm">
                    @foreach($doctors as $doc)
                        <option value="{{ $doc->id }}" @selected(old('doctor_id') == $doc->id)>
                            {{ __('dental.common.dr_prefix') }} {{ $doc->user?->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.booking.select_date') }}</label>
                <input id="booking-date" type="date" min="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}"
                       class="w-full rounded-xl border-slate-200 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.booking.select_time') }}</label>
                <input type="hidden" id="booking-datetime" name="appointment_date" value="{{ old('appointment_date') }}" required>
                <div id="booking-slots" class="grid grid-cols-3 sm:grid-cols-4 gap-2 text-xs"></div>
                <p id="booking-no-slots" class="hidden text-xs text-slate-400 py-2">{{ __('dental.booking.no_slots') }}</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-100">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.booking.your_name') }}</label>
                    <input type="text" name="patient_name" value="{{ old('patient_name') }}" required class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.booking.your_phone') }}</label>
                    <input type="text" name="patient_phone" value="{{ old('patient_phone') }}" required class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.booking.your_email') }}</label>
                    <input type="email" name="patient_email" value="{{ old('patient_email') }}" class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('dental.booking.notes') }}</label>
                    <textarea name="notes" rows="2" class="w-full rounded-xl border-slate-200 text-sm">{{ old('notes') }}</textarea>
                </div>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold shadow-sm transition">
                {{ __('dental.booking.submit') }}
            </button>
        </form>

        <script>
            (function () {
                const docEl = document.getElementById('booking-doctor');
                const dateEl = document.getElementById('booking-date');
                const slotsEl = document.getElementById('booking-slots');
                const emptyEl = document.getElementById('booking-no-slots');
                const hiddenEl = document.getElementById('booking-datetime');

                async function loadSlots() {
                    if (!docEl.value || !dateEl.value) return;
                    slotsEl.innerHTML = '';
                    emptyEl.classList.add('hidden');
                    try {
                        const res = await fetch(`{{ $slotsUrl }}?doctor_id=${encodeURIComponent(docEl.value)}&date=${encodeURIComponent(dateEl.value)}`);
                        const data = await res.json();
                        const slots = data.slots || [];
                        if (!slots.length) {
                            emptyEl.classList.remove('hidden');
                            hiddenEl.value = '';
                            return;
                        }
                        slots.forEach((slot) => {
                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.textContent = slot.start_time;
                            btn.className = 'py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-primary-50 font-semibold text-slate-700 transition';
                            btn.addEventListener('click', () => {
                                slotsEl.querySelectorAll('button').forEach((b) => {
                                    b.classList.remove('bg-primary-600', 'text-white', 'border-primary-600');
                                    b.classList.add('bg-slate-50', 'text-slate-700', 'border-slate-200');
                                });
                                btn.classList.remove('bg-slate-50', 'text-slate-700', 'border-slate-200');
                                btn.classList.add('bg-primary-600', 'text-white', 'border-primary-600');
                                hiddenEl.value = slot.datetime;
                            });
                            slotsEl.appendChild(btn);
                        });
                    } catch {
                        emptyEl.classList.remove('hidden');
                    }
                }

                docEl.addEventListener('change', loadSlots);
                dateEl.addEventListener('change', loadSlots);
                loadSlots();
            })();
        </script>
    @endif
</div>
</body>
</html>
