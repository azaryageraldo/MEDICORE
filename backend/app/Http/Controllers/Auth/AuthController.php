<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Mail\OtpVerificationMail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $otpCode = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'otp_code' => $otpCode,
            'otp_expires_at' => now()->addMinutes(10),
            'email_verified_at' => null,
        ]);

        // Send OTP Email (Using Mail Facade, will use configured MAIL_MAILER)
        Mail::to($user->email)->send(new OtpVerificationMail($otpCode));

        return response()->json([
            'message' => 'Registrasi berhasil. Sistem telah mengirimkan kode OTP ke email Anda.',
            'user' => $user,
        ], 201);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'otp_code' => 'required|string|size:6'
        ]);

        $user = User::where('email', $request->email)->first();

        if ($user->otp_code !== $request->otp_code || now()->greaterThan($user->otp_expires_at)) {
            throw ValidationException::withMessages([
                'otp_code' => ['Kode OTP tidak valid atau sudah kedaluwarsa. Silakan minta kode baru.'],
            ]);
        }

        $user->update([
            'email_verified_at' => now(),
            'otp_code' => null,
            'otp_expires_at' => null,
        ]);

        return response()->json([
            'message' => 'Verifikasi sukses. Silakan masuk menggunakan akun baru Anda.',
        ]);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Alamat email atau kata sandi yang Anda masukkan salah.'],
            ]);
        }

        // Only require email verification for admin_rs role (who registers manually)
        if ($user->role === 'admin_rs' && is_null($user->email_verified_at)) {
            throw ValidationException::withMessages([
                'email' => ['Akun Anda belum diverifikasi. Masukkan kode OTP terlebih dahulu untuk melanjutkan.'],
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil',
            'user' => $user,
            'access_token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout berhasil'
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user()
        ]);
    }
}
