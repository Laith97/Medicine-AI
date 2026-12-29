<?php

namespace App\Services;

use App\Models\User;
use App\Models\StripeInvoice;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ExcessCostBillingService
{
    /**
     * Check and process excess costs for all users
     */
    public function processMonthlyExcessCosts(): void
    {
        $users = User::where('monthly_cost_limit', '>', 0)->get();
        
        foreach ($users as $user) {
            $this->processUserExcessCost($user);
        }
    }

    /**
     * Process excess cost for a specific user
     */
    public function processUserExcessCost(User $user): void
    {
        if ($user->monthly_cost_limit <= 0) {
            return; // No limit set
        }

        $excessCost = $user->getExcessCost();
        
        if ($excessCost <= 0) {
            return; // No excess cost
        }

        // Deduplicate deterministically by stripe_invoice_id under a row lock
        $invoiceKey = 'excess_' . $user->id . '_' . now()->format('Ym');
        DB::transaction(function () use ($user, $excessCost, $invoiceKey) {
            $exists = StripeInvoice::where('stripe_invoice_id', $invoiceKey)
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                return; // Already billed for this month
            }

            $this->createExcessCostInvoice($user, $excessCost, $invoiceKey);
        });
    }

    /**
     * Create an invoice for excess cost
     */
    private function createExcessCostInvoice(User $user, float $excessCost, string $invoiceKey): void
    {
        try {
            $currentMonth = now()->format('F Y');
            $monthlyCost = $user->getMonthlyCostEstimate();
            $costLimit = $user->monthly_cost_limit;
            
            $description = "Excess AI Usage Cost - {$currentMonth}";
            $details = "Monthly usage: $" . number_format($monthlyCost, 2) . 
                      " | Limit: $" . number_format($costLimit, 2) . 
                      " | Excess: $" . number_format($excessCost, 2);

            // Create invoice record (store dollars to match decimal:2 schema and MonthlyInvoiceService)
            StripeInvoice::create([
                'user_id' => $user->id,
                'stripe_invoice_id' => $invoiceKey,
                'invoice_type' => 'excess_cost',
                'invoice_month' => now()->month,
                'invoice_year' => now()->year,
                'amount_due' => round($excessCost, 2),
                'amount_paid' => 0,
                'currency' => 'usd',
                'status' => 'open',
                'description' => $description,
                'invoice_pdf' => null,
                'invoice_url' => null,
                'auto_generated' => true,
                'created_at' => now(),
                'due_date' => now()->addDays(30),
                'metadata' => [
                    'type' => 'excess_cost',
                    'month' => now()->format('Y-m'),
                    'monthly_usage' => $monthlyCost,
                    'cost_limit' => $costLimit,
                    'excess_amount' => round($excessCost, 2),
                    'details' => $details,
                ],
            ]);

            Log::info("Excess cost invoice created for user {$user->id}: $" . number_format($excessCost, 2));

        } catch (\Exception $e) {
            Log::error("Failed to create excess cost invoice for user {$user->id}: " . $e->getMessage());
        }
    }

    /**
     * Get excess cost summary for a user
     */
    public function getUserExcessCostSummary(User $user): array
    {
        $monthlyCost = $user->getMonthlyCostEstimate();
        $costLimit = $user->monthly_cost_limit;
        $excessCost = $user->getExcessCost();
        $usagePercentage = $user->getCostUsagePercentage();

        return [
            'monthly_cost' => $monthlyCost,
            'cost_limit' => $costLimit,
            'excess_cost' => $excessCost,
            'usage_percentage' => $usagePercentage,
            'has_excess' => $excessCost > 0,
            'remaining_allowance' => $user->getRemainingCostAllowance()
        ];
    }

    /**
     * Check if user should be warned about approaching limit
     */
    public function shouldWarnUser(User $user): bool
    {
        if ($user->monthly_cost_limit <= 0) {
            return false;
        }

        $usagePercentage = $user->getCostUsagePercentage();
        return $usagePercentage >= 80; // Warn at 80% usage
    }

    /**
     * Get warning message for user
     */
    public function getWarningMessage(User $user): ?string
    {
        if (!$this->shouldWarnUser($user)) {
            return null;
        }

        $usagePercentage = $user->getCostUsagePercentage();
        $excessCost = $user->getExcessCost();
        $remainingCost = $user->getRemainingCostAllowance();

        if ($excessCost > 0) {
            return "You have exceeded your monthly cost limit by $" . number_format($excessCost, 2) . ". This excess will be added to your next invoice.";
        }

        if ($usagePercentage >= 95) {
            return "You are approaching your monthly cost limit. Only $" . number_format($remainingCost, 2) . " remaining.";
        }

        if ($usagePercentage >= 80) {
            return "You have used " . number_format($usagePercentage, 1) . "% of your monthly cost allowance.";
        }

        return null;
    }
}