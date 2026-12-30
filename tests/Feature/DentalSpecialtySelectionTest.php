<?php

use App\Enums\Dental\DentalSpecialtySlug;
use App\Models\Admin;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

uses(RefreshDatabase::class);

test('dental specialties are seeded for specialty pickers', function () {
    foreach (DentalSpecialtySlug::values() as $slug) {
        expect(Specialty::where('slug', $slug)->exists())->toBeTrue("Missing specialty slug: {$slug}");
    }
});

test('every medical specialty dropdown offers dental options', function () {
    $views = [
        'auth/register.blade.php',
        'auth/register-choice.blade.php',
        'admin/users/create.blade.php',
        'admin/users/edit.blade.php',
        'hospital-admin/doctors/create.blade.php',
        'hospital-admin/doctors/edit.blade.php',
        'settings.blade.php',
    ];

    foreach ($views as $view) {
        $contents = file_get_contents(resource_path('views/'.$view));
        foreach (['Dentist', 'Dentistry', 'Dental'] as $option) {
            expect($contents)->toContain('value="'.$option.'"');
        }
    }
});

test('admin can create a dentist and login lands in dental clinic mode', function () {
    $admin = Admin::factory()->create();
    $this->actingAs($admin, 'admin');

    $this->get('/admin/users/create')
        ->assertOk()
        ->assertSee('value="Dentist"', false)
        ->assertSee('value="Dentistry"', false)
        ->assertSee('value="Dental"', false);

    $this->post('/admin/users', [
        'name' => 'Dr. Dental',
        'email' => 'dr.dental@medcura.test',
        'phone' => '+15551234567',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'role' => 'doctor',
        'specialty_select' => 'Dentist',
        'specialty' => 'Dentist',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $doctor = User::where('email', 'dr.dental@medcura.test')->firstOrFail();
    expect($doctor->setting->specialty)->toBe('Dentist')
        ->and($doctor->doctor->specialty->slug)->toBe('dentist')
        ->and($doctor->isDentalClinicUser())->toBeTrue();

    Auth::guard('admin')->logout();
    Auth::guard('web')->logout();
    Auth::shouldUse('web');

    $this->post('/login', [
        'email' => 'dr.dental@medcura.test',
        'password' => 'Password123!',
    ])->assertRedirect('/dental/today');

    $doctor->refresh();
    expect($doctor->hospital)->not->toBeNull()
        ->and($doctor->hospital->isDental())->toBeTrue()
        ->and($doctor->hospital->dentalProcedures()->count())->toBe(8);

    foreach (['/dental/today', '/dental/patients', '/dental/appointments', '/dental/chart', '/dental/finance', '/dental/settings/procedures'] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertSee('medcura-ai-logo-transparent.png', false);
    }
});
