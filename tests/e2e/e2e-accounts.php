<?php

/**
 * Provisions isolated dev-DB accounts used by the comprehensive Playwright E2E suite.
 * Run from the project root: php tests/e2e/e2e-accounts.php
 */

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Admin;
use App\Models\Doctor;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

$password = Hash::make('Password123!');

foreach (['doctor', 'patient', 'admin', 'hospital_admin'] as $role) {
    $email = "e2e-{$role}@medcura.test";
    $user = User::firstOrCreate(
        ['email' => $email],
        [
            'name' => 'E2E '.ucfirst(str_replace('_', ' ', $role)),
            'password' => $password,
            'role' => $role,
            'email_verified_at' => now(),
            'subscription_active' => true,
        ]
    );

    if ($role === 'doctor' && ! $user->doctor) {
        $specialty = Specialty::first() ?? Specialty::factory()->create();
        Doctor::firstOrCreate(
            ['user_id' => $user->id],
            [
                'specialty_id' => $specialty->id,
                'license_number' => 'E2E-'.$user->id,
                'is_verified' => true,
                'is_active' => true,
            ]
        );
    }
}

Admin::firstOrCreate(
    ['email' => 'e2e-superadmin@medcura.test'],
    ['name' => 'E2E Super Admin', 'password' => $password]
);

echo "E2E accounts ready\n";
