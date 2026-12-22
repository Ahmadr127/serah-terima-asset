<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'login' => 'required|string',
            'password' => 'required',
        ], [
            'login.required' => 'The email atau username field is required.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $login = (string) $request->input('login');
        $user = User::query()
            ->where('username', $login)
            ->orWhere('email', $login)
            ->first();

        if (! $user) {
            return back()->withErrors(['login' => 'Username/email atau password salah.'])->withInput();
        }

        if (! $user->is_active) {
            return back()->withErrors(['login' => 'Akun Anda tidak aktif. Hubungi Administrator.'])->withInput();
        }

        if ($user->isLocked()) {
            return back()->withErrors(['login' => 'Akun terkunci sementara. Coba lagi nanti.'])->withInput();
        }

        if (! Hash::check((string) $request->input('password'), (string) $user->password)) {
            $user->forceFill([
                'failed_attempts' => (int) $user->failed_attempts + 1,
                'locked_until' => ((int) $user->failed_attempts + 1) >= 5 ? now()->addMinutes(15) : $user->locked_until,
            ])->save();

            return back()->withErrors(['login' => 'Username/email atau password salah.'])->withInput();
        }

        $user->forceFill([
            'failed_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ])->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
