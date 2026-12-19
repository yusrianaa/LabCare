<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->active) {
            return response()->json([
                'message' => 'Akun ini dinonaktifkan.',
            ], 403);
        }

        return $next($request);
    }
}
