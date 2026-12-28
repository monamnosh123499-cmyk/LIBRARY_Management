<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user() || $request->user()->role !== 'library_owner') {
            abort(403, 'غير مصرّح لك بالوصول إلى هذه الصفحة.');
        }

        return $next($request);
    }
}
