<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SsoAuthController extends Controller
{
    public function redirect(Request $request)
    {
        $state = Str::random(40);
        $request->session()->put('sso_state', $state);

        $query = http_build_query([
            'client_id' => config('services.sso.client_id'),
            'redirect_uri' => config('services.sso.redirect_uri'),
            'response_type' => 'code',
            'scope' => '',
            'state' => $state,
        ]);

        return redirect(rtrim((string) config('services.sso.base_url'), '/').'/oauth/authorize?'.$query);
    }

    public function callback(Request $request)
    {
        $expected = $request->session()->pull('sso_state');
        if ($request->filled('state') && $expected) {
            abort_unless(hash_equals($expected, (string) $request->state), 419, 'Invalid SSO state.');
        }

        $base = rtrim((string) config('services.sso.base_url'), '/');

        $tokenResponse = Http::asForm()->acceptJson()->post($base.'/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => config('services.sso.client_id'),
            'client_secret' => config('services.sso.client_secret'),
            'redirect_uri' => config('services.sso.redirect_uri'),
            'code' => (string) $request->query('code'),
        ]);

        if (! $tokenResponse->successful()) {
            return redirect()->route('login')->withErrors(['login' => 'SSO token exchange gagal.']);
        }

        $accessToken = $tokenResponse->json('access_token');
        $userResponse = Http::withToken($accessToken)->acceptJson()->get($base.'/api/user');
        if (! $userResponse->successful()) {
            return redirect()->route('login')->withErrors(['login' => 'Gagal mengambil data user SSO.']);
        }

        $ssoUser = $userResponse->json('data', $userResponse->json());

        $ssoId = ! empty($ssoUser['id']) ? (int) $ssoUser['id'] : null;
        $nik = ! empty($ssoUser['nik']) ? trim((string) $ssoUser['nik']) : null;
        $username = ! empty($ssoUser['username']) ? trim((string) $ssoUser['username']) : null;
        $email = ! empty($ssoUser['email']) ? trim((string) $ssoUser['email']) : null;

        if (! $ssoId && ! $nik && ! $email && ! $username) {
            return redirect()->route('login')->withErrors(['login' => 'Data SSO tidak lengkap (identitas kosong).']);
        }

        $localUser = $ssoId ? User::withTrashed()->where('sso_id', $ssoId)->first() : null;
        if (! $localUser) {
            $matchUnlinked = fn (string $column, ?string $value) => ($value !== null && $value !== '')
                ? User::withTrashed()
                    ->where($column, $value)
                    ->where(fn ($q) => $q->whereNull('sso_id')->when($ssoId, fn ($q2) => $q2->orWhere('sso_id', $ssoId)))
                    ->first()
                : null;
            $localUser = $matchUnlinked('nik', $nik) ?? $matchUnlinked('email', $email) ?? $matchUnlinked('username', $username);
        }

        if ($localUser && ! $localUser->is_active) {
            return redirect()->route('login')->withErrors(['login' => 'Akun anda telah dinonaktifkan. Silahkan hubungi administrator.']);
        }

        $departmentId = $this->resolveDepartmentId($ssoUser);

        $attributes = [
            'sso_id' => $ssoId ?: $localUser?->sso_id,
            'sso_sync_version' => $ssoUser['sync_version'] ?? $localUser?->sso_sync_version,
            'nik' => $nik ?? $localUser?->nik,
            'name' => ! empty($ssoUser['name']) ? trim((string) $ssoUser['name']) : ($localUser?->name ?? $nik ?? $username ?? ('sso_'.($ssoId ?: 'user'))),
            'username' => $username ?: ($localUser?->username ?? $nik ?? ('sso_'.$ssoId)),
            'email' => $email ?: $localUser?->email,
            'department_id' => $departmentId ?? $localUser?->department_id,
            'is_active' => true,
        ];

        if (is_string($ssoUser['password'] ?? null) && $ssoUser['password'] !== '') {
            $attributes['password'] = $ssoUser['password']; // hash dari SSO
        }

        $attributes = $this->guardUniqueIdentity($attributes, $localUser);

        if ($localUser) {
            if ($localUser->trashed()) {
                $localUser->restore();
            }
            $localUser->fill($attributes)->save();
        } else {
            $attributes['role_id'] = $this->defaultRoleId();
            $attributes['must_change_password'] = false;
            $localUser = User::query()->create($attributes);
        }

        Auth::login($localUser, true);
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }

    private function defaultRoleId(): ?int
    {
        $name = (string) config('services.sso.default_role', 'user');
        $role = Role::query()->where('name', $name)->first() ?? Role::query()->where('name', 'user')->first();

        return $role?->id;
    }

    private function resolveDepartmentId(array $ssoUser): ?int
    {
        $unit = $ssoUser['organization_unit'] ?? null;
        $code = is_array($unit) ? trim((string) ($unit['code'] ?? '')) : '';
        $name = is_array($unit) ? trim((string) ($unit['name'] ?? '')) : trim((string) $unit);

        if ($code === '' && $name === '') {
            return null;
        }

        $department = null;
        if ($code !== '') {
            $department = Department::query()->where('code', $code)->first();
        }
        if (! $department && $name !== '') {
            $department = Department::query()->whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
        }
        if (! $department && $name !== '') {
            $department = Department::query()->create([
                'code' => $code !== '' ? $code : null,
                'name' => $name,
                'is_active' => true,
            ]);
        }

        return $department?->id;
    }

    private function guardUniqueIdentity(array $attributes, ?User $localUser): array
    {
        $ignoreId = $localUser?->id;
        $ssoKey = (int) ($attributes['sso_id'] ?? 0);

        foreach (['username', 'email'] as $field) {
            $value = $attributes[$field] ?? null;
            if (! is_string($value) || trim($value) === '') {
                continue;
            }

            $owner = User::withTrashed()
                ->where($field, $value)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->first();

            if (! $owner) {
                continue;
            }

            $fallback = $localUser?->{$field};
            if (is_string($fallback) && $fallback !== '' && ! User::withTrashed()->where($field, $fallback)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
                $attributes[$field] = $fallback;
            } else {
                $attributes[$field] = $field === 'email'
                    ? (Str::before($value, '@') ?: 'user').'_sso_'.$ssoKey.'@sso.local'
                    : $value.'_sso_'.$ssoKey;
            }

            Log::warning('SSO login: identitas bentrok, memakai fallback', [
                'field' => $field,
                'sso_id' => $ssoKey,
                'local_id' => $ignoreId,
            ]);
        }

        return $attributes;
    }
}
