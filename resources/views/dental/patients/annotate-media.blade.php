@extends('layouts.dental')

@section('title', __('dental.media_annotate.title') . ' — ' . $patient->name)
@section('header', __('dental.media_annotate.title') . ' — ' . ($media->title ?: $media->media_type))

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('dental.patients.show', $patient) }}" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
            ← {{ __('dental.patients.open_profile') }}
        </a>
        <div class="flex flex-wrap items-center gap-2">
            <label class="text-xs font-semibold text-slate-600">{{ __('dental.chart.tooth') }} (FDI):</label>
            <input type="number" id="ann-tooth-number" value="{{ $media->tooth_number }}" placeholder="16" class="w-20 rounded-xl border-slate-200 text-xs py-1.5">
            <label class="text-xs font-semibold text-slate-600">{{ __('dental.media_annotate.mm_per_px') }}:</label>
            <input type="number" step="0.0001" min="0.0001" id="ann-calibration" value="{{ $media->calibration_mm_per_px }}" placeholder="0.05" class="w-24 rounded-xl border-slate-200 text-xs py-1.5">
            <label class="text-xs font-semibold text-slate-600">{{ __('dental.media_annotate.visit') }}:</label>
            <select id="ann-appointment" class="rounded-xl border-slate-200 text-xs py-1.5">
                <option value="">{{ __('dental.media_annotate.no_visit') }}</option>
                @foreach($patientAppointments ?? [] as $apt)
                    <option value="{{ $apt->id }}" @selected((int) $media->appointment_id === (int) $apt->id)>{{ $apt->appointment_date?->format('Y-m-d H:i') }}</option>
                @endforeach
            </select>
            <button type="button" id="ann-save-btn" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold shadow-sm">
                {{ __('dental.media_annotate.save') }}
            </button>
        </div>
    </div>

    <div id="ann-toast" class="hidden rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-2 text-xs font-semibold">
        {{ __('dental.settings.saved') }}
    </div>

    {{-- Toolbar --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach(['arrow', 'circle', 'ruler', 'text'] as $tool)
                <button type="button" data-tool="{{ $tool }}" class="ann-tool-btn px-3 py-1.5 rounded-lg border text-xs font-semibold {{ $tool === 'arrow' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                    {{ __('dental.media_annotate.tool_' . $tool) }}
                </button>
            @endforeach
            <input type="color" id="ann-color" value="#DE6262" class="h-8 w-10 rounded-lg border border-slate-200 p-0.5 ms-1">
            <button type="button" id="ann-undo-btn" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-700">
                {{ __('dental.media_annotate.undo') }}
            </button>
            <button type="button" id="ann-clear-btn" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-xs font-semibold text-rose-700">
                {{ __('dental.media_annotate.clear') }}
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
            <label class="flex items-center gap-1.5">
                <span>{{ __('dental.media_annotate.brightness') }}</span>
                <input type="range" id="ann-brightness" min="40" max="200" value="100" class="w-20">
            </label>
            <label class="flex items-center gap-1.5">
                <span>{{ __('dental.media_annotate.contrast') }}</span>
                <input type="range" id="ann-contrast" min="50" max="250" value="100" class="w-20">
            </label>
            <label class="flex items-center gap-1.5 font-semibold">
                <input type="checkbox" id="ann-invert" class="rounded border-slate-300 text-primary-600">
                <span>{{ __('dental.media_annotate.invert') }}</span>
            </label>
        </div>
    </div>

    {{-- Canvas Stage --}}
    <div class="bg-slate-900 rounded-2xl p-4 flex items-center justify-center overflow-auto">
        <canvas id="ann-canvas" class="max-w-full rounded-lg cursor-crosshair shadow-2xl"></canvas>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const canvas = document.getElementById('ann-canvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const saveUrl = @json(route('dental.patients.media.annotations.save', [$patient, $media]));
    const imageUrl = @json($media->url);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const labelPrompt = @json(__('dental.media_annotate.label_prompt'));
    const saveFailedMsg = @json(__('dental.media_annotate.save_failed'));

    let annotations = @json($media->annotations ?? []);
    let activeTool = 'arrow';
    let isDrawing = false;
    let startPt = null;
    let previewPt = null;

    const img = new Image();
    img.crossOrigin = 'anonymous';
    img.onload = () => {
        canvas.width = img.naturalWidth || 800;
        canvas.height = img.naturalHeight || 600;
        render();
    };
    img.src = imageUrl;

    const getCalibration = () => {
        const val = parseFloat(document.getElementById('ann-calibration')?.value || '');
        return isNaN(val) || val <= 0 ? null : val;
    };

    const getColor = () => document.getElementById('ann-color')?.value || '#DE6262';

    const getFilterCss = () => {
        const b = document.getElementById('ann-brightness')?.value || 100;
        const c = document.getElementById('ann-contrast')?.value || 100;
        const inv = document.getElementById('ann-invert')?.checked ? 100 : 0;
        return `brightness(${b}%) contrast(${c}%) invert(${inv}%)`;
    };

    const canvasCoords = (e) => {
        const rect = canvas.getBoundingClientRect();
        return {
            x: Math.round(((e.clientX - rect.left) / rect.width) * canvas.width),
            y: Math.round(((e.clientY - rect.top) / rect.height) * canvas.height),
        };
    };

    const drawShape = (item) => {
        const color = item.color || '#DE6262';
        ctx.save();
        ctx.strokeStyle = color;
        ctx.fillStyle = color;
        ctx.lineWidth = Math.max(2, canvas.width / 350);
        ctx.font = `bold ${Math.max(14, canvas.width / 45)}px sans-serif`;

        if (item.type === 'circle') {
            const dx = (item.x2 ?? item.x1) - item.x1;
            const dy = (item.y2 ?? item.y1) - item.y1;
            const r = Math.hypot(dx, dy);
            ctx.beginPath();
            ctx.arc(item.x1, item.y1, r, 0, Math.PI * 2);
            ctx.stroke();
        } else if (item.type === 'arrow') {
            const x2 = item.x2 ?? item.x1;
            const y2 = item.y2 ?? item.y1;
            ctx.beginPath();
            ctx.moveTo(item.x1, item.y1);
            ctx.lineTo(x2, y2);
            ctx.stroke();
            const angle = Math.atan2(y2 - item.y1, x2 - item.x1);
            const head = Math.max(10, canvas.width / 55);
            ctx.beginPath();
            ctx.moveTo(x2, y2);
            ctx.lineTo(x2 - head * Math.cos(angle - Math.PI / 6), y2 - head * Math.sin(angle - Math.PI / 6));
            ctx.lineTo(x2 - head * Math.cos(angle + Math.PI / 6), y2 - head * Math.sin(angle + Math.PI / 6));
            ctx.closePath();
            ctx.fill();
        } else if (item.type === 'ruler') {
            const x2 = item.x2 ?? item.x1;
            const y2 = item.y2 ?? item.y1;
            ctx.beginPath();
            ctx.moveTo(item.x1, item.y1);
            ctx.lineTo(x2, y2);
            ctx.stroke();
            const px = Math.hypot(x2 - item.x1, y2 - item.y1);
            const cal = getCalibration();
            const text = cal ? `${(px * cal).toFixed(1)} mm` : `${Math.round(px)} px`;
            ctx.fillStyle = 'rgba(15,23,42,0.85)';
            const mx = (item.x1 + x2) / 2;
            const my = (item.y1 + y2) / 2;
            ctx.fillRect(mx - 4, my - 22, ctx.measureText(text).width + 10, 26);
            ctx.fillStyle = '#fef08a';
            ctx.fillText(text, mx + 1, my - 3);
        } else if (item.type === 'text' && item.label) {
            ctx.fillStyle = 'rgba(15,23,42,0.8)';
            ctx.fillRect(item.x1 - 4, item.y1 - 22, ctx.measureText(item.label).width + 10, 26);
            ctx.fillStyle = color;
            ctx.fillText(item.label, item.x1 + 1, item.y1 - 3);
        }
        ctx.restore();
    };

    const render = () => {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.save();
        ctx.filter = getFilterCss();
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
        ctx.restore();
        annotations.forEach(drawShape);
        if (isDrawing && startPt && previewPt) {
            drawShape({ type: activeTool, x1: startPt.x, y1: startPt.y, x2: previewPt.x, y2: previewPt.y, color: getColor() });
        }
    };

    document.querySelectorAll('.ann-tool-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            activeTool = btn.dataset.tool;
            document.querySelectorAll('.ann-tool-btn').forEach((b) => {
                b.className = 'ann-tool-btn px-3 py-1.5 rounded-lg border text-xs font-semibold ' +
                    (b.dataset.tool === activeTool ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50');
            });
        });
    });

    ['ann-brightness', 'ann-contrast', 'ann-invert', 'ann-calibration'].forEach((id) => {
        document.getElementById(id)?.addEventListener('input', render);
    });

    canvas.addEventListener('pointerdown', (e) => {
        const pt = canvasCoords(e);
        if (activeTool === 'text') {
            const label = window.prompt(labelPrompt);
            if (label && label.trim()) {
                annotations.push({ type: 'text', x1: pt.x, y1: pt.y, x2: pt.x, y2: pt.y, label: label.trim(), color: getColor() });
                render();
            }
            return;
        }
        isDrawing = true;
        startPt = pt;
        previewPt = pt;
    });

    canvas.addEventListener('pointermove', (e) => {
        if (!isDrawing) return;
        previewPt = canvasCoords(e);
        render();
    });

    canvas.addEventListener('pointerup', () => {
        if (!isDrawing || !startPt || !previewPt) return;
        isDrawing = false;
        if (Math.hypot(previewPt.x - startPt.x, previewPt.y - startPt.y) > 4) {
            annotations.push({ type: activeTool, x1: startPt.x, y1: startPt.y, x2: previewPt.x, y2: previewPt.y, color: getColor() });
        }
        startPt = null;
        previewPt = null;
        render();
    });

    document.getElementById('ann-undo-btn')?.addEventListener('click', () => { annotations.pop(); render(); });
    document.getElementById('ann-clear-btn')?.addEventListener('click', () => { annotations = []; render(); });

    document.getElementById('ann-save-btn')?.addEventListener('click', () => {
        const toothVal = document.getElementById('ann-tooth-number')?.value || '';
        const calVal = document.getElementById('ann-calibration')?.value || '';
        const aptVal = document.getElementById('ann-appointment')?.value || '';
        fetch(saveUrl, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
            body: JSON.stringify({
                tooth_number: toothVal !== '' ? parseInt(toothVal, 10) : null,
                appointment_id: aptVal !== '' ? parseInt(aptVal, 10) : null,
                calibration_mm_per_px: calVal !== '' ? parseFloat(calVal) : null,
                annotations,
            }),
        }).then((res) => {
            if (!res.ok) throw new Error('Save failed');
            const toast = document.getElementById('ann-toast');
            if (toast) {
                toast.classList.remove('hidden');
                setTimeout(() => toast.classList.add('hidden'), 2500);
            }
        }).catch(() => alert(saveFailedMsg));
    });
})();
</script>
@endpush
