<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdminPenandaan
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->canManagePenandaan()) {
            abort(403, 'Akses terbatas untuk Administrator Pengawasan Penandaan.');
        }

        return $next($request);
    }
}
