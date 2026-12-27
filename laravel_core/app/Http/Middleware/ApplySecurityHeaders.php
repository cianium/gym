<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Browser-level protections for public pages and API responses. */
final class ApplySecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        // Do not weaken explicit no-referrer on private downloads and other sensitive responses.
        if (! $response->headers->has('Referrer-Policy')) {
            $response->headers->set('Referrer-Policy', $request->is('api/v1/downloads/*', 'api/v1/orders/*', 'api/orders/*', 'api/v1/customer/*', 'api/v1/payments/*', 'athlete/membership-payment/*')
                ? 'no-referrer' : 'strict-origin-when-cross-origin');
        }
        $response->headers->set('X-Frame-Options', 'DENY');
        // Allow the same-origin team scanner on the authenticated attendance page.
        $publicDocument = $request->is('/', 'profile', 'shop', 'explore', 'contact', 'product/*', 'products/*', 'posts/*');
        $response->headers->set('Permissions-Policy', ($publicDocument || ($request->is('coach/team') && $response->isSuccessful()))
            ? 'camera=(self), microphone=(), geolocation=()'
            : 'camera=(), microphone=(), geolocation=()');
        // The bootstrap endpoint can contain private admin data depending on the
        // session. Never let shared proxies or browsers retain a personalized copy.
        // Apply the same policy to order, authentication and installer APIs.
        if ($request->is('admin', 'admin/*', 'notifications', 'coach/athletes', 'coach/schedule', 'coach/exercises', 'coach/team', 'coach/team/*', 'coach/studio', 'coach/studio/*', 'athlete', 'athlete/*', 'account', 'payment/result', 'api/v1/bootstrap')
            || $request->is('api/v1/admin/*')
            || $request->is('api/v1/auth/*')
            || $request->is('api/v1/athlete/*')
            || $request->is('api/v1/athlete')
            || $request->is('api/v1/customer/*')
            || $request->is('api/v1/downloads/*')
            || $request->is('api/v1/install/*')
            || $request->is('api/v1/payments/*')
            || $request->is('api/v1/orders/*')
            || $request->is('api/orders/*')
            || $request->is('api/checkout')
            || $request->is('api/v1/checkout')) {
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }
        if ($request->is('admin', 'admin/*', 'notifications', 'install', 'install/*', 'athlete', 'athlete/*', 'coach/athletes', 'coach/schedule', 'coach/exercises', 'coach/team', 'coach/team/*', 'coach/studio', 'coach/studio/*', 'account', 'account/*', 'cart', 'checkout', 'payment/*', 'order/*', 'orders/*', 'api/*')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        }
        // Do not introduce an untested CSP that could break the compiled SPA.
        // HSTS must only be enabled by the TLS terminator for HTTPS deployments.
        return $response;
    }
}
