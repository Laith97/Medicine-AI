<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class VerifyUserEmail extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:verify-email {email : The email address of the user to verify} {--force : Skip interactive confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verify a single user email address (requires explicit user and confirmation)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = (string) $this->argument('email');

        $user = User::where('email', $email)->first();

        if (!$user) {
            $this->error("User with email '{$email}' not found.");
            return self::FAILURE;
        }

        if ($user->email_verified_at) {
            $this->info("User '{$email}' is already verified (verified at: {$user->email_verified_at->format('Y-m-d H:i:s')})");
            return self::SUCCESS;
        }

        if (! $this->option('force')) {
            if (! $this->confirm("Verify email address for '{$email}' (user #{$user->id})?", false)) {
                $this->warn('Aborted. No changes made.');
                return self::FAILURE;
            }
        }

        $user->update(['email_verified_at' => now()]);
        $this->info("User '{$email}' has been verified successfully!");

        return self::SUCCESS;
    }
}
