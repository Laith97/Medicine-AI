<?php

namespace App\Models\Dental;

use App\Models\Dental\Concerns\BelongsToDentalClinic;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DentalPerioChart extends Model
{
    use BelongsToDentalClinic, HasFactory;

    public const ADULT_UPPER = [18, 17, 16, 15, 14, 13, 12, 11, 21, 22, 23, 24, 25, 26, 27, 28];

    public const ADULT_LOWER = [48, 47, 46, 45, 44, 43, 42, 41, 31, 32, 33, 34, 35, 36, 37, 38];

    protected $fillable = [
        'hospital_id',
        'patient_id',
        'doctor_id',
        'recorded_at',
        'measurements',
        'bop_percentage',
        'plaque_percentage',
        'max_depth_mm',
        'sites_ge_4mm',
        'sites_ge_6mm',
        'notes',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'measurements' => 'array',
        'bop_percentage' => 'decimal:2',
        'plaque_percentage' => 'decimal:2',
        'max_depth_mm' => 'integer',
        'sites_ge_4mm' => 'integer',
        'sites_ge_6mm' => 'integer',
    ];

    /**
     * Sanitize raw per-tooth 6-point probing input and compute periodontal metrics.
     *
     * @param  array<string|int, mixed>  $raw
     * @return array{measurements: array<string, array<string, mixed>>, bop_percentage: float, plaque_percentage: float, max_depth_mm: int, sites_ge_4mm: int, sites_ge_6mm: int}
     */
    public static function sanitizeAndCompute(array $raw): array
    {
        $validTeeth = array_merge(self::ADULT_UPPER, self::ADULT_LOWER);
        $clean = [];
        $totalSites = 0;
        $bopSites = 0;
        $plaqueTeeth = 0;
        $recordedTeeth = 0;
        $maxDepth = 0;
        $ge4 = 0;
        $ge6 = 0;

        foreach ($validTeeth as $tooth) {
            $key = (string) $tooth;
            if (! isset($raw[$key]) || ! is_array($raw[$key])) {
                continue;
            }

            $entry = $raw[$key];
            $pdB = self::sanitizeDepthTriplet($entry['pd_b'] ?? []);
            $pdL = self::sanitizeDepthTriplet($entry['pd_l'] ?? []);
            $recB = self::sanitizeDepthTriplet($entry['rec_b'] ?? []);
            $recL = self::sanitizeDepthTriplet($entry['rec_l'] ?? []);

            $bop = [];
            $rawBop = is_array($entry['bop'] ?? null) ? $entry['bop'] : [];
            for ($i = 0; $i < 6; $i++) {
                $bop[] = filter_var($rawBop[$i] ?? false, FILTER_VALIDATE_BOOLEAN);
            }

            $mobility = max(0, min(3, (int) ($entry['mobility'] ?? 0)));
            $furcation = max(0, min(3, (int) ($entry['furcation'] ?? 0)));
            $plaque = filter_var($entry['plaque'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $depths = array_merge($pdB, $pdL);
            $hasData = max($depths) > 0 || max($recB) > 0 || max($recL) > 0 || in_array(true, $bop, true) || $mobility > 0 || $furcation > 0 || $plaque;

            if (! $hasData) {
                continue;
            }

            $clean[$key] = [
                'pd_b' => $pdB,
                'pd_l' => $pdL,
                'rec_b' => $recB,
                'rec_l' => $recL,
                'bop' => $bop,
                'mobility' => $mobility,
                'furcation' => $furcation,
                'plaque' => $plaque,
            ];

            $recordedTeeth++;
            if ($plaque) {
                $plaqueTeeth++;
            }

            foreach ($depths as $d) {
                if ($d > 0) {
                    $totalSites++;
                    if ($d > $maxDepth) {
                        $maxDepth = $d;
                    }
                    if ($d >= 4) {
                        $ge4++;
                    }
                    if ($d >= 6) {
                        $ge6++;
                    }
                }
            }

            $bopSites += count(array_filter($bop));
        }

        $bopDenominator = $totalSites > 0 ? $totalSites : ($recordedTeeth * 6);

        return [
            'measurements' => $clean,
            'bop_percentage' => $bopDenominator > 0 ? round(($bopSites / $bopDenominator) * 100, 2) : 0.0,
            'plaque_percentage' => $recordedTeeth > 0 ? round(($plaqueTeeth / $recordedTeeth) * 100, 2) : 0.0,
            'max_depth_mm' => $maxDepth,
            'sites_ge_4mm' => $ge4,
            'sites_ge_6mm' => $ge6,
        ];
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private static function sanitizeDepthTriplet(mixed $values): array
    {
        $arr = is_array($values) ? $values : [];

        return [
            max(0, min(15, (int) ($arr[0] ?? 0))),
            max(0, min(15, (int) ($arr[1] ?? 0))),
            max(0, min(15, (int) ($arr[2] ?? 0))),
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'doctor_id');
    }
}
