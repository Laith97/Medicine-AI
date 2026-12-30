<?php

test('dental workspace uses MedCura colors and logo instead of generic blue theme', function () {
    $resources = __DIR__.'/../../../resources';
    $paths = array_merge(
        glob($resources.'/views/dental/*') ?: [],
        glob($resources.'/views/dental/*/*') ?: [],
        glob($resources.'/views/livewire/dental/*') ?: [],
        glob($resources.'/js/dental/*') ?: [],
        glob($resources.'/js/dental/components/*') ?: [],
        [$resources.'/views/layouts/dental.blade.php', $resources.'/css/dental.css']
    );

    foreach ($paths as $path) {
        if (! is_file($path)) {
            continue;
        }

        $contents = file_get_contents($path);
        expect($contents)->not->toMatch('/sky-(50|100|200|300|400|500|600|700|800|900)|#0ea5e9|#0284c7|#0369a1/i', $path.' still uses non-brand blue');
    }

    $layout = file_get_contents($resources.'/views/layouts/dental.blade.php');
    expect($layout)->toContain('medcura-ai-logo-transparent.png')
        ->toContain('medcura-ai-favicon.png')
        ->toContain('bg-primary-50')
        ->toContain('text-primary-700');
});
