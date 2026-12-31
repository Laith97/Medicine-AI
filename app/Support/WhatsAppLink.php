<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalLabOrder;
use App\Models\Hospital;
use App\Models\User;

class WhatsAppLink
{
    public static function sanitizePhone(?string $phone): string
    {
        if (! $phone) {
            return '';
        }

        return preg_replace('/\D+/', '', $phone) ?? '';
    }

    public static function buildUrl(?string $phone, string $message): ?string
    {
        $digits = self::sanitizePhone($phone);
        if ($digits === '') {
            return null;
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }

    public static function buildShareUrl(?string $phone, string $message): string
    {
        $digits = self::sanitizePhone($phone);
        $base = $digits !== '' ? ('https://wa.me/'.$digits) : 'https://wa.me/';

        return $base.'?text='.rawurlencode($message);
    }

    public static function clinicInquiry(Hospital $clinic, string $locale = 'en'): ?string
    {
        $message = $locale === 'ar'
            ? "مرحباً {$clinic->name}، أود تأكيد موعدي لديكم."
            : "Hello {$clinic->name}, I would like to confirm my appointment.";

        return self::buildUrl($clinic->whatsapp_phone, $message);
    }

    public static function appointmentReminderMessage(Appointment $appointment, Hospital $clinic, string $locale = 'en'): string
    {
        $name = $appointment->patient_name ?: ($locale === 'ar' ? 'عزيزنا المريض' : 'Patient');
        $date = $appointment->appointment_date?->format('Y-m-d') ?? '';
        $time = $appointment->appointment_date?->format('g:i A') ?? '';
        $doctorName = $appointment->doctor?->user?->name ?? '';

        if ($locale === 'ar') {
            return "مرحباً {$name}، نذكّركم بموعدكم في {$clinic->name} يوم {$date} الساعة {$time}".
                ($doctorName ? " مع د. {$doctorName}" : '').
                '. نتمنى لكم يوماً سعيداً!';
        }

        return "Hello {$name}, this is a reminder for your appointment at {$clinic->name} on {$date} at {$time}".
            ($doctorName ? " with Dr. {$doctorName}" : '').
            '. We look forward to seeing you!';
    }

    public static function appointmentReminder(Appointment $appointment, Hospital $clinic, string $locale = 'en'): ?string
    {
        return self::buildUrl(
            $appointment->patient_phone,
            self::appointmentReminderMessage($appointment, $clinic, $locale)
        );
    }

    public static function paymentReceipt(DentalInstallment $installment, Hospital $clinic, string $locale = 'en'): ?string
    {
        $patient = $installment->patient;
        $name = $patient?->name ?? ($locale === 'ar' ? 'عزيزنا المريض' : 'Patient');
        $currency = $clinic->currency ?: 'USD';
        $paid = number_format((float) $installment->paid_amount, 2);
        $remaining = number_format($installment->remaining_amount, 2);
        $receiptNo = $installment->receipt_number ?: ('#'.$installment->id);

        if ($locale === 'ar') {
            $message = "شكراً لك {$name}! تم استلام دفعة بمبلغ {$paid} {$currency} في {$clinic->name}.\n".
                "رقم الإيصال: {$receiptNo}\n".
                "الدفعة: {$installment->installment_number} من {$installment->total_installments}\n".
                "المتبقي على هذه الدفعة: {$remaining} {$currency}";
        } else {
            $message = "Thank you {$name}! We received your payment of {$paid} {$currency} at {$clinic->name}.\n".
                "Receipt #: {$receiptNo}\n".
                "Installment: {$installment->installment_number} of {$installment->total_installments}\n".
                "Remaining on this installment: {$remaining} {$currency}";
        }

        return self::buildUrl($patient?->phone, $message);
    }

    public static function postVisitReviewForPhone(?string $phone, string $name, Hospital $clinic, string $locale = 'en'): ?string
    {
        $reviewUrl = trim((string) $clinic->google_review_url);

        if ($locale === 'ar') {
            $message = "شكراً لزيارتكم {$clinic->name}، {$name}! نتمنى لكم دوام الصحة والعافية.".
                ($reviewUrl !== '' ? "\nيسعدنا تقييمكم على جوجل: {$reviewUrl}" : '');
        } else {
            $message = "Thank you for visiting {$clinic->name}, {$name}! We wish you a healthy smile.".
                ($reviewUrl !== '' ? "\nWe'd love your Google review: {$reviewUrl}" : '');
        }

        return self::buildUrl($phone, $message);
    }

    public static function postVisitReview(User $patient, Hospital $clinic, string $locale = 'en'): ?string
    {
        return self::postVisitReviewForPhone($patient->phone, $patient->name, $clinic, $locale);
    }

    public static function recallReminderMessage(User $patient, Hospital $clinic, string $locale = 'en'): string
    {
        $name = $patient->name ?: ($locale === 'ar' ? 'عزيزنا المريض' : 'Patient');
        $months = (int) ($clinic->recall_interval_months ?: 6);

        if ($locale === 'ar') {
            return "مرحباً {$name}، حان موعد الفحص الدوري وتنظيف الأسنان (كل {$months} أشهر) في {$clinic->name}. يسعدنا تواصلكم لحجز موعدكم القادم!";
        }

        return "Hello {$name}, it's time for your {$months}-month dental checkup and cleaning at {$clinic->name}. We'd love to help you book your next visit!";
    }

    public static function recallReminder(User $patient, Hospital $clinic, string $locale = 'en'): ?string
    {
        return self::buildUrl(
            $patient->phone,
            self::recallReminderMessage($patient, $clinic, $locale)
        );
    }

    public static function paymentLink(DentalInstallment $installment, Hospital $clinic, string $locale = 'en'): ?string
    {
        $phone = $installment->patient?->phone;
        if (! $phone) {
            return null;
        }

        $name = $installment->patient?->name ?? ($locale === 'ar' ? 'عزيزنا المريض' : 'Patient');
        $currency = $clinic->currency ?: 'USD';
        $remaining = number_format($installment->remaining_amount, 2);
        $url = $installment->payment_link_url;

        if ($locale === 'ar') {
            $message = "مرحباً {$name}، يمكنكم سداد المبلغ المتبقي ({$remaining} {$currency}) لدى {$clinic->name} عبر الرابط التالي:\n{$url}";
        } else {
            $message = "Hello {$name}, you can pay your remaining balance of {$remaining} {$currency} at {$clinic->name} using this secure link:\n{$url}";
        }

        return self::buildUrl($phone, $message);
    }

    public static function medicalIntakeLink(User $patient, Hospital $clinic, string $url, string $locale = 'en'): ?string
    {
        $phone = $patient->phone;
        if (! $phone) {
            return null;
        }

        $name = $patient->name;
        if ($locale === 'ar') {
            $message = "مرحباً {$name}، يرجى تعبئة استمارة التاريخ الطبي قبل زيارتكم في {$clinic->name}:\n{$url}";
        } else {
            $message = "Hello {$name}, please complete your pre-visit medical intake form for {$clinic->name} before your appointment:\n{$url}";
        }

        return self::buildUrl($phone, $message);
    }

    public static function labOrderTrackingMessage(DentalLabOrder $order, Hospital $clinic, string $trackingUrl, string $locale = 'en'): string
    {
        $tooth = $order->tooth_number ? "#{$order->tooth_number}" : '-';
        $shade = $order->shade ?: '-';
        $due = $order->due_date?->format('Y-m-d') ?? '-';

        if ($locale === 'ar') {
            return "طلب معمل جديد من {$clinic->name}\n".
                "المادة: {$order->material}\n".
                "السن (FDI): {$tooth}\n".
                "اللون (Shade): {$shade}\n".
                "موعد التسليم: {$due}\n".
                "تحديث حالة الطلب مباشرة (بدون تسجيل دخول):\n{$trackingUrl}";
        }

        return "New Dental Lab Order from {$clinic->name}\n".
            "Material: {$order->material}\n".
            "Tooth (FDI): {$tooth}\n".
            "Shade: {$shade}\n".
            "Due Date: {$due}\n".
            "Update order status directly (no login required):\n{$trackingUrl}";
    }

    public static function labOrderTracking(DentalLabOrder $order, Hospital $clinic, string $trackingUrl, string $locale = 'en'): ?string
    {
        $message = self::labOrderTrackingMessage($order, $clinic, $trackingUrl, $locale);

        return self::buildUrl($order->lab_whatsapp, $message);
    }

    public static function labOrderShareUrl(DentalLabOrder $order, Hospital $clinic, string $trackingUrl, string $locale = 'en'): string
    {
        $message = self::labOrderTrackingMessage($order, $clinic, $trackingUrl, $locale);

        return self::buildShareUrl($order->lab_whatsapp, $message);
    }
}
