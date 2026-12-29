<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\KioskPayment;
use App\Models\KioskSession;
use App\Services\StripeService;
use App\Services\AuditLoggingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Stripe\Stripe;
use Stripe\PaymentIntent;

class KioskPaymentController extends Controller
{
    public function __construct(
        private StripeService $stripeService
    ) {}

    /**
     * Create payment intent for kiosk payment
     */
    public function createPaymentIntent(Request $request, Appointment $appointment): JsonResponse
    {
        if (!$this->canAccessAppointment($request, $appointment)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this appointment.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'kiosk_session_id' => 'required|string|exists:kiosk_sessions,session_id',
            'amount' => 'nullable|integer|min:1', // Ignored — computed server-side
            'currency' => 'nullable|string|size:3',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Always compute payment amount server-side from appointment/doctor fee
        $fee = $appointment->fee ?? $appointment->doctor?->consultation_fee ?? 0;
        $amountInCents = (int) round(((float) $fee) * 100);
        if ($amountInCents <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'No payment amount due for this appointment',
            ], 422);
        }

        try {
            // Check existing payment & session under a brief lock before calling Stripe
            $preflight = DB::transaction(function () use ($request, $appointment) {
                $lockedAppointment = Appointment::whereKey($appointment->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $existingPayment = $lockedAppointment->kioskPayments()->first();
                if ($existingPayment) {
                    return ['conflict' => $existingPayment];
                }

                $session = KioskSession::where('session_id', $request->kiosk_session_id)
                    ->where('status', 'active')
                    ->first();

                if (!$session) {
                    return ['invalid_session' => true];
                }

                return ['ok' => true];
            });

            if (!empty($preflight['conflict'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Appointment already has a payment record',
                    'data' => $preflight['conflict'],
                ], 409);
            }

            if (!empty($preflight['invalid_session'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or inactive kiosk session',
                ], 422);
            }

            // Initialize Stripe
            Stripe::setApiKey(config('stripe.secret'));

            // Create payment intent using server-computed amount with deterministic idempotency key
            $currency = strtolower($request->currency ?? 'usd');
            $paymentIntent = PaymentIntent::create([
                'amount' => $amountInCents,
                'currency' => $currency,
                'metadata' => [
                    'appointment_id' => $appointment->id,
                    'kiosk_session_id' => $request->kiosk_session_id,
                    'appointment_number' => $appointment->appointment_number,
                    'patient_name' => $appointment->patient_name,
                ],
                'description' => "Payment for appointment {$appointment->appointment_number}",
            ], [
                'idempotency_key' => 'kiosk_pi_' . $appointment->id . '_' . $amountInCents,
            ]);

            // Persist payment record atomically under lock (never persist client_secret at rest)
            $persistResult = DB::transaction(function () use ($appointment, $request, $paymentIntent, $amountInCents, $currency) {
                $lockedAppointment = Appointment::whereKey($appointment->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $existingPayment = $lockedAppointment->kioskPayments()->first();
                if ($existingPayment) {
                    return ['conflict' => $existingPayment];
                }

                $payment = KioskPayment::create([
                    'appointment_id' => $lockedAppointment->id,
                    'kiosk_session_id' => $request->kiosk_session_id,
                    'stripe_payment_intent' => $paymentIntent->id,
                    'amount' => $amountInCents,
                    'currency' => $currency,
                    'status' => 'pending',
                    'payment_metadata' => [
                        'created_via' => 'kiosk',
                    ],
                ]);

                return ['payment' => $payment];
            });

            if (!empty($persistResult['conflict'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Appointment already has a payment record',
                    'data' => $persistResult['conflict'],
                ], 409);
            }

            $payment = $persistResult['payment'];

            return response()->json([
                'success' => true,
                'message' => 'Payment intent created successfully',
                'data' => [
                    'payment' => $payment,
                    'client_secret' => $paymentIntent->client_secret,
                    'payment_intent_id' => $paymentIntent->id,
                ],
            ]);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            Log::error('Stripe payment intent creation failed', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Payment processing failed. Please try again.',
            ], 400);
        } catch (\Exception $e) {
            Log::error('Payment intent creation failed', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create payment intent',
            ], 500);
        }
    }

    /**
     * Confirm payment completion
     */
    public function confirmPayment(Request $request, KioskPayment $payment): JsonResponse
    {
        if (!$payment->appointment || !$this->canAccessAppointment($request, $payment->appointment)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this payment.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'payment_intent_id' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        if (!hash_equals((string) $payment->stripe_payment_intent, (string) $request->payment_intent_id)) {
            return response()->json([
                'success' => false,
                'message' => 'Payment intent does not match this payment record.',
            ], 422);
        }

        try {
            // Initialize Stripe
            Stripe::setApiKey(config('stripe.secret'));

            // Retrieve payment intent from Stripe
            $paymentIntent = PaymentIntent::retrieve($request->payment_intent_id);

            [$lockedPayment, $status] = DB::transaction(function () use ($payment, $paymentIntent) {
                $lockedPayment = KioskPayment::whereKey($payment->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Idempotent: if already succeeded, do not overwrite
                if ($lockedPayment->status === 'succeeded') {
                    return [$lockedPayment, 'succeeded'];
                }

                // Update payment record based on Stripe status
                $status = match($paymentIntent->status) {
                    'succeeded' => 'succeeded',
                    'processing' => 'processing',
                    'requires_payment_method' => 'failed',
                    'canceled' => 'cancelled',
                    default => 'failed',
                };

                $lockedPayment->update([
                    'status' => $status,
                    'processed_at' => $status === 'succeeded' ? now() : null,
                    'payment_metadata' => array_merge(
                        $lockedPayment->payment_metadata ?? [],
                        [
                            'stripe_status' => $paymentIntent->status,
                            'last_updated' => now()->toISOString(),
                        ]
                    ),
                ]);

                // Update appointment payment status if payment succeeded
                if ($status === 'succeeded') {
                    $lockedPayment->appointment->update([
                        'payment_status' => 'paid',
                        'payment_intent_id' => $paymentIntent->id,
                    ]);
                }

                return [$lockedPayment, $status];
            });

            // Log payment confirmation
            AuditLoggingService::logKioskPayment(
                $lockedPayment->appointment_id,
                $lockedPayment->kiosk_session_id,
                $lockedPayment->amount,
                $status,
                [
                    'stripe_payment_intent' => $paymentIntent->id,
                    'appointment_number' => $lockedPayment->appointment->appointment_number,
                    'patient_name' => $lockedPayment->appointment->patient_name,
                    'stripe_status' => $paymentIntent->status,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Payment confirmed successfully',
                'data' => [
                    'payment' => $lockedPayment->fresh(),
                    'appointment' => $lockedPayment->appointment->fresh(),
                ],
            ]);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            Log::error('Stripe payment confirmation failed', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Payment confirmation failed. Please try again.',
            ], 400);
        } catch (\Exception $e) {
            Log::error('Payment confirmation failed', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to confirm payment',
            ], 500);
        }
    }

    /**
     * Get payment status
     */
    public function getPaymentStatus(Request $request, KioskPayment $payment): JsonResponse
    {
        if (!$payment->appointment || !$this->canAccessAppointment($request, $payment->appointment)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this payment.',
            ], 403);
        }

        try {
            // Initialize Stripe
            Stripe::setApiKey(config('stripe.secret'));

            // Retrieve latest status from Stripe
            $paymentIntent = PaymentIntent::retrieve($payment->stripe_payment_intent);

            return response()->json([
                'success' => true,
                'data' => [
                    'payment' => $payment,
                    'stripe_status' => $paymentIntent->status,
                    'amount' => $paymentIntent->amount,
                    'currency' => $paymentIntent->currency,
                ],
            ]);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            Log::error('Stripe payment status check failed', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get payment status: ' . $e->getMessage(),
            ], 400);
        } catch (\Exception $e) {
            Log::error('Payment status check failed', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get payment status',
            ], 500);
        }
    }

    /**
     * Process refund for kiosk payment
     */
    public function refundPayment(Request $request, KioskPayment $payment): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user && $user->isAdmin();
        $isSameHospitalAdmin = $user
            && $user->isHospitalAdmin()
            && $user->hospital_id
            && (int) $payment->appointment?->doctor?->user?->hospital_id === (int) $user->hospital_id;

        if (!$isAdmin && !$isSameHospitalAdmin) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: only owning hospital admin or system admin may refund payments.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'amount' => 'nullable|integer|min:1|max:' . $payment->amount,
            'reason' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            // Check if payment can be refunded
            if (!in_array($payment->status, ['succeeded'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment cannot be refunded',
                ], 422);
            }

            // Initialize Stripe
            Stripe::setApiKey(config('stripe.secret'));

            // Create refund
            $refundParams = [
                'payment_intent' => $payment->stripe_payment_intent,
            ];

            if ($request->amount) {
                $refundParams['amount'] = $request->amount;
            }

            if ($request->reason) {
                $refundParams['metadata'] = ['reason' => $request->reason];
            }

            $refund = \Stripe\Refund::create($refundParams);

            // Update payment status
            $payment->update([
                'status' => 'refunded',
                'payment_metadata' => array_merge(
                    $payment->payment_metadata ?? [],
                    [
                        'refund_id' => $refund->id,
                        'refund_amount' => $refund->amount,
                        'refund_reason' => $request->reason,
                        'refunded_at' => now()->toISOString(),
                    ]
                ),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Payment refunded successfully',
                'data' => [
                    'payment' => $payment->fresh(),
                    'refund' => $refund,
                ],
            ]);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            Log::error('Stripe refund failed', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Refund failed: ' . $e->getMessage(),
            ], 400);
        } catch (\Exception $e) {
            Log::error('Refund processing failed', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to process refund',
            ], 500);
        }
    }

    /**
     * Get payments for a kiosk session
     */
    public function getSessionPayments(Request $request, KioskSession $session): JsonResponse
    {
        if (!$this->canAccessSession($request, $session)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this kiosk session.',
            ], 403);
        }

        try {
            $payments = $session->payments()
                               ->with(['appointment.doctor', 'appointment.patient'])
                               ->orderBy('created_at', 'desc')
                               ->get();

            return response()->json([
                'success' => true,
                'data' => $payments,
            ]);
        } catch (\Exception $e) {
            Log::error('Get session payments failed', [
                'session_id' => $session->session_id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get session payments',
            ], 500);
        }
    }

    /**
     * Check whether the kiosk caller is authorized to access an appointment.
     */
    private function canAccessAppointment(Request $request, Appointment $appointment): bool
    {
        if ($request->attributes->get('kiosk_is_admin')) {
            return true;
        }

        if ($doctorId = $request->attributes->get('kiosk_doctor_id')) {
            return (int) $appointment->doctor_id === (int) $doctorId;
        }

        if ($hospitalId = $request->attributes->get('kiosk_hospital_id')) {
            return (int) $appointment->doctor?->user?->hospital_id === (int) $hospitalId;
        }

        return false;
    }

    /**
     * Check whether the kiosk caller is authorized to view a kiosk session.
     */
    private function canAccessSession(Request $request, KioskSession $session): bool
    {
        if ($request->attributes->get('kiosk_is_admin')) {
            return true;
        }

        $sessionDoctorId = $session->session_data['doctor_id'] ?? null;

        if ($doctorId = $request->attributes->get('kiosk_doctor_id')) {
            if ($sessionDoctorId !== null) {
                return (int) $sessionDoctorId === (int) $doctorId;
            }
            return !$session->payments()->whereHas('appointment', fn ($q) => $q->where('doctor_id', '!=', (int) $doctorId))->exists();
        }

        if ($hospitalId = $request->attributes->get('kiosk_hospital_id')) {
            return !$session->payments()->whereHas('appointment.doctor.user', fn ($q) => $q->where('hospital_id', '!=', (int) $hospitalId))->exists();
        }

        return false;
    }
}
