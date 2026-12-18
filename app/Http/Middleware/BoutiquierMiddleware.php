<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BoutiquierMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user() || !$request->user()->isBoutiquier()) {
            return response()->json([
                'status' => 403,
                'data' => null,
                'message' => 'Acces reserve aux boutiquiers',
            ], 403);
        }

        return $next($request);
    }
}