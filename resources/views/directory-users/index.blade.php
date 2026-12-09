@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
<div class="w-full space-y-4">
    <x-card padding="false">
        <x-slot name="title">Pengguna</x-slot>
        <x-slot name="subtitle">Sumber data: db_user (read-only). Data user dikelola di aplikasi sistem-user.</x-slot>

        @if($error)
            <div class="mx-4 mt-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                <i class="bi bi-exclamation-triangle"></i> Gagal membaca db_user: {{ $error }}
            </div>
        @endif

        <div class="px-4 py-3 border-b border-gray-100">
            <form method="GET" class="flex flex-wrap gap-2 items-end">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Cari pengguna</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Nama / NIP / username / email / unit..."
                           class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/30">
                </div>
                <div class="min-w-[200px]">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Unit</label>
                    <select name="unit_id" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white">
                        <option value="">Semua unit</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}" @selected((string)$unitId === (string)$unit->id)>
                                {{ $unit->nama_unit }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <input type="hidden" name="per_page" value="{{ request('per_page', 15) }}">
                <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Cari</button>
                <a href="{{ route('directory-users.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
            </form>
        </div>

        <x-table
            :columns="['Nama', 'NIP', 'Username', 'Email', 'Unit', 'Aksi']"
            :pagination="$users"
            empty="Tidak ada pengguna."
        >
            @foreach($users as $user)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5 font-semibold text-gray-800">{{ $user->nama_lengkap ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $user->nip ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-xs font-mono">{{ $user->username ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $user->email ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">
                        {{ $user->nama_unit ?? '—' }}
                        @if(!empty($user->kode_unit))<div class="text-gray-400">{{ $user->kode_unit }}</div>@endif
                    </td>
                    <td class="px-4 py-2.5 text-right whitespace-nowrap">
                        <a href="{{ route('directory-users.show', $user->id) }}" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-sp-primary border border-sp-primary/30 rounded hover:bg-sp-primary/5">Detail</a>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</div>
@endsection
