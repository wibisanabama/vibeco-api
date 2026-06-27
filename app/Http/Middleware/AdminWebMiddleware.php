<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Admin;
use Symfony\Component\HttpFoundation\Response;

class AdminWebMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check() || !(Auth::user()->userable instanceof Admin)) {
            return redirect()->route('admin.login')->withErrors([
                'email' => 'Please login as an Admin to access this area.'
            ]);
        }

        return $next($request);
    }
}
