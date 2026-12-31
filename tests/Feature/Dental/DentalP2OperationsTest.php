<?php

use App\Enums\Dental\DentalStaffRole;
use App\Models\Dental\DentalInventoryItem;
use App\Models\Dental\DentalSterilizationLog;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('manages inventory items, stock adjustments, low-stock alerts, and tenant isolation', function () {
    $clinic = Hospital::factory()->dental()->create(['name' => 'Ops Dental']);
    $otherClinic = Hospital::factory()->dental()->create(['name' => 'Other Ops Dental']);
    $owner = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    $otherOwner = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $otherClinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    Doctor::factory()->create(['user_id' => $owner->id, 'is_active' => true]);
    Doctor::factory()->create(['user_id' => $otherOwner->id, 'is_active' => true]);

    $this->actingAs($owner)->post(route('dental.operations.inventory.store'), [
        'name' => 'Lidocaine Carpules',
        'sku' => 'LIDO-2',
        'category' => 'anesthetics',
        'unit' => 'box',
        'quantity' => 3,
        'reorder_level' => 5,
        'unit_cost' => 25,
        'expires_at' => now()->addDays(15)->toDateString(),
    ])->assertRedirect();

    $item = DentalInventoryItem::forClinic($clinic)->firstOrFail();
    expect($item->isLowStock())->toBeTrue()
        ->and($item->isExpiringSoon())->toBeTrue();

    // Adjust +4 -> 7 (no longer low stock)
    $this->actingAs($owner)->post(route('dental.operations.inventory.adjust', $item), ['delta' => 4])->assertRedirect();
    expect((float) $item->fresh()->quantity)->toBe(7.0)
        ->and($item->fresh()->isLowStock())->toBeFalse();

    // Clamp at 0 when adjusting below zero
    $this->actingAs($owner)->post(route('dental.operations.inventory.adjust', $item), ['delta' => -20])->assertRedirect();
    expect((float) $item->fresh()->quantity)->toBe(0.0);

    // Cross-clinic isolation
    $this->actingAs($otherOwner)->post(route('dental.operations.inventory.adjust', $item), ['delta' => 5])->assertForbidden();
    $this->actingAs($otherOwner)->delete(route('dental.operations.inventory.destroy', $item))->assertForbidden();
});

it('logs autoclave sterilization cycles, auto-fails/quarantines on indicator failure, streams PDF, and enforces role permissions', function () {
    $clinic = Hospital::factory()->dental()->create(['name' => 'Sterile Dental']);
    $owner = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    Doctor::factory()->create(['user_id' => $owner->id, 'is_active' => true]);

    $dentalAssistant = User::create([
        'name' => 'Sterile Assistant',
        'email' => 'sterile.da@medcura.test',
        'password' => 'Password123!',
        'role' => 'doctor',
        'parent_user_id' => $owner->id,
        'sub_user_role' => DentalStaffRole::DentalAssistant->value,
        'is_sub_user' => true,
        'hospital_id' => $clinic->id,
        'email_verified_at' => now(),
    ]);
    $dentalAssistant->is_active = true;
    $dentalAssistant->save();

    $unknown = User::create([
        'name' => 'Unknown Assistant',
        'email' => 'unknown.ops@medcura.test',
        'password' => 'Password123!',
        'role' => 'doctor',
        'parent_user_id' => $owner->id,
        'sub_user_role' => 'assistant',
        'is_sub_user' => true,
        'hospital_id' => $clinic->id,
        'email_verified_at' => now(),
    ]);
    $unknown->is_active = true;
    $unknown->save();

    // Unknown 'assistant' role stays 403
    $this->actingAs($unknown)->get(route('dental.operations.index'))->assertForbidden();

    // Dental Assistant can log sterilization cycle
    $this->actingAs($dentalAssistant)->post(route('dental.operations.sterilization.store'), [
        'autoclave_name' => 'Statim B',
        'cycle_number' => 'CYC-001',
        'cycle_type' => 'class_b',
        'temperature_c' => 134.0,
        'pressure_bar' => 2.10,
        'duration_minutes' => 18,
        'chemical_indicator' => 'pass',
        'biological_indicator' => 'pending',
        'load_contents' => 'Surgical cassette #1',
    ])->assertRedirect();

    $log1 = DentalSterilizationLog::where('cycle_number', 'CYC-001')->firstOrFail();
    expect($log1->status)->toBe('passed');

    // Failed bio indicator quarantines the cycle
    $this->actingAs($owner)->patch(route('dental.operations.sterilization.bio', $log1), [
        'biological_indicator' => 'fail',
    ])->assertRedirect();
    expect($log1->fresh()->status)->toBe('quarantined');

    // Failed chemical indicator marks cycle failed immediately
    $this->actingAs($owner)->post(route('dental.operations.sterilization.store'), [
        'autoclave_name' => 'Statim B',
        'cycle_number' => 'CYC-002',
        'cycle_type' => 'class_b',
        'temperature_c' => 131.0,
        'pressure_bar' => 1.90,
        'duration_minutes' => 12,
        'chemical_indicator' => 'fail',
        'biological_indicator' => 'pending',
        'load_contents' => 'Handpieces pack',
    ])->assertRedirect();
    expect(DentalSterilizationLog::where('cycle_number', 'CYC-002')->firstOrFail()->status)->toBe('failed');

    // Compliance PDF streams cleanly
    $this->actingAs($owner)->get(route('dental.operations.sterilization.pdf'))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});
