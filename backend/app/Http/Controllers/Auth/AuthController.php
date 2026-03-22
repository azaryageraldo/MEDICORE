<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{


    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::with('menus')->where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            if ($user && isset($user->id)) {
                \App\Models\ActivityLog::create([
                    'user_id' => $user->id,
                    'hospital_id' => $user->hospital_id,
                    'action' => 'failed_login',
                    'description' => 'Percobaan login gagal (Password salah)',
                    'ip_address' => request()->ip(),
                    'user_agent' => substr(request()->userAgent(), 0, 250),
                ]);
            }

            throw ValidationException::withMessages([
                'email' => ['Alamat email atau kata sandi yang Anda masukkan salah.'],
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        \App\Models\ActivityLog::create([
            'user_id' => $user->id,
            'hospital_id' => $user->hospital_id,
            'action' => 'login',
            'description' => 'User berhasil login ke sistem',
            'ip_address' => request()->ip(),
            'user_agent' => substr(request()->userAgent(), 0, 250),
        ]);

        return response()->json([
            'message' => 'Login berhasil',
            'user' => $user,
            'access_token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user) {
            \App\Models\ActivityLog::create([
                'user_id' => $user->id,
                'hospital_id' => $user->hospital_id,
                'action' => 'logout',
                'description' => 'User logout dari sistem',
                'ip_address' => request()->ip(),
                'user_agent' => substr(request()->userAgent(), 0, 250),
            ]);
            $user->currentAccessToken()->delete();
        }

        return response()->json([
            'message' => 'Logout berhasil'
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user()->load('menus')
        ]);
    }
}
