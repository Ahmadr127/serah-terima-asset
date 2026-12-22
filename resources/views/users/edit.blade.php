@extends('layouts.app')

@section('title', 'Atur Akses Pengguna')

@section('content')
<div class="w-full space-y-4">
    <x-card>
        <x-slot name="title">Atur Akses: {{ $user->name }}</x-slot>
        <x-slot name="subtitle">Role, departemen, dan status aktif.</x-slot>
        <x-slot name="actions">
            <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50 transition-colors">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        @if(session('error'))
            <div class="mx-4 mb-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
                {{ session('error') }}
            </div>
        @endif

        {{-- Identitas: read-only, bersumber dari SSO main-sso --}}
        <div class="mx-4 mt-4 rounded-md border border-gray-200 bg-gray-50 px-4 py-3">
            <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-2">Identitas (dari SSO main-sso, tidak dapat diubah di sini)</div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-sm">
                <div><span class="text-gray-500">Nama:</span> <span class="font-medium text-gray-900">{{ $user->name }}</span></div>
                <div><span class="text-gray-500">NIP:</span> <span class="font-medium text-gray-900">{{ $user->nik ?? '-' }}</span></div>
                <div><span class="text-gray-500">Username:</span> <span class="font-medium text-gray-900 font-mono">{{ $user->username }}</span></div>
                <div><span class="text-gray-500">Email:</span> <span class="font-medium text-gray-900">{{ $user->email ?? '-' }}</span></div>
                <div><span class="text-gray-500">Status SSO:</span>
                    @if($user->sso_id)
                        <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-teal-100 text-teal-700">Tertaut (sso_id {{ $user->sso_id }})</span>
                    @else
                        <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-amber-100 text-amber-800">Belum tertaut</span>
                    @endif
                </div>
                <div class="md:col-span-2"><span class="text-gray-500">Departemen:</span> <span class="font-medium text-gray-900">{{ $user->unit_name ?? '-' }}</span></div>
            </div>
        </div>

        <form action="{{ route('users.update', $user) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4">
                <div>
                    <x-searchable-select
                        name="role_id"
                        label="Role"
                        :options="$roles->map(fn($r) => ['value' => $r->id, 'label' => $r->display_name])"
                        :selected="old('role_id', $user->role_id)"
                        placeholder="Pilih Role..."
                        :required="true"
                    />
                </div>

                <div>
                    <x-searchable-select
                        name="department_id"
                        label="Departemen"
                        :options="$departments->map(fn($d) => ['value' => $d->id, 'label' => $d->name])"
                        :selected="old('department_id', $user->department_id)"
                        placeholder="Pilih Departemen..."
                    />
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status Aktif</label>
                    <select name="is_active" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-white">
                        <option value="1" @selected((string) old('is_active', (int) $user->is_active) === '1')>Aktif</option>
                        <option value="0" @selected((string) old('is_active', (int) $user->is_active) === '0')>Non-Aktif</option>
                    </select>
                    @error('is_active')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-gray-500">Pengguna non-aktif tidak dapat login.</p>
                </div>

                <div class="md:col-span-2 flex justify-end gap-2 pt-2">
                    <a href="{{ route('users.index') }}" class="inline-flex items-center px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50 transition-colors">
                        Batal
                    </a>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                        <i class="bi bi-check-lg"></i> Simpan Akses
                    </button>
                </div>
            </div>
        </form>
    </x-card>

    {{-- Reset password (admin) lewat SSO --}}
    <x-card>
        <x-slot name="title">Reset Password</x-slot>
        <x-slot name="subtitle">Password disimpan di SSO main-sso. Admin tidak mengisi hash lokal.</x-slot>

        @if(session('success_password'))
            <div class="mx-4 mb-3 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
                <i class="bi bi-check-circle"></i> {{ session('success_password') }}
            </div>
        @endif

        @if(! $user->sso_id)
            <div class="mx-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                <i class="bi bi-exclamation-triangle"></i>
                Akun belum tertaut ke SSO (<code class="font-mono">sso_id</code> kosong). Jalankan
                <code class="font-mono">php artisan sso:sync</code> terlebih dahulu, lalu muat ulang halaman ini.
            </div>
        @else
            <form action="{{ route('users.password.reset', $user) }}" method="POST">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4">
                    <div>
                        <x-input name="password" type="password" label="Password Baru" required placeholder="Minimal 6 karakter" />
                    </div>
                    <div>
                        <x-input name="password_confirmation" type="password" label="Konfirmasi Password Baru" required placeholder="Ulangi password baru" />
                    </div>
                    <div class="md:col-span-2 flex items-center justify-between gap-3 pt-2">
                        <p class="text-xs text-gray-500">
                            Password akan direset di SSO (<code class="font-mono">POST /api/sync/password/reset</code>).
                            Butuh flag <code class="font-mono">can_reset_passwords</code> aktif pada client di Main SSO.
                        </p>
                        <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                            <i class="bi bi-key"></i> Reset Password
                        </button>
                    </div>
                </div>
            </form>
        @endif
    </x-card>
</div>
@endsection
