<?php

use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;
use App\Services\Dental\DentalTranscriptionService;
use App\Services\OpenAIClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->clinic = Hospital::factory()->dental()->create(['name' => 'Dictation Dental']);
    $this->doctorUser = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $this->clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    Doctor::factory()->create(['user_id' => $this->doctorUser->id, 'is_active' => true]);
});

it('returns the transcript for an uploaded dictation clip', function () {
    $this->mock(DentalTranscriptionService::class, function ($mock) {
        $mock->shouldReceive('available')->once()->andReturn(true);
        $mock->shouldReceive('transcribe')->once()->andReturn('Patient reports pain on tooth 16.');
    });

    $file = UploadedFile::fake()->create('note.webm', 120, 'audio/webm');

    $this->actingAs($this->doctorUser)
        ->post(route('dental.notes.transcribe'), ['audio' => $file, 'language' => 'en'], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJson([
            'success' => true,
            'transcript' => 'Patient reports pain on tooth 16.',
        ]);
});

it('returns 503 when transcription is not configured', function () {
    $this->mock(DentalTranscriptionService::class, function ($mock) {
        $mock->shouldReceive('available')->once()->andReturn(false);
    });

    $file = UploadedFile::fake()->create('note.webm', 120, 'audio/webm');

    $this->actingAs($this->doctorUser)
        ->post(route('dental.notes.transcribe'), ['audio' => $file], ['Accept' => 'application/json'])
        ->assertStatus(503)
        ->assertJson(['success' => false]);
});

it('returns 422 when the provider returns an empty transcript or the file is invalid', function () {
    $this->mock(DentalTranscriptionService::class, function ($mock) {
        $mock->shouldReceive('available')->once()->andReturn(true);
        $mock->shouldReceive('transcribe')->once()->andReturn('');
    });

    $file = UploadedFile::fake()->create('note.webm', 120, 'audio/webm');

    $this->actingAs($this->doctorUser)
        ->post(route('dental.notes.transcribe'), ['audio' => $file], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJson(['success' => false]);

    $oversized = UploadedFile::fake()->create('huge.webm', 30000, 'audio/webm');

    $this->actingAs($this->doctorUser)
        ->post(route('dental.notes.transcribe'), ['audio' => $oversized], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('audio');
});

it('denies note dictation to receptionists', function () {
    $receptionist = User::create([
        'name' => 'Desk Dictation',
        'email' => 'desk.dictation@medcura.test',
        'password' => 'Password123!',
        'role' => 'doctor',
        'parent_user_id' => $this->doctorUser->id,
        'sub_user_role' => 'receptionist',
        'is_sub_user' => true,
        'hospital_id' => $this->clinic->id,
        'is_active' => true,
    ]);

    $file = UploadedFile::fake()->create('note.webm', 120, 'audio/webm');

    $this->actingAs($receptionist)
        ->post(route('dental.notes.transcribe'), ['audio' => $file], ['Accept' => 'application/json'])
        ->assertForbidden();
});

it('passes auto language as null to the GPT-4o fallback instead of Arabic', function () {
    $fake = \Mockery::mock(OpenAIClient::class);
    $fake->shouldReceive('transcribeAudio')
        ->once()
        ->with(\Mockery::type('string'), null)
        ->andReturn(null);
    $fake->shouldReceive('transcribeAndDiarizeWithGPT4o')
        ->once()
        ->with(\Mockery::type('string'), null)
        ->andReturn([['speaker_tag' => 1, 'text' => 'Patient reports pain.']]);

    $service = new DentalTranscriptionService($fake);
    $file = UploadedFile::fake()->create('note.webm', 120, 'audio/webm');

    expect($service->transcribe($file, 'auto'))->toBe('Patient reports pain.');
});

it('rejects non-audio uploads on dictation', function () {
    $file = UploadedFile::fake()->create('note.txt', 1, 'text/plain');

    $this->actingAs($this->doctorUser)
        ->post(route('dental.notes.transcribe'), ['audio' => $file, 'language' => 'en'], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('audio');
});
