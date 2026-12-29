<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Permission;
use Illuminate\Console\Command;

class GrantPermissionsToSubUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'grant:permissions {email : The sub-user email address} {permissions?* : Permission IDs/names to grant} {--force : Skip interactive confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Grant explicit, non-restricted permissions to a sub-user (requires confirmation)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $selected = (array) $this->argument('permissions');

        $user = User::where('email', $email)->first();

        if (!$user) {
            $this->error("User with email '{$email}' not found.");
            return self::FAILURE;
        }

        if (!$user->isSubUser()) {
            $this->error('User is not a sub-user.');
            return self::FAILURE;
        }

        $parentUser = $user->parentUser;
        if (!$parentUser) {
            $this->error('Parent user not found.');
            return self::FAILURE;
        }

        $availablePermissions = Permission::where('is_restricted', false)
            ->whereNotIn('id', $user->permissions->pluck('id'))
            ->get();

        if ($availablePermissions->isEmpty()) {
            $this->info('User already has all available permissions.');
            return self::SUCCESS;
        }

        $toGrant = collect();

        if (!empty($selected)) {
            foreach ($selected as $choice) {
                if (is_numeric($choice)) {
                    $permission = $availablePermissions->firstWhere('id', (int) $choice);
                } else {
                    $permission = $availablePermissions->first(
                        fn ($p) => $p->name === $choice || strcasecmp($p->display_name ?? '', $choice) === 0
                    );
                }

                if ($permission) {
                    $toGrant->push($permission);
                } else {
                    $this->warn("Skipping unknown or unavailable permission: {$choice}");
                }
            }
        } else {
            $this->info('Available permissions to grant:');
            foreach ($availablePermissions as $index => $permission) {
                $this->info(($index + 1) . ". {$permission->display_name} ({$permission->category})");
            }

            $choice = $this->ask('Enter permission numbers to grant (comma-separated)');
            foreach (array_map('trim', explode(',', (string) $choice)) as $choiceIndex) {
                if (is_numeric($choiceIndex) && isset($availablePermissions[$choiceIndex - 1])) {
                    $toGrant->push($availablePermissions[$choiceIndex - 1]);
                }
            }
        }

        if ($toGrant->isEmpty()) {
            $this->warn('No permissions selected. Aborting.');
            return self::FAILURE;
        }

        if (! $this->option('force')) {
            $names = $toGrant->pluck('display_name')->implode(', ');
            if (! $this->confirm("Grant [{$names}] to {$user->email}?", false)) {
                $this->warn('Aborted. No changes made.');
                return self::FAILURE;
            }
        }

        foreach ($toGrant as $permission) {
            $granted = $user->grantPermission($permission, $parentUser);
            if ($granted) {
                $this->info("Granted: {$permission->display_name}");
            } else {
                $this->warn("Failed to grant: {$permission->display_name}");
            }
        }

        $this->info("\nCurrent permissions for {$user->name}:");
        $user->refresh();
        foreach ($user->permissions as $permission) {
            $this->info("• {$permission->display_name} ({$permission->category})");
        }

        return self::SUCCESS;
    }
}
