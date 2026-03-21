<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Fruitcake\LaravelDebugbar\Facades\Debugbar;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ConfigureDebugTooling
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->shouldEnableDebugbar($request) && ! $request->expectsJson()) {
            Debugbar::enable();
        } else {
            Debugbar::disable();
        }

        return $next($request);
    }

    protected function shouldEnableDebugbar(Request $request): bool
    {
        if (app()->environment(['local', 'development'])) {
            return true;
        }

        if (! config('platform.debugbar.production_enabled')) {
            return false;
        }

        /** @var User|null $user */
        $user = $request->user();

        if (! $user instanceof User) {
            return false;
        }

        return $user->role?->isBackoffice() === true;
    }
}
