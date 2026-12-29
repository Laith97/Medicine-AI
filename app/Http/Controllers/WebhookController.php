<?php

namespace App\Http\Controllers;

use App\Models\StripeInvoice;
use App\Models\StripeWebhookEvent;
use App\Services\MonthlyInvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;

class WebhookController extends Controller
{
    public function __construct(
        private MonthlyInvoiceService $monthlyInvoiceService
    ) {}

    /**
     * Handle Stripe webhook events
     */
    public function handle(Request $request)
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $endpoint_secret = config('stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $endpoint_secret);
        } catch (\UnexpectedValueException $e) {
            Log::error('Invalid payload in webhook: ' . $e->getMessage());
            return response('Invalid payload', 400);
        } catch (SignatureVerificationException $e) {
            Log::error('Invalid signature in webhook: ' . $e->getMessage());
            return response('Invalid signature', 400);
        }

        // Ensure dedup event row exists before locking
        $webhookEvent = StripeWebhookEvent::firstOrCreate(
            ['event_id' => $event->id],
            ['type' => $event->type]
        );

        try {
            $alreadyProcessed = DB::transaction(function () use ($webhookEvent, $event) {
                $locked = StripeWebhookEvent::whereKey($webhookEvent->id)
                    ->lockForUpdate()
                    ->first();

                if ($locked && $locked->processed_at) {
                    return true;
                }

                switch ($event->type) {
                    case 'checkout.session.completed':
                        $this->handleCheckoutSessionCompleted($event->data->object);
                        break;
                    case 'invoice.payment_succeeded':
                        $this->handleInvoicePaymentSucceeded($event->data->object);
                        break;
                    case 'invoice.payment_failed':
                        $this->handleInvoicePaymentFailed($event->data->object);
                        break;
                    default:
                        Log::info('Unhandled webhook event type: ' . $event->type);
                }

                if ($locked) {
                    $locked->update(['processed_at' => now()]);
                }

                return false;
            });

            if ($alreadyProcessed) {
                return response('Already processed', 200);
            }

            return response('Success', 200);
        } catch (\Throwable $e) {
            Log::error('Stripe webhook processing failed', [
                'event_id' => $event->id ?? 'unknown',
                'type' => $event->type ?? 'unknown',
                'error' => $e->getMessage(),
            ]);

            return response('Webhook processing error', 500);
        }
    }

    /**
     * Handle successful checkout session
     */
    private function handleCheckoutSessionCompleted($session)
    {
        // Find the invoice by session ID under lock
        $invoice = StripeInvoice::where('stripe_session_id', $session->id)
            ->lockForUpdate()
            ->first();

        if (!$invoice) {
            Log::warning('No invoice found for session: ' . $session->id);
            return;
        }

        if ($invoice->status === 'paid') {
            return;
        }

        // Mark invoice as paid
        $invoice->update([
            'status' => 'paid',
            'amount_paid' => $invoice->amount_due,
            'paid_at' => now(),
        ]);

        // If this was a monthly invoice and user is restricted, check if they should be unrestricted
        if ($invoice->isMonthlyInvoice()) {
            $user = $invoice->user;
            if ($user && $user->isRestricted() && !$user->hasUnpaidMonthlyInvoices()) {
                $this->monthlyInvoiceService->unrestrictUser($user);
            }
        }

        Log::info('Invoice payment completed via checkout session', [
            'invoice_id' => $invoice->id,
            'session_id' => $session->id,
            'amount' => $invoice->amount_due,
        ]);
    }

    /**
     * Handle successful invoice payment
     */
    private function handleInvoicePaymentSucceeded($stripeInvoice)
    {
        $invoice = StripeInvoice::where('stripe_invoice_id', $stripeInvoice->id)
            ->lockForUpdate()
            ->first();

        if (!$invoice) {
            Log::warning('No local invoice found for Stripe invoice: ' . $stripeInvoice->id);
            return;
        }

        if ($invoice->status === 'paid') {
            return;
        }

        // Update invoice status
        $invoice->update([
            'status' => 'paid',
            'amount_paid' => $stripeInvoice->amount_paid / 100,
            'paid_at' => now(),
        ]);

        // Unrestrict user when they pay their invoice
        $user = $invoice->user;
        if ($user && $user->monthlyInvoiceSetting) {
            $setting = $user->monthlyInvoiceSetting;

            // If user was restricted, unrestrict them
            if ($setting->is_restricted) {
                $setting->update([
                    'is_restricted' => false,
                    'subscription_starts_at' => $setting->subscription_starts_at ?: now(),
                    'subscription_ends_at' => now()->addMonth(), // Extend subscription for one month
                ]);
                
                Log::info('User unrestricted after payment', [
                    'user_id' => $user->id,
                    'invoice_id' => $invoice->id,
                    'subscription_ends_at' => now()->addMonth()->toDateString(),
                ]);
            }
        }

        Log::info('Invoice payment succeeded', [
            'invoice_id' => $invoice->id,
            'stripe_invoice_id' => $stripeInvoice->id,
            'amount' => $stripeInvoice->amount_paid / 100,
        ]);
    }

    /**
     * Handle failed invoice payment
     */
    private function handleInvoicePaymentFailed($stripeInvoice)
    {
        $invoice = StripeInvoice::where('stripe_invoice_id', $stripeInvoice->id)
            ->lockForUpdate()
            ->first();

        if (!$invoice) {
            Log::warning('No local invoice found for failed Stripe invoice: ' . $stripeInvoice->id);
            return;
        }

        // Update invoice status
        $invoice->update([
            'status' => 'payment_failed',
        ]);

        Log::info('Invoice payment failed', [
            'invoice_id' => $invoice->id,
            'stripe_invoice_id' => $stripeInvoice->id,
        ]);
    }
}