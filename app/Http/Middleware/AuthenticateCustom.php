<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\JwtService;
use App\Models\User;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class AuthenticateCustom
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('OPTIONS')) {
            return response('', 200)
                ->header('Access-Control-Allow-Origin', '*')
                ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
                ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With');
        }

        // 1. Clear any cached user state from previous requests (critical for testing)
        Auth::forgetUser();
        
        $sanctumGuard = Auth::guard('sanctum');
        if (method_exists($sanctumGuard, 'setRequest')) {
            $sanctumGuard->setRequest($request);
        }
        if (method_exists($sanctumGuard, 'forgetUser')) {
            $sanctumGuard->forgetUser();
        }

        // 2. Try token in Authorization header
        $authorization = $request->header('Authorization');
        if ($authorization && str_starts_with($authorization, 'Bearer ')) {
            $token = substr($authorization, 7);
            
            // Check if it's a JWT (JWT has 3 parts separated by dots)
            if (count(explode('.', $token)) === 3) {
                $payload = JwtService::validateToken($token);
                if ($payload) {
                    $user = User::find($payload['sub']);
                    if ($user) {
                        Auth::setUser($user);
                        $request->setUserResolver(fn() => $user);
                        return $next($request);
                    }
                }
            } else {
                // Try Sanctum
                if ($sanctumGuard->check()) {
                    $user = $sanctumGuard->user();
                    Auth::setUser($user);
                    $request->setUserResolver(fn() => $user);
                    return $next($request);
                }
            }
        }

        // 3. Try default guard (for actingAs in tests)
        if (Auth::check()) {
            $user = Auth::user();
            $request->setUserResolver(fn() => $user);
            return $next($request);
        }

        return response()->json(['message' => 'Unauthenticated.'], 401);
    }
}
