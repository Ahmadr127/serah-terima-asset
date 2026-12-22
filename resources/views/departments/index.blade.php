@extends('layouts.app')

@section('title', 'Departemen')

@section('content')
<div class="w-full">
    <x-card padding="false">
        <x-slot name="title">Departemen</x-slot>
        <x-slot name="subtitle">Master departemen lokal. Nama departemen mengikuti SSO saat sinkronisasi.</x-slot>
        <x-slot name="actions">
            <a href="{{ route('departments.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                <i class="bi bi-plus-lg"></i> Tambah Departemen
            </a>
        </x-slot>

        <div class="px-4 py-3 border-b border-gray-100">
            <form method="GET" class="flex flex-wrap gap-2 items-end">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Cari</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Nama / kode departemen..."
                           class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/30">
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
                <a href="{{ route('departments.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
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
            :columns="['Kode', 'Nama', 'Pengguna', 'Status', 'Aksi']"
            :pagination="$departments"
            empty="Belum ada departemen."
        >
            @foreach($departments as $department)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5 text-xs font-mono">{{ $department->code ?: '-' }}</td>
                    <td class="px-4 py-2.5 text-sm font-semibold text-gray-800">{{ $department->name }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $department->users_count }}</td>
                    <td class="px-4 py-2.5">
                        @if($department->is_active)
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800">Aktif</span>
                        @else
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-gray-200 text-gray-700">Non-Aktif</span>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-right whitespace-nowrap">
                        <a href="{{ route('departments.edit', $department) }}" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-sp-primary border border-sp-primary/30 rounded hover:bg-sp-primary/5">
                            <i class="bi bi-pencil"></i> Edit
                        </a>
                        <form action="{{ route('departments.destroy', $department) }}" method="POST" class="inline" onsubmit="return confirm('Hapus departemen {{ $department->name }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-red-600 border border-red-200 rounded hover:bg-red-50">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</div>
@endsection
