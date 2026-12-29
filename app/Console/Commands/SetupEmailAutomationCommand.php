<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class SetupEmailAutomationCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'setup:email-automation {--show-only}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Setup automated email system with cron jobs';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $showOnly = $this->option('show-only');

        $this->info('🚀 Email Automation Setup');
        $this->newLine();

        $projectPath = base_path();

        // Cron job commands
        $cronJobs = [
            [
                'schedule' => '0 */6 * * *',
                'command' => "cd $projectPath && php artisan subscriptions:process-lifecycle >> /dev/null 2>&1",
                'description' => 'Process subscription lifecycle (every 6 hours)'
            ],
            [
                'schedule' => '0 2 * * *',
                'command' => "cd $projectPath && php artisan email:monitor >> /dev/null 2>&1",
                'description' => 'Monitor email system health (daily at 2 AM)'
            ]
        ];

        if ($showOnly) {
            $this->info('📋 Cron Jobs to Add:');
            $this->newLine();

            foreach ($cronJobs as $job) {
                $this->line("# {$job['description']}");
                $this->line("{$job['schedule']} {$job['command']}");
                $this->newLine();
            }

            $this->info('📝 To add these cron jobs manually:');
            $this->line('1. Run: crontab -e');
            $this->line('2. Add the above lines to your crontab');
            $this->line('3. Save and exit');
        } else {
            if (PHP_OS_FAMILY === 'Windows') {
                $this->warn('⚠️  crontab is not available on Windows. Use Task Scheduler or run with --show-only to view the jobs.');
                return 1;
            }

            $this->info('⚙️  Setting up cron jobs...');

            // Get current crontab via Process (no shell)
            $currentCrontab = $this->readCrontab();

            $newCrontab = $currentCrontab !== null ? $currentCrontab : '';
            if (trim($newCrontab) === '') {
                $newCrontab .= "# MedCura AI - Email Automation Cron Jobs\n";
            }

            $added = 0;
            foreach ($cronJobs as $job) {
                if (strpos($currentCrontab ?? '', $job['command']) === false) {
                    $newCrontab .= "\n# {$job['description']}\n";
                    $newCrontab .= "{$job['schedule']} {$job['command']}\n";
                    $added++;
                } else {
                    $this->warn("⚠️  Cron job already exists: {$job['description']}");
                }
            }

            if ($added > 0) {
                $tempFile = tempnam(sys_get_temp_dir(), 'crontab');
                if ($tempFile === false) {
                    $this->error('❌ Failed to create temporary crontab file');
                    return 1;
                }

                try {
                    file_put_contents($tempFile, $newCrontab);
                    $process = new Process(['crontab', $tempFile], null, null, null, 15);
                    $process->run();

                    if ($process->isSuccessful()) {
                        $this->info("✅ Successfully added $added cron job(s)!");
                    } else {
                        $this->error('❌ Failed to update crontab: ' . trim($process->getErrorOutput() ?: $process->getOutput()));
                        return 1;
                    }
                } finally {
                    if (file_exists($tempFile)) {
                        @unlink($tempFile);
                    }
                }
            } else {
                $this->info('ℹ️  All cron jobs already exist.');
            }
        }

        $this->newLine();
        $this->info('🧪 Testing Commands:');
        $this->line('# Test the automation system');
        $this->line('php artisan test:email-automation --period=grace');
        $this->line('php artisan test:email-automation --period=warning');
        $this->line('php artisan test:email-automation --period=restrict');
        $this->newLine();
        $this->line('# Test with existing user');
        $this->line('php artisan test:email-automation --user-id=65 --period=grace --reset');
        $this->newLine();
        $this->line('# Manual processing');
        $this->line('php artisan subscriptions:process-lifecycle');
        $this->newLine();
        $this->line('# Monitor system');
        $this->line('php artisan email:monitor');

        if (PHP_OS_FAMILY !== 'Windows') {
            $this->newLine();
            $this->info('📊 Current Cron Jobs:');
            $currentJobs = $this->readCrontab();
            $this->line($currentJobs !== null && trim($currentJobs) !== '' ? $currentJobs : 'No cron jobs found');
        }

        return 0;
    }

    /**
     * Read current user crontab safely without shell execution.
     */
    private function readCrontab(): ?string
    {
        try {
            $process = new Process(['crontab', '-l'], null, null, null, 10);
            $process->run();

            if ($process->isSuccessful()) {
                return $process->getOutput();
            }
        } catch (\Throwable $e) {
            // crontab not installed or unavailable
        }

        return null;
    }
}
