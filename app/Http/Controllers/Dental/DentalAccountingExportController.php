<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Models\Dental\DentalExpense;
use App\Models\Dental\DentalInstallmentPayment;
use App\Models\Dental\DentalInsuranceClaim;
use App\Services\Dental\DentalAnalyticsService;
use App\Support\DentalClinicContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DentalAccountingExportController extends Controller
{
    public function export(Request $request, DentalClinicContext $context): StreamedResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:payments,expenses,pnl,claims,doctors'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $type = $validated['type'];
        $from = ! empty($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : now()->startOfMonth();
        $to = ! empty($validated['to']) ? Carbon::parse($validated['to'])->addDay()->startOfDay() : now()->endOfDay()->addSecond()->startOfDay();
        $clinic = $context->clinic;

        $filename = sprintf('dental-%s-%s-to-%s.csv', $type, $from->toDateString(), $to->copy()->subDay()->toDateString());

        return response()->streamDownload(function () use ($type, $clinic, $from, $to) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for proper Arabic/UTF-8 rendering in Excel.
            fwrite($out, "\xEF\xBB\xBF");

            $writeRow = function (array $row) use ($out): void {
                $safe = array_map(function ($cell): string {
                    if ($cell === null) {
                        return '';
                    }
                    $str = (string) $cell;
                    if (! is_numeric($cell) && $str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
                        return "'".$str;
                    }

                    return $str;
                }, $row);
                fputcsv($out, $safe);
            };

            if ($type === 'payments') {
                $writeRow(['Date', 'Receipt #', 'Patient', 'Type', 'Method', 'Amount', 'Collector', 'Notes']);
                DentalInstallmentPayment::with(['patient', 'collector'])
                    ->forClinic($clinic)
                    ->where('paid_at', '>=', $from)
                    ->where('paid_at', '<', $to)
                    ->orderBy('paid_at')
                    ->get()
                    ->each(function (DentalInstallmentPayment $tx) use ($writeRow) {
                        $writeRow([
                            $tx->paid_at?->format('Y-m-d H:i'),
                            $tx->receipt_number,
                            $tx->patient?->name,
                            $tx->entry_type,
                            $tx->payment_method,
                            number_format((float) $tx->amount, 2, '.', ''),
                            $tx->collector?->name,
                            $tx->notes,
                        ]);
                    });
            } elseif ($type === 'expenses') {
                $writeRow(['Date', 'Category', 'Description', 'Vendor', 'Method', 'Amount', 'Recorded By']);
                DentalExpense::with('recorder')
                    ->forClinic($clinic)
                    ->whereDate('expense_date', '>=', $from->toDateString())
                    ->whereDate('expense_date', '<', $to->toDateString())
                    ->orderBy('expense_date')
                    ->get()
                    ->each(function (DentalExpense $exp) use ($writeRow) {
                        $writeRow([
                            $exp->expense_date?->format('Y-m-d'),
                            $exp->category,
                            $exp->description,
                            $exp->vendor,
                            $exp->payment_method,
                            number_format((float) $exp->amount, 2, '.', ''),
                            $exp->recorder?->name,
                        ]);
                    });
            } elseif ($type === 'pnl') {
                $pnl = app(DentalAnalyticsService::class)->profitAndLoss($clinic, $from, $to);

                $writeRow(['Metric', 'From', 'To', 'Amount']);
                $writeRow(['Collected Revenue', $from->toDateString(), $to->copy()->subDay()->toDateString(), number_format($pnl['revenue'], 2, '.', '')]);
                $writeRow(['Lab Costs', $from->toDateString(), $to->copy()->subDay()->toDateString(), number_format($pnl['lab_costs'], 2, '.', '')]);
                $writeRow(['Operating Expenses', $from->toDateString(), $to->copy()->subDay()->toDateString(), number_format($pnl['expenses'], 2, '.', '')]);
                $writeRow(['Net Profit', $from->toDateString(), $to->copy()->subDay()->toDateString(), number_format($pnl['net_profit'], 2, '.', '')]);
            } elseif ($type === 'doctors') {
                $summary = app(DentalAnalyticsService::class)->summary($clinic, $from, $to);
                $writeRow(['Doctor', 'Role', 'Appointments Completed', 'No Shows', 'Procedures Completed', 'Production', 'Collections', 'Commission %', 'Commission']);
                foreach ($summary['doctor_performance'] ?? [] as $doc) {
                    $writeRow([
                        $doc['doctor_name'],
                        $doc['role'],
                        $doc['appointments_completed'],
                        $doc['no_shows'],
                        $doc['procedures_completed'],
                        number_format((float) $doc['production_value'], 2, '.', ''),
                        number_format((float) ($doc['collections_value'] ?? 0), 2, '.', ''),
                        number_format((float) ($doc['commission_rate'] ?? 0), 2, '.', ''),
                        number_format((float) ($doc['commission_value'] ?? 0), 2, '.', ''),
                    ]);
                }
            } elseif ($type === 'claims') {
                $writeRow(['Claim #', 'Date', 'Patient', 'Payer', 'Payer Plan', 'Policy #', 'Pre-Auth #', 'Pre-Auth Status', 'Status', 'Billed', 'Covered', 'Patient Portion', 'Denial Reason']);
                DentalInsuranceClaim::with(['patient', 'payerPlan'])
                    ->forClinic($clinic)
                    ->where('created_at', '>=', $from)
                    ->where('created_at', '<', $to)
                    ->orderBy('id')
                    ->get()
                    ->each(function (DentalInsuranceClaim $c) use ($writeRow) {
                        $writeRow([
                            $c->claim_number,
                            $c->created_at?->format('Y-m-d'),
                            $c->patient?->name,
                            $c->payer_name,
                            $c->payerPlan?->name,
                            $c->policy_number,
                            $c->pre_auth_number,
                            $c->pre_auth_status,
                            $c->status,
                            number_format((float) $c->billed_amount, 2, '.', ''),
                            number_format((float) $c->covered_amount, 2, '.', ''),
                            number_format((float) $c->patient_portion, 2, '.', ''),
                            $c->denial_reason,
                        ]);
                    });
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
