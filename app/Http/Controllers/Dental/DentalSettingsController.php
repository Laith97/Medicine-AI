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
            'default_price' => ['required', 'numeric', 'min:0'],
            'color_code' => ['required', 'string', 'max:16'],
        ]);

        DentalProcedure::create([
            'hospital_id' => $context->clinicId(),
            'name_en' => $validated['name_en'],
            'name_ar' => $validated['name_ar'],
            'category' => $validated['category'] ?: 'general',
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
            'default_price' => ['required', 'numeric', 'min:0'],
            'color_code' => ['required', 'string', 'max:16'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $procedure->update([
            'name_en' => $validated['name_en'],
            'name_ar' => $validated['name_ar'],
            'category' => $validated['category'] ?: 'general',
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
        ]);

        $context->clinic->update($validated);

        return back()->with('dental_success', __('dental.settings.saved'));
    }
}
