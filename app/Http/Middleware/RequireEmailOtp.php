<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireEmailOtp
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->requiresEmailOtp() && !hash_equals(
            $user->emailOtpSessionKey(),
            (string) $request->session()->get('email_otp_verified', ''),
        )) {
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Masuk kembali untuk verifikasi email.'], 401);
            }

            return redirect()->route('login')->withErrors(['login' => 'Masuk kembali untuk verifikasi email.']);
        }

        return $next($request);
    }
}
