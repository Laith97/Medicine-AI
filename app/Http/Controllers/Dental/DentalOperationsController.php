<?php

namespace App\Http\Controllers\Dental;

use App\Enums\Dental\DentalSterilizationStatus;
use App\Http\Controllers\Controller;
use App\Models\Dental\DentalInventoryItem;
use App\Models\Dental\DentalSterilizationLog;
use App\Support\DentalClinicContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DentalOperationsController extends Controller
{
    public function index(Request $request, DentalClinicContext $context)
    {
        $clinic = $context->clinic;
        $tab = $request->query('tab', 'inventory') === 'sterilization' ? 'sterilization' : 'inventory';
        $search = trim((string) $request->query('q', ''));
        $category = (string) $request->query('category', 'all');
        $alert = (string) $request->query('alert', 'all');

        $allItemsBase = DentalInventoryItem::forClinic($clinic);
        $inventoryValueRow = (clone $allItemsBase)->selectRaw('COALESCE(SUM(quantity * unit_cost), 0) as total_value')->first();
        $inventoryKpis = [
            'total_items' => (clone $allItemsBase)->count(),
            'low_stock_count' => (clone $allItemsBase)->whereColumn('quantity', '<=', 'reorder_level')->count(),
            'expiring_count' => (clone $allItemsBase)->whereNotNull('expires_at')->whereDate('expires_at', '<=', now()->addDays(30)->toDateString())->count(),
            'inventory_value' => round((float) ($inventoryValueRow->total_value ?? 0), 2),
        ];

        $items = DentalInventoryItem::forClinic($clinic)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('supplier', 'like', "%{$search}%")
                        ->orWhere('lot_number', 'like', "%{$search}%");
                });
            })
            ->when($category !== 'all' && in_array($category, DentalInventoryItem::CATEGORIES, true), fn ($q) => $q->where('category', $category))
            ->when($alert === 'low_stock', fn ($q) => $q->whereColumn('quantity', '<=', 'reorder_level'))
            ->when($alert === 'expiring', fn ($q) => $q->whereNotNull('expires_at')->whereDate('expires_at', '<=', now()->addDays(30)->toDateString()))
            ->orderBy('name')
            ->paginate(25, ['*'], 'inventory_page')
            ->withQueryString();

        $sterilizationLogs = DentalSterilizationLog::with('operator')
            ->forClinic($clinic)
            ->orderByDesc('sterilized_at')
            ->orderByDesc('id')
            ->paginate(25, ['*'], 'sterilization_page')
            ->withQueryString();

        $sterilizationKpis = [
            'cycles_today' => DentalSterilizationLog::forClinic($clinic)->whereDate('sterilized_at', today()->toDateString())->count(),
            'failed_30d' => DentalSterilizationLog::forClinic($clinic)
                ->whereIn('status', ['failed', 'quarantined'])
                ->where('sterilized_at', '>=', now()->subDays(30))
                ->count(),
            'pending_bio' => DentalSterilizationLog::forClinic($clinic)
                ->where('biological_indicator', 'pending')
                ->count(),
        ];

        return view('dental.operations.index', compact(
            'tab',
            'search',
            'category',
            'alert',
            'items',
            'inventoryKpis',
            'sterilizationLogs',
            'sterilizationKpis'
        ));
    }

    public function storeItem(Request $request, DentalClinicContext $context): RedirectResponse
    {
        $validated = $request->validate($this->inventoryRules());

        DentalInventoryItem::create(array_merge(
            $this->inventoryPayload($validated),
            ['hospital_id' => $context->clinicId()]
        ));

        return redirect()
            ->route('dental.operations.index', ['tab' => 'inventory'])
            ->with('dental_success', __('dental.settings.saved'));
    }

    public function updateItem(Request $request, DentalInventoryItem $item, DentalClinicContext $context): RedirectResponse
    {
        $this->authorize('update', $item);

        $validated = $request->validate($this->inventoryRules());

        $item->fill($this->inventoryPayload($validated))->save();

        return redirect()
            ->route('dental.operations.index', ['tab' => 'inventory'])
            ->with('dental_success', __('dental.settings.saved'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function inventoryRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:180'],
            'sku' => ['nullable', 'string', 'max:64'],
            'category' => ['required', Rule::in(DentalInventoryItem::CATEGORIES)],
            'unit' => ['required', Rule::in(DentalInventoryItem::UNITS)],
            'quantity' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['required', 'numeric', 'min:0'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'supplier' => ['nullable', 'string', 'max:160'],
            'lot_number' => ['nullable', 'string', 'max:80'],
            'expires_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function inventoryPayload(array $validated): array
    {
        return array_merge($validated, [
            'unit_cost' => round((float) ($validated['unit_cost'] ?? 0), 2),
            'updated_by' => Auth::id(),
        ]);
    }

    public function adjustStock(Request $request, DentalInventoryItem $item, DentalClinicContext $context): RedirectResponse
    {
        $this->authorize('update', $item);

        $validated = $request->validate([
            'delta' => ['required', 'numeric', 'between:-10000,10000'],
        ]);

        $newQty = max(0.0, round((float) $item->quantity + (float) $validated['delta'], 2));
        $item->forceFill([
            'quantity' => $newQty,
            'updated_by' => Auth::id(),
        ])->save();

        return redirect()
            ->route('dental.operations.index', ['tab' => 'inventory'])
            ->with('dental_success', __('dental.settings.saved'));
    }

    public function destroyItem(DentalInventoryItem $item): RedirectResponse
    {
        $this->authorize('delete', $item);
        $item->delete();

        return redirect()
            ->route('dental.operations.index', ['tab' => 'inventory'])
            ->with('dental_success', __('dental.settings.deleted'));
    }

    public function storeSterilization(Request $request, DentalClinicContext $context): RedirectResponse
    {
        $validated = $request->validate([
            'autoclave_name' => ['required', 'string', 'max:120'],
            'cycle_number' => ['required', 'string', 'max:64'],
            'cycle_type' => ['required', Rule::in(DentalSterilizationLog::CYCLE_TYPES)],
            'temperature_c' => ['required', 'numeric', 'min:100', 'max:160'],
            'pressure_bar' => ['required', 'numeric', 'min:0', 'max:5'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:180'],
            'chemical_indicator' => ['required', Rule::in(DentalSterilizationLog::INDICATOR_RESULTS)],
            'biological_indicator' => ['required', Rule::in(DentalSterilizationLog::BIO_RESULTS)],
            'load_contents' => ['required', 'string', 'max:2000'],
            'sterilized_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $status = ($validated['chemical_indicator'] === 'fail' || $validated['biological_indicator'] === 'fail')
            ? DentalSterilizationStatus::Failed->value
            : DentalSterilizationStatus::Passed->value;

        DentalSterilizationLog::create(array_merge($validated, [
            'hospital_id' => $context->clinicId(),
            'status' => $status,
            'operator_id' => Auth::id(),
            'sterilized_at' => ! empty($validated['sterilized_at']) ? Carbon::parse($validated['sterilized_at']) : now(),
        ]));

        return redirect()
            ->route('dental.operations.index', ['tab' => 'sterilization'])
            ->with('dental_success', __('dental.settings.saved'));
    }

    public function updateBioIndicator(Request $request, DentalSterilizationLog $log): RedirectResponse
    {
        $this->authorize('update', $log);

        $validated = $request->validate([
            'biological_indicator' => ['required', Rule::in(DentalSterilizationLog::BIO_RESULTS)],
        ]);

        $newStatus = $log->status;
        if ($validated['biological_indicator'] === 'fail') {
            $newStatus = DentalSterilizationStatus::Quarantined->value;
        } elseif ($validated['biological_indicator'] === 'pass' && $log->chemical_indicator === 'pass') {
            $newStatus = DentalSterilizationStatus::Passed->value;
        }

        $log->forceFill([
            'biological_indicator' => $validated['biological_indicator'],
            'status' => $newStatus,
        ])->save();

        return redirect()
            ->route('dental.operations.index', ['tab' => 'sterilization'])
            ->with('dental_success', __('dental.settings.saved'));
    }

    public function sterilizationPdf(Request $request, DentalClinicContext $context)
    {
        $from = $request->filled('from') ? Carbon::parse($request->query('from'))->startOfDay() : now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->query('to'))->endOfDay() : now()->endOfDay();

        $logs = DentalSterilizationLog::with('operator')
            ->forClinic($context->clinic)
            ->where('sterilized_at', '>=', $from)
            ->where('sterilized_at', '<=', $to)
            ->orderByDesc('sterilized_at')
            ->get();

        $pdf = Pdf::loadView('dental.pdf.sterilization-log', [
            'clinic' => $context->clinic,
            'logs' => $logs,
            'from' => $from,
            'to' => $to,
            'locale' => app()->getLocale(),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('sterilization-log-'.$from->toDateString().'.pdf');
    }
}
