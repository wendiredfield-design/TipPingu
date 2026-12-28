<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Rules\TurnstileRule;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController
{
    public const GENERIC_RESET_LINK_MESSAGE = 'Jika alamat email tersebut terdaftar di sistem kami, tautan reset password telah dikirim. Silakan periksa kotak masuk atau folder spam Anda.';

    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function sendResetLink(Request $request): JsonResponse|RedirectResponse
    {
        $request->merge([
            'email' => is_string($request->input('email')) ? strtolower(trim($request->input('email'))) : $request->input('email'),
        ]);

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'cf-turnstile-response' => [new TurnstileRule($request->ip(), 'forgot_password')],
        ]);

        // Send reset link if user exists, but NEVER disclose whether the email exists (anti-enumeration)
        try {
            Password::broker()->sendResetLink(['email' => $data['email']]);
        } catch (\Throwable $e) {
            report($e);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => self::GENERIC_RESET_LINK_MESSAGE,
            ]);
        }

        return back()->with('status', self::GENERIC_RESET_LINK_MESSAGE);
    }

    public function reset(Request $request): JsonResponse|RedirectResponse
    {
        $request->merge([
            'email' => is_string($request->input('email')) ? strtolower(trim($request->input('email'))) : $request->input('email'),
        ]);

        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        $status = Password::broker()->reset(
            $data,
            function ($user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                // Revoke all active Sanctum API tokens after password reset
                $user->tokens()->delete();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            $message = 'Password berhasil direset! Silakan masuk menggunakan password baru Anda.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'redirect' => url('/login'),
                ]);
            }

            return redirect('/login')->with('status', $message);
        }

        $errorMessage = match ($status) {
            Password::INVALID_TOKEN => 'Tautan reset password tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.',
            Password::INVALID_USER => 'Tautan reset password tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.',
            Password::RESET_THROTTLED => 'Terlalu banyak percobaan. Silakan tunggu beberapa saat sebelum mencoba lagi.',
            default => 'Tidak dapat mereset password saat ini. Silakan coba lagi.',
        };

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $errorMessage,
                'errors' => ['email' => [$errorMessage]],
            ], 422);
        }

        return back()->withInput($request->only('email'))->withErrors(['email' => $errorMessage]);
    }
}
