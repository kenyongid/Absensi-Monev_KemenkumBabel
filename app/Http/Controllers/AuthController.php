<?php

namespace App\Http\Controllers;

use App\Models\User;
use Database\Seeders\NonAsnDummySeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    // AWAL Form login dan pemeriksaan kredensial
    // Akun yang wajib OTP menerima tantangan email sebelum mendapat sesi login.
    public function index()
    {
        return view('auth.login', ['title' => 'Masuk']);
    }

    public function authenticate(Request $request)
    {
        if (is_string($request->input('username'))) {
            $request->merge(['username' => strtolower(trim($request->input('username')))]);
        }
        $validated = $request->validate([
            'username' => ['required', 'string', User::USERNAME_RULE],
            'password' => 'required|string',
            'remember' => 'sometimes|boolean',
        ]);

        $credentials = [
            'username' => $validated['username'],
            'password' => $validated['password'],
            'disabled_at' => null,
        ];
        $request->session()->forget('staff_login');
        if (config('auth.block_demo_passwords') && in_array($credentials['password'], [UserSeeder::DEMO_PASSWORD, NonAsnDummySeeder::DEMO_PASSWORD], true)) {
            return back()->withErrors(['login' => 'Username atau kata sandi tidak cocok.']);
        }
        $account = User::where('username', $validated['username'])->whereIn('role', ['admin', 'supervisor'])->first();
        $staff = $account?->requiresEmailOtp() ? $account : null;
        if ($staff && Auth::validate($credentials)) {
            $code = (string) random_int(100000, 999999);
            try {
                Mail::raw("Kode masuk SIJARIN Anda: $code. Kode berlaku 5 menit.", function ($message) use ($staff) {
                    $message->to($staff->email)->subject('Kode masuk SIJARIN');
                });
            } catch (\Throwable $exception) {
                report($exception);
                return back()->withErrors(['login' => 'Kode masuk gagal dikirim. Hubungi administrator.']);
            }

            $request->session()->regenerate();
            $request->session()->put('staff_login', [
                'user_id' => $staff->id,
                'email' => $staff->email,
                'password_version' => hash('sha256', $staff->password),
                'access_version' => $staff->access_version,
                'code' => Hash::make($code),
                'expires' => now()->addMinutes(5)->timestamp,
                'attempts' => 0,
            ]);
            return redirect()->route('login.verify');
        }

        if (!$staff && Auth::attempt($credentials, $request->boolean('remember'))) {
            return $this->finishLogin($request);
        }

        return back()->withErrors([
            'login' => 'Username atau kata sandi tidak cocok.',
        ])->withInput($request->only('username', 'remember'));
    }
    // AKHIR Form login dan pemeriksaan kredensial

    // AWAL Verifikasi OTP dan pembuatan sesi
    // Periksa bahwa tantangan masih cocok dengan akun dan versi aksesnya.
    public function showVerification(Request $request)
    {
        if (!$request->session()->has('staff_login')) {
            return redirect()->route('login');
        }

        return view('auth.verify', ['title' => 'Verifikasi masuk']);
    }

    public function verify(Request $request)
    {
        $challenge = $request->session()->get('staff_login');
        if (!$challenge || $challenge['expires'] <= now()->timestamp || $challenge['attempts'] >= 5) {
            $request->session()->forget('staff_login');
            return redirect()->route('login')->withErrors(['login' => 'Kode kedaluwarsa. Silakan masuk lagi.']);
        }

        $input = $request->validate(['code' => 'required|digits:6']);
        $request->session()->increment('staff_login.attempts');
        if (!Hash::check((string) $input['code'], $challenge['code'])) {
            return back()->withErrors(['code' => 'Kode verifikasi tidak cocok.']);
        }

        $request->session()->forget('staff_login');
        $staff = User::whereKey($challenge['user_id'])->whereNull('disabled_at')->whereIn('role', ['admin', 'supervisor'])->first();
        if (!$staff || ($challenge['email'] ?? null) !== $staff->email
            || !array_key_exists('access_version', $challenge) || $challenge['access_version'] !== $staff->access_version
            || !hash_equals($challenge['password_version'], hash('sha256', $staff->password))) {
            return redirect()->route('login');
        }

        Auth::login($staff);
        $request->session()->put('email_otp_verified', $staff->emailOtpSessionKey());
        return $this->finishLogin($request);
    }

    private function finishLogin(Request $request)
    {
        $request->session()->regenerate();
        $request->session()->put('account_access_version', Auth::user()->access_version);
        $request->session()->flash('show_app_intro', true);
        $destination = Auth::user()->canMonitorAttendance() ? 'dashboard' : 'attendance.index';
        return redirect()->intended(route($destination));
    }
    // AKHIR Verifikasi OTP dan pembuatan sesi

    // AWAL Keluar dari sesi
    // Hapus sesi dan perbarui token CSRF.
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
    // AKHIR Keluar dari sesi
}

