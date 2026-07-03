<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Polymorphic Login.
     */
    public function login(Request $request)
    {
        $request->validate([
            'nis' => 'string|required_without_all:nip,email',
            'nip' => 'string|required_without_all:nis,email',
            'email' => 'string|required_without_all:nis,nip',
            'password' => 'string|required',
        ]);

        $user = null;

        if ($request->has('nis')) {
            $user = User::where('login_identifier', $request->nis)
                ->where('userable_type', Student::class)
                ->first();
            
            // Fallback: If not found as student, check if it exists as teacher
            if (!$user) {
                $user = User::where('login_identifier', $request->nis)
                    ->where('userable_type', Teacher::class)
                    ->first();
            }
        } elseif ($request->has('nip')) {
            $user = User::where('login_identifier', $request->nip)
                ->where('userable_type', Teacher::class)
                ->first();

            // Fallback: If not found as teacher, check if it exists as student
            if (!$user) {
                $user = User::where('login_identifier', $request->nip)
                    ->where('userable_type', Student::class)
                    ->first();
            }
        } elseif ($request->has('email')) {
            $user = User::where('login_identifier', $request->email)
                ->where('userable_type', Admin::class)
                ->first();
        }

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials'
            ], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->formatUserResponse($user)
        ]);
    }

    /**
     * Logout.
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Successfully logged out.'
        ]);
    }

    /**
     * Current authenticated user info.
     */
    public function me(Request $request)
    {
        return response()->json([
            'user' => $this->formatUserResponse($request->user())
        ]);
    }

    /**
     * Format the user and polymorphic relation data.
     */
    private function formatUserResponse(User $user)
    {
        $userable = $user->userable;
        $role = strtolower(class_basename($user->userable_type));

        $data = [
            'id' => $userable->id,
            'user_id' => $user->id,
            'name' => $userable->name,
            'role' => $role,
        ];

        if ($userable instanceof Student) {
            $data['nis'] = $userable->nis;
            $data['school_class_id'] = $userable->school_class_id;
            $data['school_class_name'] = $userable->schoolClass->name ?? null;
        } elseif ($userable instanceof Teacher) {
            $data['nip'] = $userable->nip;
            $data['is_plh'] = (bool) $userable->is_plh;
            $data['is_homeroom'] = $userable->homeroomClass()->exists();
            if ($data['is_homeroom']) {
                $data['school_class_id'] = $userable->homeroomClass->id;
                $data['school_class_name'] = $userable->homeroomClass->name;
            }
        } elseif ($userable instanceof Admin) {
            $data['email'] = $userable->email;
        }

        return $data;
    }

    /**
     * Student Login returning JWT.
     */
    public function studentLogin(Request $request)
    {
        $request->validate([
            'nis' => 'string|required',
            'password' => 'string|required',
        ]);

        $user = User::where('login_identifier', $request->nis)
            ->where('userable_type', Student::class)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials'
            ], 401);
        }

        // Generate JWT token
        $jwtToken = \App\Services\JwtService::generateToken($user->id, [
            'role' => 'student',
            'nis' => $request->nis,
        ]);

        return response()->json([
            'token' => $jwtToken,
            'user' => $this->formatUserResponse($user)
        ]);
    }

    /**
     * Teacher Login returning JWT.
     */
    public function teacherLogin(Request $request)
    {
        $request->validate([
            'nip' => 'string|required',
            'password' => 'string|required',
        ]);

        $user = User::where('login_identifier', $request->nip)
            ->where('userable_type', Teacher::class)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials'
            ], 401);
        }

        // Generate JWT token
        $jwtToken = \App\Services\JwtService::generateToken($user->id, [
            'role' => 'teacher',
            'nip' => $request->nip,
        ]);

        return response()->json([
            'token' => $jwtToken,
            'user' => $this->formatUserResponse($user)
        ]);
    }
}
