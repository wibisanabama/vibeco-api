<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Admin;

class EnsureUserRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  ...$roles
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $userable = $user->userable;
        if (!$userable) {
            return response()->json(['message' => 'Unauthorized role.'], 403);
        }

        $actualRole = strtolower(class_basename($user->userable_type)); // 'student', 'teacher', 'admin'

        foreach ($roles as $role) {
            $parts = explode(':', $role);
            $mainRole = $parts[0];
            $subRole = $parts[1] ?? null;

            if ($actualRole === $mainRole) {
                if ($subRole === null) {
                    return $next($request);
                }

                if ($actualRole === 'teacher') {
                    if ($subRole === 'plh' && $userable->is_plh) {
                        return $next($request);
                    }
                    if ($subRole === 'homeroom' && $userable->homeroomClass()->exists()) {
                        return $next($request);
                    }
                }
            }
        }

        return response()->json(['message' => 'Unauthorized access.'], 403);
    }
}
