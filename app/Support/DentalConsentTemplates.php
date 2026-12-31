<?php

namespace App\Support;

class DentalConsentTemplates
{
    public const KEYS = [
        'general',
        'extraction',
        'root_canal',
        'implant',
        'orthodontics',
        'whitening',
        'anesthesia',
        'custom',
    ];

    /**
     * @return array<int, array{key: string, title: string, body: string}>
     */
    public static function all(string $locale = 'en'): array
    {
        $locale = $locale === 'ar' ? 'ar' : 'en';

        return array_map(
            fn (string $key): array => self::get($key, $locale),
            self::KEYS
        );
    }

    /**
     * @return array{key: string, title: string, body: string}
     */
    public static function get(string $key, string $locale = 'en'): array
    {
        $isAr = $locale === 'ar';

        $templates = [
            'general' => [
                'en' => [
                    'title' => 'General Dental Examination & Treatment Consent',
                    'body' => "I hereby authorize the dental team to perform diagnostic examinations, radiographs, preventive cleaning, and restorative dental procedures explained to me.\n\nI understand that dentistry is not an exact science and no specific guarantee of outcome has been made. I have had the opportunity to ask questions about alternatives, risks, benefits, and estimated fees.\n\nI confirm that I have disclosed my complete medical history, allergies, and current medications to the best of my knowledge.",
                ],
                'ar' => [
                    'title' => 'موافقة مستنيرة عامة للفحص والعلاج السني',
                    'body' => "أوافق بموجب هذا على قيام الفريق الطبي بإجراء الفحوصات التشخيصية والأشعة السينية والتنظيف الوقائي والإجراءات العلاجية السنية التي تم شرحها لي.\n\nأدرك أن طب الأسنان ليس علماً دقيقاً تماماً وأنه لم يتم تقديم ضمانات محددة للنتائج. أتيحت لي الفرصة لطرح الأسئلة حول البدائل والمخاطر والفوائد والتكاليف التقديرية.\n\nأقر بأنني أفصحت عن تاريخي الطبي الكامل والحساسية والأدوية الحالية وفقاً لمعرفتي.",
                ],
            ],
            'extraction' => [
                'en' => [
                    'title' => 'Tooth Extraction & Oral Surgery Consent',
                    'body' => "I authorize the dentist to extract the indicated tooth/teeth under local anesthesia. I have been informed of potential risks including bleeding, swelling, bruising, temporary numbness (paresthesia), dry socket, infection, sinus involvement, or injury to adjacent teeth.\n\nI agree to follow all post-operative instructions provided by the clinic and contact the clinic immediately in case of severe pain, prolonged bleeding, fever, or unusual swelling.",
                ],
                'ar' => [
                    'title' => 'موافقة مستنيرة لخلع الأسنان والجراحة الفموية',
                    'body' => "أفوض طبيب الأسنان بخلع السن/الأسنان المحددة تحت التخدير الموضعي. تم إبلاغي بالمخاطر المحتملة بما في ذلك النزيف، التورم، الكدمات، التنميل المؤقت، التهاب السنخ الجاف، العدوى، تأثر الجيب الفكي، أو إصابة الأسنان المجاورة.\n\nأوافق على اتباع جميع تعليمات ما بعد الجراحة المقدمة من العيادة والتواصل فوراً في حال حدوث ألم شديد أو نزيف مستمر أو ارتفاع في الحرارة أو تورم غير طبيعي.",
                ],
            ],
            'root_canal' => [
                'en' => [
                    'title' => 'Root Canal (Endodontic) Therapy Consent',
                    'body' => "I authorize root canal therapy to preserve the affected tooth. I understand that risks include temporary soreness, swelling, instrument separation inside the canal, root perforation, flare-up infection, or the need for retreatment or apicoectomy.\n\nI understand that teeth treated with root canal therapy typically require a permanent restoration or crown to prevent fracture.",
                ],
                'ar' => [
                    'title' => 'موافقة مستنيرة لعلاج عصب السن (اللبية)',
                    'body' => "أوافق على إجراء علاج الجذور (سحب العصب) للحفاظ على السن المصاب. أدرك أن المخاطر المحتملة تشمل ألماً أو تورماً مؤقتاً، انكسار أداة دقيقة داخل القناة، انثقاب الجذر، التهاباً طارئاً، أو الحاجة لإعادة العلاج لاحقاً.\n\nأدرك أن السن المعالج عصبياً غالباً ما يحتاج إلى حشوة دائمة أو تاج (تلبيسة) لحمايته من الكسر.",
                ],
            ],
            'implant' => [
                'en' => [
                    'title' => 'Dental Implant Placement Consent',
                    'body' => "I consent to surgical placement of dental implant(s) and any required bone grafting or sinus augmentation. Potential risks include failure to osseointegrate, infection, nerve irritation or numbness, sinus complications, bleeding, and swelling.\n\nI understand that smoking, uncontrolled diabetes, and poor oral hygiene significantly increase the risk of implant failure. Routine follow-up visits and maintenance are essential.",
                ],
                'ar' => [
                    'title' => 'موافقة مستنيرة لزراعة الأسنان',
                    'body' => "أوافق على الإجراء الجراحي لوضع زرعة/زرعات سنية وأي تطعيم عظمي أو رفع جيب فكي لازم. تشمل المخاطر المحتملة فشل الالتحام العظمي، العدوى، تهيج الأعصاب أو التنميل، مضاعفات الجيب الفكي، النزيف والتورم.\n\nأدرك أن التدخين والسكري غير المنضبط وضعف العناية الفموية تزيد بشكل كبير من خطر فشل الزرعة، وأن الالتزام بزيارات المتابعة الدورية ضروري.",
                ],
            ],
            'orthodontics' => [
                'en' => [
                    'title' => 'Orthodontic Treatment Consent',
                    'body' => "I authorize orthodontic treatment using fixed braces or clear aligners. I understand that treatment duration is an estimate and depends on patient cooperation, wearing elastics/aligners as directed, and keeping scheduled appointments.\n\nPotential risks include mild discomfort, root resorption, decalcification (white spots) if hygiene is inadequate, soft tissue irritation, and relapse if retainers are not worn as instructed.",
                ],
                'ar' => [
                    'title' => 'موافقة مستنيرة لعلاج تقويم الأسنان',
                    'body' => "أوافق على إجراء علاج تقويم الأسنان باستخدام التقويم الثابت أو الشفاف. أدرك أن مدة العلاج تقديرية وتعتمد على تعاون المريض وارتداء المطاطات أو القوالب وفق التعليمات والالتزام بالمواعيد.\n\nتشمل المخاطر المحتملة انزعاجاً مؤقتاً، تآكلاً طفيفاً في الجذور، بقعاً بيضاء عند ضعف التنظيف، تهيج الأنسجة الرخوة، وعودة الأسنان للتحرك عند عدم ارتداء المثبت.",
                ],
            ],
            'whitening' => [
                'en' => [
                    'title' => 'Teeth Whitening Procedure Consent',
                    'body' => "I consent to in-office or take-home teeth whitening. I understand that existing fillings, veneers, and crowns will not change color during whitening.\n\nTemporary tooth sensitivity and mild gum irritation are common side effects and usually resolve within 24–72 hours. Final shade varies by individual tooth structure and habits such as coffee, tea, or smoking.",
                ],
                'ar' => [
                    'title' => 'موافقة مستنيرة لتبييض الأسنان',
                    'body' => "أوافق على إجراء تبييض الأسنان في العيادة أو بالمنزل. أدرك أن الحشوات والعدسات والتيجان الحالية لا يتغير لونها بالتبييض.\n\nقد تحدث حساسية مؤقتة في الأسنان أو تهيج خفيف في اللثة وغالباً ما يزول خلال ٢٤ إلى ٧٢ ساعة. تختلف النتيجة النهائية حسب طبيعة السن والعادات مثل القهوة والشاي والتدخين.",
                ],
            ],
            'anesthesia' => [
                'en' => [
                    'title' => 'Local Anesthesia & Sedation Consent',
                    'body' => "I consent to the administration of local anesthesia and/or dental sedation for my planned dental procedure.\n\nI understand that risks include temporary numbness (paresthesia), prolonged lip/tongue biting injury, transient rise or drop in blood pressure or heart rate, dizziness, nausea, or allergic reaction. I confirm I have disclosed all medical conditions, heart disease, pregnancy status, and medications (including blood thinners) before this procedure.",
                ],
                'ar' => [
                    'title' => 'موافقة مستنيرة للتخدير الموضعي والتهدئة',
                    'body' => "أوافق على إعطاء التخدير الموضعي و/أو التهدئة السنية لما قبل الإجراء العلاجي المخطط له.\n\nأدرك أن المخاطر المحتملة تشمل التنميل المؤقت، إصابة الشفة أو اللسان بالعض دون قصد، تقلباً مؤقتاً في ضغط الدم أو نبض القلب، دوخة، غثيان، أو تحسس. أؤكد أنني أفصحت عن جميع الحالات الطبية وأمراض القلب والحمل والأدوية الحالية (بما فيها مميعات الدم) قبل الإجراء.",
                ],
            ],
            'custom' => [
                'en' => [
                    'title' => 'Custom Informed Consent',
                    'body' => '',
                ],
                'ar' => [
                    'title' => 'نموذج موافقة مستنيرة مخصص',
                    'body' => '',
                ],
            ],
        ];

        $entry = $templates[$key] ?? $templates['general'];
        $localized = $entry[$isAr ? 'ar' : 'en'];

        return [
            'key' => array_key_exists($key, $templates) ? $key : 'general',
            'title' => $localized['title'],
            'body' => $localized['body'],
        ];
    }
}
