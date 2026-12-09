<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\CyberKey;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();

        $user = CyberKey::query()
            ->where('users', $credentials['username'])
            ->first();

        if (! $user) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Username tidak ditemukan.']);
        }

        if ($user->requiresPassword()) {
            $password = $credentials['password'] ?? '';

            if ($password === '' || ! $user->passwordMatches($password)) {
                return back()
                    ->withInput($request->only('username'))
                    ->withErrors(['password' => 'Password salah.']);
            }
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return redirect()->route($user->homeRoute());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
