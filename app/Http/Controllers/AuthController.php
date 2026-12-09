<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Auth\DbUserAuthenticator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function __construct(private readonly DbUserAuthenticator $authenticator) {}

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

        // Mode utama: autentikasi ke db_user (sistem-user), dengan fallback
        // ke hash lokal bila db_user tidak tersedia.
        if ($this->authenticator->enabled()) {
            $result = $this->authenticator->attempt(
                (string) $request->input('login'),
                (string) $request->input('password')
            );

            if (! $result['user']) {
                return back()->withErrors(['login' => $result['error'] ?? 'Login gagal.'])->withInput();
            }

            Auth::login($result['user']);
            $request->session()->regenerate();

            return redirect()->intended('/dashboard');
        }

        // Mode lokal (DB_USER_AUTH=false): hanya username (email tidak disimpan lokal).
        $user = User::where('username', $request->login)->first();

        if (! $user || ! Hash::check($request->password, (string) $user->password)) {
            return back()->withErrors([
                'login' => 'Username atau password salah.',
            ])->withInput();
        }

        if (isset($user->is_active) && ! $user->is_active) {
            return back()->withErrors(['login' => 'Akun Anda tidak aktif. Hubungi Administrator.'])->withInput();
        }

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
