@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('content')
<div class="w-full">
    <x-card>
        <x-slot name="title">Tambah Pengguna</x-slot>
        <x-slot name="subtitle">Identitas akan disinkronkan ke SSO main-sso saat sso:sync berjalan.</x-slot>
        <x-slot name="actions">
            <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50 transition-colors">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        <div class="mx-4 mt-4 rounded-md border border-blue-200 bg-blue-50 px-3 py-2 text-sm text-blue-800">
            <i class="bi bi-info-circle"></i>
            <strong>Password tidak diisi di sini.</strong> Setelah akun tertaut ke SSO (kolom <code class="font-mono">sso_id</code> terisi
            lewat <code class="font-mono">sso:sync</code>), admin dapat menetapkan password awal dari halaman Atur Akses pengguna
            (memakai endpoint reset password SSO).
        </div>

        <form action="{{ route('users.store') }}" method="POST">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4">
                <div>
                    <x-input name="name" label="Nama" :value="old('name')" required placeholder="Nama lengkap" />
                </div>
                <div>
                    <x-input name="nik" label="NIK" :value="old('nik')" placeholder="NIK karyawan" />
                </div>
                <div>
                    <x-input name="username" label="Username" :value="old('username')" required placeholder="mis. budi.santoso" />
                    <p class="text-xs text-gray-500 -mt-2">Huruf, angka, dash, underscore. Unik.</p>
                </div>
                <div>
                    <x-input name="email" type="email" label="Email" :value="old('email')" placeholder="nama@rumahsakit.co.id" />
                </div>

                <div>
                    <x-searchable-select
                        name="department_id"
                        label="Departemen"
                        :options="$departments->map(fn($d) => ['value' => $d->id, 'label' => $d->name])"
                        :selected="old('department_id')"
                        placeholder="Pilih Departemen..."
                    />
                </div>
                <div>
                    <x-searchable-select
                        name="role_id"
                        label="Role"
                        :options="$roles->map(fn($r) => ['value' => $r->id, 'label' => $r->display_name])"
                        :selected="old('role_id')"
                        placeholder="Pilih Role..."
                        :required="true"
                    />
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status Aktif</label>
                    <select name="is_active" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-white">
                        <option value="1" @selected((string) old('is_active', '1') === '1')>Aktif</option>
                        <option value="0" @selected((string) old('is_active', '1') === '0')>Non-Aktif</option>
                    </select>
                    @error('is_active')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2 flex justify-end gap-2 pt-2">
                    <a href="{{ route('users.index') }}" class="inline-flex items-center px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50 transition-colors">
                        Batal
                    </a>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                        <i class="bi bi-check-lg"></i> Simpan
                    </button>
                </div>
            </div>
        </form>
    </x-card>
</div>
@endsection
