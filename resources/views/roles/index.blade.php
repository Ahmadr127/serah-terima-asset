@extends('layouts.app')

@section('title', 'Manajemen Role')

@section('content')
<div class="w-full space-y-4">
    {{-- Stats --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <x-stats label="Total Role" :value="$totalRoles" icon="bi-shield-lock-fill" color="bg-blue-500" />
        <x-stats label="Role Aktif" :value="$activeRoles" icon="bi-shield-check" color="bg-sp-primary" />
        <x-stats label="Role Tidak Aktif" :value="$inactiveRoles" icon="bi-shield-x" color="bg-red-500" />
    </div>

    <x-card padding="false">
        <x-slot name="title">Daftar Role</x-slot>
        <x-slot name="subtitle">Role menentukan hak akses pengguna. Permission diatur di form tambah/edit role.</x-slot>
        <x-slot name="actions">
            <form method="GET" class="relative">
                <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari role..."
                       class="pl-8 pr-3 py-1.5 text-sm border border-gray-300 rounded-full bg-gray-50 focus:bg-white focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary outline-none transition-colors w-44">
            </form>
            <a href="{{ route('roles.create') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors whitespace-nowrap">
                <i class="bi bi-plus-lg"></i> Tambah Role
            </a>
        </x-slot>

        @if(session('success'))
            <div class="mx-4 mt-4 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
                <i class="bi bi-check-circle"></i> {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="mx-4 mt-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
                <i class="bi bi-exclamation-triangle"></i> {{ session('error') }}
            </div>
        @endif

        <x-table
            :columns="['Role', 'Deskripsi', 'Pengguna', 'Permission', 'Status', 'Aksi']"
            :pagination="$roles"
        >
            @foreach($roles as $role)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="font-semibold text-gray-800">{{ $role->display_name }}</div>
                        <div class="text-xs font-mono text-gray-500">{{ $role->name }}</div>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600 max-w-xs">
                        {{ $role->description ?: '—' }}
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-700">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-full bg-blue-100 text-blue-700">
                            <i class="bi bi-people-fill"></i>{{ $role->users_count }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap gap-1 max-w-xs">
                            @forelse($role->permissions->take(3) as $permission)
                                <span class="inline-flex px-1.5 py-0.5 text-[.65rem] font-medium rounded bg-gray-100 text-gray-700">
                                    {{ $permission->display_name }}
                                </span>
                            @empty
                                <span class="text-xs text-gray-400">Tanpa permission</span>
                            @endforelse
                            @if($role->permissions->count() > 3)
                                <span class="inline-flex px-1.5 py-0.5 text-[.65rem] font-semibold rounded bg-sp-primary/10 text-sp-primary">
                                    +{{ $role->permissions->count() - 3 }} lain
                                </span>
                            @endif
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        @if($role->is_active)
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800">Aktif</span>
                        @else
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-gray-200 text-gray-700">Non-Aktif</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-1.5">
                            <a href="{{ route('roles.edit', $role) }}"
                               class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-sp-primary border border-sp-primary/30 rounded hover:bg-sp-primary/5">
                                <i class="bi bi-pencil"></i> Edit
                            </a>
                            <form action="{{ route('roles.destroy', $role) }}" method="POST" class="inline"
                                  onsubmit="return confirm('Yakin ingin menghapus role {{ $role->display_name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-red-600 border border-red-200 rounded hover:bg-red-50">
                                    <i class="bi bi-trash"></i> Hapus
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</div>
@endsection
