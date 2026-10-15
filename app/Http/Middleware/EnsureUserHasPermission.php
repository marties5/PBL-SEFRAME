<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    /**
     * Handle an incoming request.
     * Menerima satu atau beberapa permission: e.g. permission:photos.view,photos.read
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(401, 'Silakan login terlebih dahulu.');
        }

        // Jika user memiliki salah satu dari permission yang diizinkan
        if (! $user->hasAnyPermission(...$permissions)) {
            abort(403, 'Anda tidak memiliki hak akses (permission) untuk melakukan tindakan ini.');
        }

        return $next($request);
    }
}
