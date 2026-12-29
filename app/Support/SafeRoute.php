<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

class SafeRoute
{
    /**
     * Generate a URL for a named route, returning a harmless fallback when the
     * route is disabled/unregistered (e.g. disabled billing management views).
     */
    public static function to(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        if (! Route::has($name)) {
            return '#';
        }

        try {
            return route($name, $parameters, $absolute);
        } catch (\Throwable) {
            return '#';
        }
    }
}
