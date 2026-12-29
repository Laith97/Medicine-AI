<?php

namespace App\Services\Dental;

use App\Enums\Dental\DentalToothStatus;
use App\Models\Dental\DentalProcedure;
use App\Models\Dental\DentalToothRecord;
use Illuminate\Support\Collection;

/**
 * Deterministic bilingual fallback parser for offline/test environments
 * when OpenAI extraction is unavailable.
 */
class DentalVoiceFallbackParser
{
    public function parse(string $transcript, Collection $procedures): array
    {
        $lower = mb_strtolower($transcript);
        $teethActions = [];
        $allergies = [];
        $labOrderDraft = null;

        // Detect allergies
        if (preg_match('/(?:allergic to|allergy|حساسية(?:\s+من)?)\s+([a-zA-Z\p{Arabic}\s]{2,40})/u', $transcript, $m)) {
            $allergyText = trim(preg_split('/[,.;،]/u', $m[1])[0] ?? '');
            if ($allergyText !== '') {
                $allergies[] = ucfirst($allergyText);
            }
        }
        if (str_contains($lower, 'penicillin') || str_contains($lower, 'بنسلين')) {
            if (! in_array('Penicillin', $allergies, true)) {
                $allergies[] = 'Penicillin';
            }
        }

        // Detect FDI tooth numbers
        preg_match_all('/\b([1-8][1-8])\b/', $transcript, $toothMatches);
        $detectedTeeth = array_values(array_unique(array_filter(
            array_map('intval', $toothMatches[1] ?? []),
            fn (int $t) => DentalToothRecord::isValidFdiTooth($t)
        )));

        // Detect shade (A1..D2, BL1..BL2)
        $detectedShade = null;
        if (preg_match('/\b(BL[1-2]|A[1-4](?:\.5)?|B[1-3]|C[1-2]|D2)\b/i', $transcript, $sm)) {
            $detectedShade = strtoupper($sm[1]);
        }

        $procedureKeywords = [
            'zirconia' => ['zirconia', 'زيركونيا', 'زيركون', 'crown', 'تاج', 'تركيبة'],
            'veneer' => ['veneer', 'e-max', 'emax', 'فينير', 'إيماكس'],
            'root canal' => ['root canal', 'rct', 'عصب', 'علاج عصب'],
            'filling' => ['filling', 'composite', 'حشوة', 'كمبوزيت'],
            'extraction' => ['extract', 'extraction', 'خلع'],
            'implant' => ['implant', 'زراعة'],
            'scaling' => ['scaling', 'cleaning', 'تنظيف', 'تلميع'],
        ];

        $findProcedure = function (string $segment) use ($procedures, $procedureKeywords): ?DentalProcedure {
            $segLower = mb_strtolower($segment);
            foreach ($procedureKeywords as $key => $words) {
                foreach ($words as $w) {
                    if (str_contains($segLower, $w)) {
                        $match = $procedures->first(function (DentalProcedure $p) use ($key, $words) {
                            $hay = mb_strtolower($p->name_en.' '.$p->name_ar);

                            return str_contains($hay, $key) || collect($words)->contains(fn ($kw) => str_contains($hay, $kw));
                        });
                        if ($match) {
                            return $match;
                        }
                    }
                }
            }

            return $procedures->first();
        };

        $clauses = preg_split('/[,;،.]+/u', $transcript) ?: [$transcript];
        foreach ($clauses as $clause) {
            preg_match_all('/\b([1-8][1-8])\b/', $clause, $cm);
            $clauseTeeth = array_values(array_filter(
                array_map('intval', $cm[1] ?? []),
                fn (int $t) => DentalToothRecord::isValidFdiTooth($t)
            ));
            if (empty($clauseTeeth)) {
                continue;
            }

            $clauseShade = null;
            if (preg_match('/\b(BL[1-2]|A[1-4](?:\.5)?|B[1-3]|C[1-2]|D2)\b/i', $clause, $csm)) {
                $clauseShade = strtoupper($csm[1]);
            }

            $proc = $findProcedure($clause);
            foreach ($clauseTeeth as $toothNum) {
                $teethActions[] = [
                    'tooth_number' => $toothNum,
                    'procedure_id' => $proc?->id,
                    'procedure_name' => $proc?->localizedName() ?? 'Procedure',
                    'price' => (float) ($proc?->default_price ?? 0),
                    'shade' => $clauseShade,
                    'surface' => null,
                    'status' => DentalToothStatus::Planned->value,
                    'notes' => '',
                ];

                $procNameLower = mb_strtolower(($proc?->name_en ?? '').' '.$clause);
                if (! $labOrderDraft && (str_contains($procNameLower, 'crown') || str_contains($procNameLower, 'zirconia') || str_contains($procNameLower, 'veneer') || str_contains($procNameLower, 'زيركون') || str_contains($procNameLower, 'تاج'))) {
                    $labOrderDraft = [
                        'tooth_number' => $toothNum,
                        'material' => str_contains($procNameLower, 'veneer') ? 'E-Max Veneer' : 'Zirconia',
                        'shade' => $clauseShade ?? $detectedShade ?? 'A2',
                        'notes' => '',
                    ];
                }
            }
        }

        if (empty($teethActions) && ! empty($detectedTeeth)) {
            $proc = $findProcedure($transcript);
            $teethActions[] = [
                'tooth_number' => $detectedTeeth[0],
                'procedure_id' => $proc?->id,
                'procedure_name' => $proc?->localizedName() ?? 'Procedure',
                'price' => (float) ($proc?->default_price ?? 0),
                'shade' => $detectedShade,
                'surface' => null,
                'status' => DentalToothStatus::Planned->value,
                'notes' => '',
            ];
        }

        return [
            'teeth_actions' => $teethActions,
            'allergies' => $allergies,
            'lab_order_draft' => $labOrderDraft,
        ];
    }
}
