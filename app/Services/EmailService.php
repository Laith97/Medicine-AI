<?php

namespace App\Services;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EmailService
{
    public function sendEmail($to, $subject, $view, $data = [])
    {
        $originalMailConfig = config('mail');
        $activeMailer = (string) config('mail.default', 'smtp');

        // Always respect Laravel's configured array/log mailers (and testing env) without opening SMTP sockets
        if (in_array($activeMailer, ['array', 'log'], true) || app()->environment('testing')) {
            try {
                $this->dispatchMail($to, $subject, $view, $data);
                return true;
            } catch (\Throwable $e) {
                Log::warning('Failed to send email using configured mailer', [
                    'mailer' => $activeMailer,
                    'to' => $to,
                    'view' => $view,
                    'error' => $e->getMessage(),
                ]);
                return false;
            }
        }

        // Build mailer attempts from config only (never hardcoded credentials or raw environment calls)
        $attempts = [
            $activeMailer => null,
        ];

        $sendmailPath = config('mail.mailers.sendmail.path');
        if ($activeMailer !== 'sendmail' && !empty($sendmailPath) && is_executable(explode(' ', $sendmailPath)[0])) {
            $attempts['sendmail'] = $sendmailPath;
        }

        $lastError = null;
        try {
            foreach ($attempts as $mailerName => $path) {
                try {
                    if ($mailerName === 'sendmail' && $path !== null) {
                        Config::set('mail.default', 'sendmail');
                        Config::set('mail.mailers.sendmail.path', $path);
                        app()->forgetInstance('mailer');
                    }

                    $this->dispatchMail($to, $subject, $view, $data);
                    Log::info('Email sent successfully', [
                        'mailer' => $mailerName,
                        'to' => $to,
                        'view' => $view,
                    ]);
                    return true;
                } catch (\Throwable $e) {
                    $lastError = $e->getMessage();
                    Log::warning('Failed to send email attempt', [
                        'mailer' => $mailerName,
                        'to' => $to,
                        'view' => $view,
                        'error' => $lastError,
                    ]);
                    Config::set('mail', $originalMailConfig);
                    app()->forgetInstance('mailer');
                }
            }
        } finally {
            Config::set('mail', $originalMailConfig);
            app()->forgetInstance('mailer');
        }

        Log::error('Failed to send email after all configured attempts', [
            'to' => $to,
            'subject' => $subject,
            'view' => $view,
            'last_error' => $lastError,
        ]);

        return false;
    }

    private function dispatchMail($to, $subject, $view, $data = []): void
    {
        $fromAddress = config('mail.from.address');
        $fromName = config('mail.from.name', config('app.name'));

        Mail::send($view, $data, function ($message) use ($to, $subject, $fromAddress, $fromName) {
            $message->to($to);
            $message->subject($subject);
            if ($fromAddress) {
                $message->from($fromAddress, $fromName);
                $message->returnPath($fromAddress);
            }

            $message->getHeaders()
                ->addTextHeader('X-Mailer', 'MedCura AI System')
                ->addTextHeader('X-Priority', '3')
                ->addTextHeader('X-Auto-Response-Suppress', 'OOF, DR, RN, NRN');
        });
    }
}
