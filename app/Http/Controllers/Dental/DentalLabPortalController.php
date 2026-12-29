<?php

namespace App\Http\Controllers\Dental;

use App\Enums\Dental\DentalLabOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Dental\DentalLabOrder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DentalLabPortalController extends Controller
{
    public function show(string $public_token)
    {
        $order = DentalLabOrder::with(['hospital', 'doctor.user', 'patient'])
            ->where('public_token', $public_token)
            ->firstOrFail();

        return view('dental.public.lab-track', compact('order'));
    }

    public function updateStatus(Request $request, string $public_token)
    {
        $allowed = array_values(array_diff(DentalLabOrderStatus::values(), [DentalLabOrderStatus::Sent->value]));
        $validated = $request->validate([
            'status' => ['required', Rule::in($allowed)],
        ]);

        $order = DentalLabOrder::where('public_token', $public_token)->firstOrFail();
        $order->forceFill([
            'status' => $validated['status'],
            'status_updated_at' => now(),
        ])->save();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'status' => $order->status,
                'status_updated_at' => $order->status_updated_at?->toIso8601String(),
            ]);
        }

        return redirect()
            ->route('dental.lab-track.show', ['public_token' => $public_token])
            ->with('lab_updated', __('dental.lab_portal.updated_success'));
    }
}
