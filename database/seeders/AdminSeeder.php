<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = env('ADMIN_SEED_EMAIL', 'admin@medical.com');
        $password = env('ADMIN_SEED_PASSWORD');

        if (empty($password)) {
            $password = Str::random(24);
            $generated = true;
        } else {
            $generated = false;
        }

        $admin = Admin::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'System Administrator',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]
        );

        if ($admin->wasRecentlyCreated) {
            if ($generated) {
                $this->command->warn("Admin user created ({$email}) with generated password. Rotate or set ADMIN_SEED_PASSWORD.");
            } else {
                $this->command->info("Admin user created ({$email}).");
            }
        } else {
            $this->command->info("Admin user already exists ({$email}).");
        }
    }
}
