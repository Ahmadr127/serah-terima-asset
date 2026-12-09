@extends('layouts.app')

@section('title', 'Akses Pengguna')

@section('content')
<div class="w-full">
    <x-card padding="false">
        <x-slot name="title">Akses Pengguna</x-slot>
        <x-slot name="subtitle">Pengaturan role &amp; status aktif. Identitas pengguna bersumber dari db_user (read-only).</x-slot>

        <div class="mx-4 mt-4 rounded-md border border-blue-200 bg-blue-50 px-3 py-2 text-sm text-blue-800">
            <i class="bi bi-info-circle"></i>
            Data pengguna (nama, NIP, email, unit) tidak dibuat atau disunting di sini. Master data ada di aplikasi
            sistem-user (db_user). Halaman ini hanya mengatur <strong>role</strong> dan <strong>status aktif</strong>.
        </div>

        <div class="px-4 py-3 border-b border-gray-100">
            <form method="GET" class="flex flex-wrap gap-2 items-end">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Cari</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Nama / NIP / username / email..."
                           class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/30">
                </div>
                <div class="min-w-[180px]">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Role</label>
                    <select name="role_id" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white">
                        <option value="">Semua role</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}" @selected((string) $roleId === (string) $role->id)>{{ $role->display_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-[140px]">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Status</label>
                    <select name="is_active" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white">
                        <option value="">Semua</option>
                        <option value="1" @selected($isActive === '1')>Aktif</option>
                        <option value="0" @selected($isActive === '0')>Non-Aktif</option>
                    </select>
                </div>
                <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
                <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Filter</button>
                <a href="{{ route('users.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
            </form>
        </div>

        @if(session('success'))
            <div class="mx-4 mt-4 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
                <i class="bi bi-check-circle"></i> {{ session('success') }}
            </div>
        @endif

        <x-table
            :columns="['Pengguna', 'NIP', 'Username', 'Unit', 'Role', 'Status', 'Aksi']"
            :pagination="$users"
            empty="Belum ada profil akses. Profil dibuat otomatis saat pengguna login pertama kali."
        >
            @foreach($users as $user)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5">
                        <div class="font-semibold text-gray-800">{{ $user->name }}</div>
                        <div class="text-xs text-gray-500">{{ $user->email ?? '-' }}</div>
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $user->nik ?? '-' }}</td>
                    <td class="px-4 py-2.5 text-xs font-mono">{{ $user->username }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $user->unit_name ?? '-' }}</td>
                    <td class="px-4 py-2.5">
                        @if($user->role)
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full
                                @if($user->role->name === 'admin') bg-red-100 text-red-800
                                @else bg-emerald-100 text-emerald-800 @endif">
                                {{ $user->role->display_name }}
                            </span>
                        @else
                            <span class="text-xs text-gray-500">Tidak ada role</span>
                        @endif
                    </td>
                    <td class="px-4 py-2.5">
                        @if($user->is_active)
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800">Aktif</span>
                        @else
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-gray-200 text-gray-700">Non-Aktif</span>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-right whitespace-nowrap">
                        <a href="{{ route('users.edit', $user) }}" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-sp-primary border border-sp-primary/30 rounded hover:bg-sp-primary/5">
                            <i class="bi bi-shield-lock"></i> Atur Akses
                        </a>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</div>
@endsection
