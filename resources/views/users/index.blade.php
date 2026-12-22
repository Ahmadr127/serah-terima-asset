@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
<div class="w-full">
    <x-card padding="false">
        <x-slot name="title">Pengguna</x-slot>
        <x-slot name="subtitle">Data pengguna lokal. Identitas (nama, NIK, email, username) bersumber dari SSO main-sso; password dikelola di SSO.</x-slot>
        <x-slot name="actions">
            <a href="{{ route('users.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                <i class="bi bi-person-plus"></i> Tambah Pengguna
            </a>
        </x-slot>

        <div class="mx-4 mt-4 rounded-md border border-blue-200 bg-blue-50 px-3 py-2 text-sm text-blue-800">
            <i class="bi bi-info-circle"></i>
            Identitas pengguna disinkronkan dari <strong>SSO main-sso</strong> (bukan disunting di sini).
            Halaman ini mengatur <strong>role</strong>, <strong>departemen</strong>, dan <strong>status aktif</strong>.
            Perubahan password dilakukan pengguna sendiri dari halaman Profil (lewat SSO).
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
                <div class="min-w-[180px]">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Departemen</label>
                    <select name="department_id" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white">
                        <option value="">Semua departemen</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) $departmentId === (string) $department->id)>{{ $department->name }}</option>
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
        @if(session('error'))
            <div class="mx-4 mt-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
                <i class="bi bi-exclamation-circle"></i> {{ session('error') }}
            </div>
        @endif

        <x-table
            :columns="['Pengguna', 'NIP', 'Username', 'Departemen', 'Role', 'Status', 'Aksi']"
            :pagination="$users"
            empty="Belum ada pengguna."
        >
            @foreach($users as $user)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5">
                        <div class="font-semibold text-gray-800">{{ $user->name }}</div>
                        <div class="text-xs text-gray-500">{{ $user->email ?? '-' }}</div>
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $user->nik ?? '-' }}</td>
                    <td class="px-4 py-2.5 text-xs font-mono">
                        {{ $user->username }}
                        @if($user->sso_id)
                            <span class="ml-1 inline-flex px-1.5 py-0.5 rounded bg-teal-100 text-teal-700 text-[10px] font-semibold" title="Terhubung ke SSO (sso_id {{ $user->sso_id }})">SSO</span>
                        @else
                            <span class="ml-1 inline-flex px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-semibold" title="Belum tertaut ke SSO; akan tertaut setelah sso:sync">Belum tertaut</span>
                        @endif
                    </td>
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
                        @if($user->id !== auth()->id())
                            <form action="{{ route('users.destroy', $user) }}" method="POST" class="inline"
                                  onsubmit="return confirm('Hapus pengguna {{ $user->name }}? User juga akan ditandai terhapus di SSO saat sinkronisasi berikutnya.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-red-600 border border-red-200 rounded hover:bg-red-50">
                                    <i class="bi bi-trash"></i> Hapus
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</div>
@endsection
