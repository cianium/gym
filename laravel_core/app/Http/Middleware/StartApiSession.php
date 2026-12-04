<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Cache\Factory;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Session\SessionManager;

final class StartApiSession extends StartSession
{
    public function __construct(SessionManager $sessions, Factory $cache)
    {
        parent::__construct($sessions, fn () => $cache);
    }

    public function handle($request, Closure $next)
    {
        // Sanctum supplies an encrypted session to first-party requests.
        // Starting it a second time would acquire the same session lock twice.
        return $request->hasSession() ? $next($request) : parent::handle($request, $next);
    }
}
