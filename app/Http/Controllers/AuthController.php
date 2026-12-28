<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\PasswordBytes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => mb_strtolower(trim($request->input('email')))]);
        }

        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string', new PasswordBytes],
        ]);
        $account = User::where('email', $credentials['email'])->value('id');
        $identity = $account ? 'account:'.$account : 'email:'.$credentials['email'];
        $key = 'login:'.hash('sha256', $identity.'|'.$request->ip());

        if (RateLimiter::hit($key, 60) > 5) {
            abort(429, 'Terlalu banyak percobaan masuk. Coba lagi dalam satu menit.', ['Retry-After' => RateLimiter::availableIn($key)]);
        }

        if (! Auth::attempt(['id' => $account ?? 0, 'email' => $credentials['email'], 'password' => $credentials['password'], 'is_active' => true])) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('password_hash_web', Auth::guard('web')->hashPasswordForCookie($request->user()->getAuthPassword()));

        return $request->user()->must_change_password
            ? redirect()->route('password.edit')
            : redirect()->intended(route('dashboard'));
    }

    public static function endSession(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['bail', 'required', 'string', new PasswordBytes],
            'password' => PasswordBytes::rules(),
        ]);

        $request->user()->changePassword($data['password'], false, $data['current_password']);
        $request->session()->regenerate(true);

        return redirect()->route('dashboard')->with('status', 'Kata sandi berhasil diganti. Perangkat lain sudah dikeluarkan.');
    }
}
