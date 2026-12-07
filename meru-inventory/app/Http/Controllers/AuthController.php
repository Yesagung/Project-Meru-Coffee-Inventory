<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $throttleKey = Str::lower((string) $request->input('username')).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
                ]);
        }

        $credentials = $request->only('username', 'password');
        $user = User::query()->where('username', $credentials['username'])->first();

        if ($user === null || ! $user->is_active || ! Auth::attempt($credentials)) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' => 'Nama pengguna atau kata sandi salah.',
                ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        AuditService::log(
            'login',
            $user,
            null,
            ['username' => $user->username, 'role' => $user->role],
            'users',
            $user->id,
            $user->id
        );

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user !== null) {
            AuditService::log(
                'logout',
                $user,
                null,
                ['username' => $user->username],
                'users',
                $user->id,
                $user->id
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
