<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireApiToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->bearerToken();

        if (!$header) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // hashed token check (if you generate plain tokens, store hashed with hash check)

        if ( $request->bearerToken() && Auth::guard('sanctum')->user() ) {
            Auth::setUser(Auth::guard('sanctum')->user());
        }
        else{
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
