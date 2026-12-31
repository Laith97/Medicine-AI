<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Models\Dental\DentalProcedure;
use App\Support\DentalClinicContext;
use Illuminate\Http\Request;

class DentalSettingsController extends Controller
{
    public function index(DentalClinicContext $context)
    {
        $clinic = $context->clinic;
        $clinic->seedDefaultDentalProcedures();
        $procedures = DentalProcedure::forClinic($clinic)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('dental.settings.procedures', compact('clinic', 'procedures'));
    }

    public function storeProcedure(Request $request, DentalClinicContext $context)
    {
        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:160'],
            'name_ar' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:64'],
            'cdt_code' => ['nullable', 'string', 'max:16'],
            'default_price' => ['required', 'numeric', 'min:0'],
            'color_code' => ['required', 'string', 'max:16'],
        ]);

        DentalProcedure::create([
            'hospital_id' => $context->clinicId(),
            'name_en' => $validated['name_en'],
            'name_ar' => $validated['name_ar'],
            'category' => $validated['category'] ?: 'general',
            'cdt_code' => ! empty($validated['cdt_code']) ? strtoupper(trim($validated['cdt_code'])) : null,
            'default_price' => round((float) $validated['default_price'], 2),
            'color_code' => $validated['color_code'],
            'is_active' => true,
        ]);

        return back()->with('dental_success', __('dental.settings.saved'));
    }

    public function updateProcedure(Request $request, DentalProcedure $procedure)
    {
        $this->authorize('update', $procedure);

        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:160'],
            'name_ar' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:64'],
            'cdt_code' => ['nullable', 'string', 'max:16'],
            'default_price' => ['required', 'numeric', 'min:0'],
            'color_code' => ['required', 'string', 'max:16'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $procedure->update([
            'name_en' => $validated['name_en'],
            'name_ar' => $validated['name_ar'],
            'category' => $validated['category'] ?: 'general',
            'cdt_code' => ! empty($validated['cdt_code']) ? strtoupper(trim($validated['cdt_code'])) : null,
            'default_price' => round((float) $validated['default_price'], 2),
            'color_code' => $validated['color_code'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('dental_success', __('dental.settings.saved'));
    }

    public function destroyProcedure(DentalProcedure $procedure)
    {
        $this->authorize('delete', $procedure);
        $procedure->delete();

        return back()->with('dental_success', __('dental.settings.deleted'));
    }

    public function updateClinic(Request $request, DentalClinicContext $context)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'google_review_url' => ['nullable', 'url', 'max:500'],
            'whatsapp_phone' => ['nullable', 'string', 'max:32'],
            'currency' => ['required', 'string', 'max:10'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'recall_interval_months' => ['nullable', 'integer', 'min:1', 'max:36'],
            'auto_reminders_enabled' => ['nullable', 'boolean'],
        ]);

        $validated['tax_rate'] = round((float) ($validated['tax_rate'] ?? 0), 2);
        $validated['recall_interval_months'] = max(1, min(36, (int) ($validated['recall_interval_months'] ?? 6)));
        $validated['auto_reminders_enabled'] = $request->boolean('auto_reminders_enabled');

        $context->clinic->update($validated);

        return back()->with('dental_success', __('dental.settings.saved'));
    }
}
