<?php

namespace App\Support;

class DentalRxTemplates
{
    public const KEYS = [
        'post_extraction',
        'abscess',
        'rct_postop',
        'perio',
        'sensitivity',
        'pediatric',
    ];

    /**
     * @return array<int, array{key: string, name: string, category: string, items: array<int, array<string, mixed>>}>
     */
    public static function all(string $locale = 'en'): array
    {
        return array_map(fn (string $key): array => self::find($key, $locale), self::KEYS);
    }

    /**
     * @return array{key: string, name: string, category: string, items: array<int, array<string, mixed>>}|null
     */
    public static function find(string $key, string $locale = 'en'): ?array
    {
        $isAr = $locale === 'ar';

        $templates = [
            'post_extraction' => [
                'name' => $isAr ? 'باقة ما بعد خلع الأسنان' : 'Post-Extraction Kit',
                'category' => $isAr ? 'جراحة الفم' : 'Oral Surgery',
                'items' => [
                    [
                        'medication_name' => 'Amoxicillin',
                        'dosage' => '500mg',
                        'frequency' => 'TID',
                        'duration' => '5 days',
                        'quantity' => 15,
                        'refills' => 0,
                        'route' => 'oral',
                        'form' => 'capsule',
                        'indication' => $isAr ? 'وقاية عدوى ما بعد الخلع' : 'Post-extraction prophylaxis',
                        'instructions' => $isAr ? 'تؤخذ بعد الطعام، أوقف واستشر عند ظهور طفح' : 'Take after food; stop and seek advice if rash occurs',
                    ],
                    [
                        'medication_name' => 'Ibuprofen',
                        'dosage' => '400mg',
                        'frequency' => 'TID',
                        'duration' => '3 days',
                        'quantity' => 9,
                        'refills' => 0,
                        'route' => 'oral',
                        'form' => 'tablet',
                        'indication' => $isAr ? 'ألم والتهاب ما بعد الخلع' : 'Post-extraction pain and inflammation',
                        'instructions' => $isAr ? 'تؤخذ مع الطعام عند الحاجة' : 'Take with food as needed for pain',
                    ],
                    [
                        'medication_name' => 'Chlorhexidine 0.12% mouthwash',
                        'dosage' => '15ml',
                        'frequency' => 'BID',
                        'duration' => '7 days',
                        'quantity' => 1,
                        'refills' => 0,
                        'route' => 'topical',
                        'form' => 'rinse',
                        'indication' => $isAr ? 'مضمضة مطهرة للفم' : 'Antiseptic oral rinse',
                        'instructions' => $isAr ? 'ابدأ بعد 24 ساعة من الخلع لمدة دقيقة ثم ابصق' : 'Start 24 hours after extraction; rinse for 1 minute and spit',
                    ],
                ],
            ],
            'abscess' => [
                'name' => $isAr ? 'باقة خراج الأسنان' : 'Dental Abscess Kit',
                'category' => $isAr ? 'عدوى وتورم' : 'Infection',
                'items' => [
                    [
                        'medication_name' => 'Amoxicillin',
                        'dosage' => '500mg',
                        'frequency' => 'TID',
                        'duration' => '7 days',
                        'quantity' => 21,
                        'refills' => 0,
                        'route' => 'oral',
                        'form' => 'capsule',
                        'indication' => $isAr ? 'خراج سني / عدوى' : 'Dental abscess / infection',
                        'instructions' => $isAr ? 'أكمل كامل الكورس حتى لو تحسنت الأعراض' : 'Complete the full course even if symptoms improve',
                    ],
                    [
                        'medication_name' => 'Metronidazole',
                        'dosage' => '400mg',
                        'frequency' => 'TID',
                        'duration' => '5 days',
                        'quantity' => 15,
                        'refills' => 0,
                        'route' => 'oral',
                        'form' => 'tablet',
                        'indication' => $isAr ? 'عدوى لاهوائية مصاحبة' : 'Anaerobic cover',
                        'instructions' => $isAr ? 'تجنب الكحول خلال العلاج' : 'Avoid alcohol during therapy',
                    ],
                    [
                        'medication_name' => 'Ibuprofen',
                        'dosage' => '400mg',
                        'frequency' => 'TID',
                        'duration' => '5 days',
                        'quantity' => 15,
                        'refills' => 0,
                        'route' => 'oral',
                        'form' => 'tablet',
                        'indication' => $isAr ? 'ألم والتهاب' : 'Pain and swelling',
                        'instructions' => $isAr ? 'تؤخذ بعد الأكل' : 'Take after meals',
                    ],
                ],
            ],
            'rct_postop' => [
                'name' => $isAr ? 'باقة ما بعد علاج العصب' : 'RCT Post-Op Kit',
                'category' => $isAr ? 'علاج العصب' : 'Endodontics',
                'items' => [
                    [
                        'medication_name' => 'Ibuprofen',
                        'dosage' => '400mg',
                        'frequency' => 'TID',
                        'duration' => '3 days',
                        'quantity' => 9,
                        'refills' => 0,
                        'route' => 'oral',
                        'form' => 'tablet',
                        'indication' => $isAr ? 'ألم ما بعد علاج الجذور' : 'Post-endodontic discomfort',
                        'instructions' => $isAr ? 'تؤخذ مع الطعام' : 'Take with food',
                    ],
                    [
                        'medication_name' => 'Paracetamol',
                        'dosage' => '500mg',
                        'frequency' => 'QID PRN',
                        'duration' => '3 days',
                        'quantity' => 12,
                        'refills' => 0,
                        'route' => 'oral',
                        'form' => 'tablet',
                        'indication' => $isAr ? 'مسكن بديل / إضافي' : 'Alternative / breakthrough analgesia',
                        'instructions' => $isAr ? 'بين الجرعات عند الحاجة بحد أقصى 4 جرام يومياً' : 'As needed, max 4g per day',
                    ],
                ],
            ],
            'perio' => [
                'name' => $isAr ? 'باقة علاج اللثة' : 'Periodontal Therapy Kit',
                'category' => $isAr ? 'علاج اللثة' : 'Periodontics',
                'items' => [
                    [
                        'medication_name' => 'Chlorhexidine 0.12% mouthwash',
                        'dosage' => '15ml',
                        'frequency' => 'BID',
                        'duration' => '14 days',
                        'quantity' => 1,
                        'refills' => 0,
                        'route' => 'topical',
                        'form' => 'rinse',
                        'indication' => $isAr ? 'دعم علاج التهاب اللثة' : 'Adjunct to periodontal therapy',
                        'instructions' => $isAr ? 'المضمضة مرتين يومياً لمدة دقيقة' : 'Rinse twice daily for 1 minute; avoid eating for 30 minutes',
                    ],
                    [
                        'medication_name' => 'Doxycycline',
                        'dosage' => '100mg',
                        'frequency' => 'OD',
                        'duration' => '7 days',
                        'quantity' => 7,
                        'refills' => 0,
                        'route' => 'oral',
                        'form' => 'capsule',
                        'indication' => $isAr ? 'مساعد في حالات اللثة الحادة' : 'Severe periodontal flare adjunct',
                        'instructions' => $isAr ? 'مع كوب كامل من الماء والجلوس مستقيماً' : 'Take with a full glass of water and remain upright',
                    ],
                ],
            ],
            'sensitivity' => [
                'name' => $isAr ? 'باقة حساسية الأسنان' : 'Dentin Sensitivity Kit',
                'category' => $isAr ? 'حساسية الأسنان' : 'Preventive',
                'items' => [
                    [
                        'medication_name' => 'Potassium nitrate 5% desensitizing toothpaste',
                        'dosage' => 'Apply pea-sized amount',
                        'frequency' => 'BID',
                        'duration' => '4 weeks',
                        'quantity' => 1,
                        'refills' => 0,
                        'route' => 'topical',
                        'form' => 'paste',
                        'indication' => $isAr ? 'حساسية العاج' : 'Dentin hypersensitivity',
                        'instructions' => $isAr ? 'استخدم كمعجون يومي أو ضعه موضعياً على السن' : 'Use as daily toothpaste or apply directly to sensitive teeth',
                    ],
                    [
                        'medication_name' => 'Sodium fluoride 0.25% mouthwash',
                        'dosage' => '10ml',
                        'frequency' => 'QD',
                        'duration' => '30 days',
                        'quantity' => 1,
                        'refills' => 0,
                        'route' => 'topical',
                        'form' => 'rinse',
                        'indication' => $isAr ? 'تقوية المينا' : 'Enamel remineralization',
                        'instructions' => $isAr ? 'مساءً بعد تفريش الأسنان وعدم الشرب لمدة 30 دقيقة' : 'Use at night after brushing; avoid rinsing/eating for 30 minutes',
                    ],
                ],
            ],
            'pediatric' => [
                'name' => $isAr ? 'باقة عدوى أسنان الأطفال' : 'Pediatric Dental Infection Kit',
                'category' => $isAr ? 'طب أسنان الأطفال' : 'Pediatric',
                'items' => [
                    [
                        'medication_name' => 'Amoxicillin oral suspension',
                        'dosage' => '250mg/5ml',
                        'frequency' => 'TID',
                        'duration' => '5 days',
                        'quantity' => 100,
                        'refills' => 0,
                        'route' => 'oral',
                        'form' => 'suspension',
                        'indication' => $isAr ? 'عدوى أسنان لدى الأطفال' : 'Pediatric dental infection',
                        'instructions' => $isAr ? 'حسب الوزن — يرجى التأكد من الجرعة Pediatric dosing by weight' : 'Dose by weight (25–50 mg/kg/day divided TID); confirm weight with parent',
                    ],
                    [
                        'medication_name' => 'Paracetamol oral suspension',
                        'dosage' => '120mg/5ml',
                        'frequency' => 'QID PRN',
                        'duration' => '3 days',
                        'quantity' => 100,
                        'refills' => 0,
                        'route' => 'oral',
                        'form' => 'suspension',
                        'indication' => $isAr ? 'تسكين ألم الأطفال' : 'Pediatric analgesia',
                        'instructions' => $isAr ? '15mg/كجم كل 6 ساعات حسب الحاجة' : '15 mg/kg every 6 hours as needed; max 4 doses/day',
                    ],
                ],
            ],
        ];

        if (! isset($templates[$key])) {
            return null;
        }

        return [
            'key' => $key,
            'name' => $templates[$key]['name'],
            'category' => $templates[$key]['category'],
            'items' => $templates[$key]['items'],
        ];
    }
}
