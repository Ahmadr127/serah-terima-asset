<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Ubah password TERPUSAT lewat main-sso (K2).
 *
 * Client tidak pernah meng-hash atau menulis password sendiri: SSO memverifikasi
 * password lama, menyimpan hash baru, dan menaikkan sync_version. Hash baru
 * dikembalikan agar baris user lokal langsung memakai kredensial yang sama.
 */
class SsoPasswordService
{
    /**
     * @return array{ok: bool, code?: string, message?: string, errors?: array<string, array<int, string>>}
     */
    public function change(User $user, string $currentPassword, string $newPassword): array
    {
        if (! $user->sso_id) {
            return [
                'ok' => false,
                'code' => 'not_linked',
                'message' => 'Akun Anda belum tertaut ke SSO. Hubungi admin untuk menjalankan sinkronisasi.',
            ];
        }

        $base = rtrim((string) config('services.sso.base_url'), '/');
        $token = $this->token($base);

        if (! $token) {
            return [
                'ok' => false,
                'code' => 'sso_unreachable',
                'message' => 'Tidak dapat terhubung ke SSO. Coba beberapa saat lagi.',
            ];
        }

        try {
            $response = Http::withToken($token)->acceptJson()->post($base.'/api/sync/password', [
                'sso_id' => $user->sso_id,
                'current_password' => $currentPassword,
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
            ]);
        } catch (\Throwable $e) {
            Log::warning('SSO password change request failed', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'code' => 'sso_unreachable',
                'message' => 'Tidak dapat terhubung ke SSO. Coba beberapa saat lagi.',
            ];
        }

        if ($response->status() === 422) {
            return [
                'ok' => false,
                'code' => (string) $response->json('code', 'validation_failed'),
                'message' => (string) $response->json('message', 'Data tidak valid.'),
                'errors' => (array) $response->json('errors', []),
            ];
        }

        if (! $response->successful()) {
            Log::warning('SSO password change rejected', [
                'status' => $response->status(),
                'code' => $response->json('code'),
                'user_id' => $user->id,
            ]);

            return [
                'ok' => false,
                'code' => (string) $response->json('code', 'sso_error'),
                'message' => (string) $response->json('message', 'Gagal mengubah password di SSO.'),
            ];
        }

        // Sukses: simpan hash + sso_sync_version dari SSO (cast `hashed` idempotent).
        $user->forceFill([
            'password' => (string) $response->json('data.password'),
            'sso_sync_version' => (int) $response->json('data.sync_version'),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        return ['ok' => true, 'message' => 'Password berhasil diubah.'];
    }

    /**
     * Reset password user lain oleh admin client (tanpa password lama).
     *
     * Butuh flag `can_reset_passwords` aktif pada client di Main SSO. Dipakai
     * saat admin membuat akun baru agar user bisa langsung login.
     *
     * @return array{ok: bool, code?: string, message?: string, errors?: array<string, array<int, string>>}
     */
    public function reset(User $user, string $newPassword): array
    {
        if (! $user->sso_id) {
            return [
                'ok' => false,
                'code' => 'not_linked',
                'message' => 'Akun belum tertaut ke SSO. Jalankan sinkronisasi (sso:sync) dulu.',
            ];
        }

        $base = rtrim((string) config('services.sso.base_url'), '/');
        $token = $this->token($base);

        if (! $token) {
            return [
                'ok' => false,
                'code' => 'sso_unreachable',
                'message' => 'Tidak dapat terhubung ke SSO. Coba beberapa saat lagi.',
            ];
        }

        try {
            $response = Http::withToken($token)->acceptJson()->post($base.'/api/sync/password/reset', [
                'sso_id' => $user->sso_id,
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
            ]);
        } catch (\Throwable $e) {
            Log::warning('SSO password reset request failed', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'code' => 'sso_unreachable',
                'message' => 'Tidak dapat terhubung ke SSO. Coba beberapa saat lagi.',
            ];
        }

        if ($response->status() === 403) {
            return [
                'ok' => false,
                'code' => 'sync_forbidden',
                'message' => 'Client belum diizinkan reset password. Minta admin SSO mengaktifkan flag can_reset_passwords.',
            ];
        }

        if ($response->status() === 422) {
            return [
                'ok' => false,
                'code' => (string) $response->json('code', 'validation_failed'),
                'message' => (string) $response->json('message', 'Data tidak valid.'),
                'errors' => (array) $response->json('errors', []),
            ];
        }

        if (! $response->successful()) {
            Log::warning('SSO password reset rejected', [
                'status' => $response->status(),
                'code' => $response->json('code'),
                'user_id' => $user->id,
            ]);

            return [
                'ok' => false,
                'code' => (string) $response->json('code', 'sso_error'),
                'message' => (string) $response->json('message', 'Gagal reset password di SSO.'),
            ];
        }

        $user->forceFill([
            'password' => (string) $response->json('data.password'),
            'sso_sync_version' => (int) $response->json('data.sync_version'),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        return ['ok' => true, 'message' => 'Password berhasil direset.'];
    }

    /**
     * Token client_credentials (di-cache ~55 menit, sama seperti sso:sync).
     */
    protected function token(string $base): ?string
    {
        $cached = Cache::get('sso_sync_token');

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $clientId = (string) config('services.sso.client_id');
        $clientSecret = (string) config('services.sso.client_secret');

        if ($base === '' || $clientId === '' || $clientSecret === '') {
            return null;
        }

        try {
            $response = Http::asForm()->acceptJson()->post($base.'/oauth/token', [
                'grant_type' => 'client_credentials',
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'scope' => '',
            ]);
        } catch (\Throwable $e) {
            Log::warning('SSO token request failed', ['error' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('SSO token request rejected', ['status' => $response->status()]);

            return null;
        }

        $token = $response->json('access_token');

        if (is_string($token) && $token !== '') {
            Cache::put('sso_sync_token', $token, 3300);

            return $token;
        }

        return null;
    }
}
