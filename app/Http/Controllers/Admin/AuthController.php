<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function create() { return view('admin.auth.login'); }
    public function store(Request $request)
    {
        $data = $request->validate(['login' => ['required', 'string', 'max:64'], 'password' => ['required', 'string', 'max:1000']]);
        $key = mb_strtolower(trim($data['login'])).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, config('polls.login_attempts'))) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages(['login' => "Слишком много попыток. Повторите через {$seconds} сек."]);
        }
        if (! Auth::guard('admin')->attempt(['login' => trim($data['login']), 'password' => $data['password']], $request->boolean('remember'))) {
            RateLimiter::hit($key, config('polls.login_lock_seconds'));
            throw ValidationException::withMessages(['login' => 'Неверный логин или пароль.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        return redirect()->intended(route('admin.dashboard'));
    }
    public function destroy(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }
}
