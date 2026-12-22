<?php

namespace App\Console\Commands;

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SsoSyncCommand extends Command
{
    protected $signature = 'sso:sync {--limit=100 : Jumlah maksimum user lokal yang dipush per siklus}';
    protected $description = 'Sinkronisasi user dua arah dengan SSO main-sso (POST /api/sync/reconcile)';

    protected const MAX_RETRY_ATTEMPTS = 5;

    public function handle(): int
    {
        if (! config('services.sso.sync_enabled')) {
            $this->components->warn('SSO_SYNC_ENABLED=false, sinkronisasi dilewati.');
            return self::SUCCESS;
        }

        $base = rtrim((string) config('services.sso.base_url'), '/');
        $clientId = (string) config('services.sso.client_id');
        $clientSecret = (string) config('services.sso.client_secret');
        if ($base === '' || $clientId === '' || $clientSecret === '') {
            $this->components->error('Konfigurasi SSO belum lengkap (SSO_BASE_URL/SSO_CLIENT_ID/SSO_CLIENT_SECRET).');
            return self::FAILURE;
        }

        $token = $this->getAccessToken($base, $clientId, $clientSecret);
        if (! $token) {
            $this->components->error('Gagal mengambil token client_credentials dari SSO.');
            return self::FAILURE;
        }

        $cursor = Cache::get('sso_sync_cursor');
        $last = Cache::get('sso_sync_last_at');
        $retry = Cache::get('sso_sync_retry_ids', []);
        if (! is_array($retry)) $retry = [];
        $nowTs = now()->timestamp;
        $dueRetryIds = [];
        foreach ($retry as $id => $info) {
            if (is_array($info) && ($info['next_at'] ?? 0) <= $nowTs) $dueRetryIds[] = (int) $id;
        }

        $locals = User::withTrashed()
            ->when($last, fn ($q) => $q->where(fn ($w) => $w
                ->where('updated_at', '>=', $last)
                ->orWhereNull('sso_id')
                ->when($dueRetryIds !== [], fn ($q2) => $q2->orWhereIn('id', $dueRetryIds))))
            ->orderBy('updated_at')
            ->limit((int) $this->option('limit'))
            ->get();

        $skipped = 0;
        $pushLocals = $locals->filter(function (User $user) use (&$skipped) {
            if ($this->isPushable($user)) return true;
            $skipped++;
            Log::warning('sso:sync user dilewati (data wajib tidak valid)', ['id' => $user->id, 'username' => $user->username, 'email' => $user->email]);
            return false;
        })->values();

        $push = $pushLocals->map(fn (User $user) => $this->mapLocalUser($user))->all();

        $response = Http::withToken($token)->acceptJson()->asJson()->post($base.'/api/sync/reconcile', [
            'cursor' => $cursor,
            'limit' => (int) $this->option('limit'),
            'push' => $push,
        ]);

        if ($response->status() === 401) {
            Cache::forget('sso_sync_token');
            $token = $this->getAccessToken($base, $clientId, $clientSecret, true);
            if ($token) {
                $response = Http::withToken($token)->acceptJson()->asJson()->post($base.'/api/sync/reconcile', [
                    'cursor' => $cursor,
                    'limit' => (int) $this->option('limit'),
                    'push' => $push,
                ]);
            }
        }

        if (! $response->successful()) {
            $this->components->error('Sync gagal: HTTP '.$response->status().' '.$response->body());
            Log::warning('sso:sync gagal', ['status' => $response->status(), 'body' => $response->body()]);
            return self::FAILURE;
        }

        $body = $response->json();
        $results = $body['results'] ?? [];
        $conflicts = 0;
        $failed = 0;
        $deferred = [];

        foreach ($results as $index => $result) {
            $local = $pushLocals[$index] ?? null;
            $status = $result['status'] ?? null;

            if ($status === 'conflict') {
                $conflicts++;
                Log::warning('sso:sync konflik', ['index' => $index, 'result' => $result]);
                if ($local) {
                    unset($retry[$local->id]);
                    if ($local->sso_id) $deferred[(int) $local->sso_id] = true;
                }
                continue;
            }

            if ($status !== 'succeeded' || ! $local || ! is_array($result['data'] ?? null)) {
                if ($status === 'failed') {
                    $failed++;
                    Log::warning('sso:sync item gagal', ['index' => $index, 'result' => $result]);
                    if ($local) {
                        if (($result['code'] ?? null) === 'identity_exists' && ! empty($result['existing_sso_id'])) {
                            $this->linkExistingSsoId($local, (int) $result['existing_sso_id']);
                            unset($retry[$local->id]);
                        } else {
                            $this->scheduleRetry($retry, $local);
                        }
                    }
                }
                continue;
            }

            unset($retry[$local->id]);
            $snapshot = $result['data'];
            if (! $this->applyRemoteUser($snapshot)) {
                $local->timestamps = false;
                $local->forceFill([
                    'sso_id' => $snapshot['sso_id'] ?? $local->sso_id,
                    'sso_sync_version' => $snapshot['sync_version'] ?? $local->sso_sync_version,
                ])->saveQuietly();
                $local->timestamps = true;
            }
        }

        $applied = 0;
        foreach (($body['data'] ?? []) as $remote) {
            if (isset($deferred[(int) ($remote['sso_id'] ?? 0)])) continue;
            if ($this->applyRemoteUser($remote)) $applied++;
        }

        if (! empty($body['meta']['next_cursor'])) Cache::put('sso_sync_cursor', $body['meta']['next_cursor']);
        Cache::put('sso_sync_last_at', now()->subMinutes(2)->toIso8601String());
        if ($retry === []) Cache::forget('sso_sync_retry_ids'); else Cache::put('sso_sync_retry_ids', $retry, now()->addDays(7));

        $this->components->info(sprintf(
            'SSO sync selesai. push=%d, pull_diterapkan=%d, konflik=%d, gagal=%d, dilewati=%d, has_more=%s',
            count($push), $applied, $conflicts, $failed, $skipped, ! empty($body['meta']['has_more']) ? 'ya' : 'tidak'
        ));

        return self::SUCCESS;
    }

    protected function getAccessToken(string $base, string $clientId, string $clientSecret, bool $force = false): ?string
    {
        if ($force) Cache::forget('sso_sync_token');
        $cached = Cache::get('sso_sync_token');
        if (is_string($cached) && $cached !== '') return $cached;

        $response = Http::asForm()->acceptJson()->post($base.'/oauth/token', [
            'grant_type' => 'client_credentials',
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'scope' => '',
        ]);
        if (! $response->successful()) {
            Log::warning('sso:sync gagal ambil token', ['status' => $response->status(), 'body' => $response->body()]);
            return null;
        }
        $token = $response->json('access_token');
        if (is_string($token) && $token !== '') {
            Cache::put('sso_sync_token', $token, 3300);
            return $token;
        }
        return null;
    }

    protected function isPushable(User $user): bool
    {
        if (trim((string) $user->name) === '' || trim((string) $user->username) === '') return false;
        $email = trim((string) $user->email);
        return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    protected function mapLocalUser(User $user): array
    {
        return [
            'sso_id' => $user->sso_id,
            'base_version' => $user->sso_sync_version,
            'deleted' => $user->trashed(),
            'data' => [
                'name' => (string) ($user->name ?? ''),
                'nik' => $user->nik,
                'username' => $user->username,
                'email' => $user->email,
                // Password tidak dipush (SSO = source of truth). Role tidak dipush (K1).
                'organization_unit' => $user->department?->name,
            ],
        ];
    }

    protected function applyRemoteUser(array $remote): bool
    {
        $ssoId = $remote['sso_id'] ?? null;
        if (! $ssoId) return false;

        $local = User::withTrashed()->where('sso_id', $ssoId)->first();
        if (! $local) {
            $matchUnlinked = fn () => User::withTrashed()->where(fn ($q) => $q->whereNull('sso_id')->orWhere('sso_id', $ssoId));
            $local = ! empty($remote['nik']) ? $matchUnlinked()->where('nik', $remote['nik'])->first() : null;
            $local ??= ! empty($remote['email']) ? $matchUnlinked()->where('email', $remote['email'])->first() : null;
            $local ??= ! empty($remote['username']) ? $matchUnlinked()->where('username', $remote['username'])->first() : null;
        }

        $remoteVersion = (int) ($remote['sync_version'] ?? 0);
        if ($local && $local->sso_sync_version !== null && (int) $local->sso_sync_version >= $remoteVersion && (int) $local->sso_id === (int) $ssoId) {
            if (empty($remote['deleted_at']) === ! $local->trashed()) return false;
        }

        $desiredUsername = ! empty($remote['username']) ? trim((string) $remote['username']) : ($local?->username ?? ($remote['nik'] ?? ('sso_'.$ssoId)));
        $desiredEmail = ! empty($remote['email']) ? trim((string) $remote['email']) : ($local?->email ?? null);

        $attributes = [
            'sso_id' => $ssoId,
            'sso_sync_version' => $remote['sync_version'] ?? $local?->sso_sync_version,
            'nik' => ! empty($remote['nik']) ? $remote['nik'] : $local?->nik,
            'name' => ! empty($remote['name']) ? $remote['name'] : ($local?->name ?? ($remote['nik'] ?? ('sso_'.$ssoId))),
            'email' => $desiredEmail,
            'username' => $desiredUsername,
            'department_id' => $this->resolveDepartmentId($remote) ?? $local?->department_id,
            'is_active' => empty($remote['deleted_at']),
        ];

        $password = $remote['password'] ?? null;
        if (is_string($password) && $password !== '') $attributes['password'] = $password;

        if (! $local) {
            if (! empty($remote['deleted_at'])) return false;

            $usernameOwner = User::withTrashed()->where('username', $attributes['username'])->first();
            $emailOwner = ! empty($attributes['email']) ? User::withTrashed()->where('email', $attributes['email'])->first() : null;
            $adopt = null;
            foreach ([$usernameOwner, $emailOwner] as $owner) {
                if ($owner && (empty($owner->sso_id) || (int) $owner->sso_id === (int) $ssoId)) { $adopt = $owner; break; }
            }

            if (! $adopt) {
                if ($usernameOwner) $attributes['username'] = $this->uniqueUsername((string) $attributes['username'], (int) $ssoId);
                if ($emailOwner) $attributes['email'] = $this->uniqueEmail((string) $attributes['email'], (int) $ssoId);
                $attributes['password'] = $attributes['password'] ?? bcrypt(Str::random(32));
                $attributes['role_id'] = $this->defaultRoleId(); // K1: default lokal untuk user baru saja
                $local = User::query()->create($attributes);
                if (! empty($remote['deleted_at'])) $local->delete();
                return true;
            }
            $local = $adopt;
        }

        // Guard unique identity for update/adopt
        if ($this->valueTaken('username', $attributes['username'], $local->id)) {
            $fallback = (string) $local->username;
            $attributes['username'] = ($fallback !== '' && ! $this->valueTaken('username', $fallback, $local->id))
                ? $fallback : $this->uniqueUsername((string) $attributes['username'], (int) $ssoId, $local->id);
        }
        if (! empty($attributes['email']) && $this->valueTaken('email', $attributes['email'], $local->id)) {
            $fallback = (string) $local->email;
            $attributes['email'] = ($fallback !== '' && ! $this->valueTaken('email', $fallback, $local->id))
                ? $fallback : $this->uniqueEmail((string) $attributes['email'], (int) $ssoId, $local->id);
        }
        if (empty($attributes['email'])) $attributes['email'] = $local->email;

        if ($local->trashed() && empty($remote['deleted_at'])) $local->restore();
        $local->forceFill($attributes)->save();

        if (! empty($remote['deleted_at']) && ! $local->trashed()) $local->delete();
        if (empty($remote['deleted_at']) && $local->trashed()) $local->restore();

        return true;
    }

    protected function resolveDepartmentId(array $remote): ?int
    {
        $unit = $remote['organization_unit'] ?? null;
        $code = is_array($unit) ? trim((string) ($unit['code'] ?? '')) : '';
        $name = is_array($unit) ? trim((string) ($unit['name'] ?? '')) : trim((string) $unit);
        if ($code === '' && $name === '') return null;

        $department = $code !== '' ? Department::query()->where('code', $code)->first() : null;
        if (! $department && $name !== '') $department = Department::query()->whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
        if (! $department && $name !== '') {
            $department = Department::query()->create(['code' => $code !== '' ? $code : null, 'name' => $name, 'is_active' => true]);
        }
        return $department?->id;
    }

    protected function defaultRoleId(): ?int
    {
        $name = (string) config('services.sso.default_role', 'user');
        return (Role::query()->where('name', $name)->first() ?? Role::query()->where('name', 'user')->first())?->id;
    }

    protected function valueTaken(string $column, ?string $value, ?int $ignoreId = null): bool
    {
        if ($value === null || trim($value) === '') return false;
        return User::withTrashed()->where($column, $value)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists();
    }

    protected function uniqueUsername(string $desired, int $ssoId, ?int $ignoreId = null): string
    {
        $base = $desired !== '' ? $desired : 'sso';
        $candidate = $base.'_sso_'.$ssoId;
        $i = 1;
        while ($this->valueTaken('username', $candidate, $ignoreId)) $candidate = $base.'_sso_'.$ssoId.'_'.$i++;
        return $candidate;
    }

    protected function uniqueEmail(string $desired, int $ssoId, ?int $ignoreId = null): string
    {
        $localPart = Str::before($desired, '@') ?: 'user';
        $domain = Str::contains($desired, '@') ? (Str::after($desired, '@') ?: 'sso.local') : 'sso.local';
        $candidate = $localPart.'_sso_'.$ssoId.'@'.$domain;
        $i = 1;
        while ($this->valueTaken('email', $candidate, $ignoreId)) $candidate = $localPart.'_sso_'.$ssoId.'_'.$i++.'@'.$domain;
        return $candidate;
    }

    protected function linkExistingSsoId(User $local, int $existingSsoId): void
    {
        if ($existingSsoId <= 0) return;
        $owner = User::withTrashed()->where('sso_id', $existingSsoId)->where('id', '!=', $local->id)->first();
        if ($owner) {
            Log::warning('sso:sync identity_exists tapi sso_id sudah dipakai lokal lain', ['local_id' => $local->id, 'sso_id' => $existingSsoId, 'owner_id' => $owner->id]);
            return;
        }
        $local->timestamps = false;
        $local->forceFill(['sso_id' => $existingSsoId])->saveQuietly();
        $local->timestamps = true;
    }

    protected function scheduleRetry(array &$retry, User $local): void
    {
        $entry = $retry[$local->id] ?? ['attempts' => 0, 'next_at' => 0];
        $attempts = ((int) ($entry['attempts'] ?? 0)) + 1;
        if ($attempts > self::MAX_RETRY_ATTEMPTS) {
            Log::error('sso:sync item gagal melewati batas retry, dilewati', ['id' => $local->id, 'sso_id' => $local->sso_id]);
            unset($retry[$local->id]);
            return;
        }
        $delayMinutes = min(60, 5 * (2 ** max(0, $attempts - 1)));
        $retry[$local->id] = ['attempts' => $attempts, 'next_at' => now()->addMinutes($delayMinutes)->timestamp, 'last_error_at' => now()->toIso8601String()];
    }
}
