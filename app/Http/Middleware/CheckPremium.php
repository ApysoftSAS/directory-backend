<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckPremium
{
    public function handle(Request $request, Closure $next)
    {
        $business = $request->route('business');

        if (!$business || !$business->isPremium()) {
            return response()->json([
                'success' => false,
                'message' => 'Este recurso es solo para negocios premium'
            ], 403);
        }

        return $next($request);
    }
}
