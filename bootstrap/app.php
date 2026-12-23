<?php

use App\Http\Middleware\AskSecondStep;
use App\Http\Middleware\CachePublicPage;
use App\Http\Middleware\CaptureAttribution;
use App\Http\Middleware\EnsureEmailIsVerifiedWhenRequired;
use App\Http\Middleware\HandleRedirects;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetCurrency;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Shared hosting sits behind Hostinger's proxy/CDN.
        $middleware->trustProxies(at: '*');
        $middleware->append(SecurityHeaders::class);
        // Pixel cookies are read server-side for Conversions API; keep them unencrypted.
        $middleware->encryptCookies(except: ['_fbp', '_fbc', '_ttp', '_ga', 'gx_currency']);
        $middleware->validateCsrfTokens(except: ['payment/eps/*', 'api/*', 'checkout/continue/*/stop', 'm/u/*', 'promo/*']);
        $middleware->alias(['verified.when_required' => EnsureEmailIsVerifiedWhenRequired::class]);
        $middleware->appendToGroup('site', [HandleRedirects::class, SetLocale::class, AskSecondStep::class, SetCurrency::class, CaptureAttribution::class, CachePublicPage::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
