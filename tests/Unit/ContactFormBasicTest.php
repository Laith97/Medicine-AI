<?php

test('contact controller can be created', function () {
    $controller = new \App\Http\Controllers\ContactController();
    expect($controller)->toBeInstanceOf(\App\Http\Controllers\ContactController::class);
});

test('contact controller uses configured recipients instead of hardcoded personal emails', function () {
    $source = file_get_contents(__DIR__ . '/../../app/Http/Controllers/ContactController.php');

    expect($source)->toContain("config('mail.contact_recipients'");
    expect($source)->not->toContain('laythfares99@gmail.com');
    expect($source)->not->toContain('malikqattom@gmail.com');
});
