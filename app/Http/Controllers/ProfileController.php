<?php

namespace App\Http\Controllers;

use App\Services\SsoPasswordService;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(protected SsoPasswordService $passwords)
    {
    }

    /**
     * Display the specified resource.
     */
    public function index()
    {
        $user = auth()->user();

        return view('profile.view', compact('user'));
    }

    /**
     * Ubah password TERPUSAT lewat main-sso (K2).
     */
    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $result = $this->passwords->change(
            $request->user(),
            $data['current_password'],
            $data['password'],
        );

        if (! $result['ok']) {
            $errors = $result['errors'] ?? [];

            if (empty($errors)) {
                $errors = ['password' => [$result['message'] ?? 'Gagal mengubah password.']];
            }

            return back()->withErrors($errors)->withInput();
        }

        return back()->with('success', 'Password berhasil diubah.');
    }
}
