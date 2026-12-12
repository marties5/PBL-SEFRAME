<?php

use App\Http\Middleware\AddRequestContextToLogs;
use App\Http\Middleware\EnsureUserHasPermission;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');

        // Tambahkan IP klien ke konteks semua log request (ditampilkan di Log Viewer)
        $middleware->append(AddRequestContextToLogs::class);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'permission' => EnsureUserHasPermission::class,
        ]);

        // Guest ke halaman login, user yang sudah login ke dashboard
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));

        // Webhook Midtrans tidak membawa token CSRF; keaslian dijaga lewat signature SHA512.
        $middleware->validateCsrfTokens(except: ['midtrans/notification']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->report(function (Throwable $e): void {
            if (app()->runningUnitTests() && ! config('logging.report_in_tests', false)) {
                return;
            }

            // Abaikan error HTTP 4xx biasa (404, 403, 419, 422, 429); catat semua 5xx & exception tak tertangani
            if ($e instanceof HttpExceptionInterface && $e->getStatusCode() < 500) {
                return;
            }

            $request = app()->bound('request') ? request() : null;
            $user = $request?->user();

            $context = [
                'ip' => $request?->ip() ?? '-',
                'method' => $request?->method() ?? 'CLI',
                'url' => $request?->fullUrl() ?? '-',
                'route' => $request?->route()?->getName() ?? '-',
                'user_id' => $user?->id,
                'user_email' => $user?->email,
                'exception' => $e::class,
                'file' => $e->getFile().':'.$e->getLine(),
            ];

            try {
                Log::channel('single')->error('[APP ERROR] '.$e->getMessage(), $context + [
                    'trace' => mb_substr($e->getTraceAsString(), 0, 4000),
                ]);
            } catch (Throwable) {
                // Jangan menimpa exception asli jika file log gagal ditulis
            }
        });
    })->create();
