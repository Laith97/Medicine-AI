<?php

namespace App\Console\Commands;

use App\Models\Hospital;
use App\Services\Dental\DentalReminderService;
use Illuminate\Console\Command;

class SendDentalReminders extends Command
{
    protected $signature = 'dental:send-reminders
        {--clinic= : Specific dental clinic ID}
        {--dry-run : Preview reminders without sending}';

    protected $description = 'Send automated 24-hour dental appointment reminders via SMS.';

    public function handle(DentalReminderService $reminderService): int
    {
        $onlyClinic = null;
        if ($clinicId = $this->option('clinic')) {
            $onlyClinic = Hospital::query()
                ->where('clinic_type', 'dental')
                ->find($clinicId);

            if (! $onlyClinic) {
                $this->error("Dental clinic #{$clinicId} not found.");

                return self::FAILURE;
            }
        }

        $dryRun = (bool) $this->option('dry-run');
        $result = $reminderService->sendUpcomingAppointmentReminders($onlyClinic, $dryRun);

        $prefix = $dryRun ? '[DRY RUN] ' : '';
        $this->info(sprintf(
            '%sDental reminders complete: checked=%d, sent=%d, failed=%d, skipped=%d',
            $prefix,
            $result['checked'],
            $result['sent'],
            $result['failed'],
            $result['skipped']
        ));

        return self::SUCCESS;
    }
}
