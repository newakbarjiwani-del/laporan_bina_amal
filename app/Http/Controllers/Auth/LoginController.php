<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\CyberKey;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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
            $storedPassword = $user->getAttributes()['password'] ?? null;

            if ($password === '' || ! $this->passwordMatches($password, $storedPassword)) {
                return back()
                    ->withInput($request->only('username'))
                    ->withErrors(['password' => 'Password salah.']);
            }
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function passwordMatches(string $plain, ?string $stored): bool
    {
        if (! filled($stored)) {
            return false;
        }

        if (Hash::isHashed($stored)) {
            return Hash::check($plain, $stored);
        }

        // Legacy values (MD5 / plaintext) stored before bcrypt was used.
        return hash_equals($stored, md5($plain))
            || hash_equals($stored, $plain);
    }
}
