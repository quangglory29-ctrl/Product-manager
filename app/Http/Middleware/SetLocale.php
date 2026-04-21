<?php

namespace App\Http\Middleware;

use Closure;

class SetLocale
{
    public function handle($request, Closure $next)
    {
        $locale = $request->route('locale');

        if (!in_array($locale, ['en', 'vi'])) {
            $locale = 'en';
        }

        app()->setLocale($locale);

        return $next($request);
    }
}