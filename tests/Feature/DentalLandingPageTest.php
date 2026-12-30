<?php

use Illuminate\Support\Facades\Route;

it('renders the public dental clinic landing page for guests', function () {
    $response = $this->get('/dental-clinic');

    $response->assertOk();
    $response->assertSee('MedCura Dental', false);
    $response->assertSee('id="dental-landing-root"', false);
    $response->assertSee('data-monthly-price=', false);
    $response->assertSee('medcura-ai-logo-transparent.png', false);
});

it('registers the dental landing route without touching the workspace route', function () {
    expect(Route::has('dental.landing'))->toBeTrue();
    expect(route('dental.landing', [], false))->toBe('/dental-clinic');
    expect(Route::has('dental.today'))->toBeTrue();
});

it('falls back to the contact page when no support WhatsApp number is configured', function () {
    config(['services.dental.support_whatsapp' => null]);

    $response = $this->get('/dental-clinic');

    $response->assertOk();
    $response->assertSee('data-whatsapp-url="'.route('contact').'"', false);
});

it('uses a wa.me link when a support WhatsApp number is configured', function () {
    config(['services.dental.support_whatsapp' => '+962 790 000 000']);

    $response = $this->get('/dental-clinic');

    $response->assertOk();
    $response->assertSee('data-whatsapp-url="https://wa.me/962790000000?text=', false);
});
