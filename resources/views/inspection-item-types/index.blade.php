@extends('layouts.app')

@section('title', 'Jenis Barang Pemeriksaan')

@section('content')
<div class="w-full space-y-4">
    <x-card padding="false">
        <x-slot name="title">Jenis Barang Pemeriksaan</x-slot>
        <x-slot name="subtitle">
            Master jenis barang (laptop, desktop pc, printer, ...) beserta kata kunci untuk mencocokkan aset dari assets_rs.
        </x-slot>
        <x-slot name="actions">
            <a href="{{ route('inspection-templates.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-700 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-list-check"></i> Template
            </a>
            <a href="{{ route('inspection-item-types.create') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                <i class="bi bi-plus-lg"></i> Tambah Jenis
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

        <div class="px-4 py-3 border-b border-gray-100">
            <form method="GET" class="flex flex-wrap gap-2 items-end">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Cari jenis barang</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Kode / nama / deskripsi..."
                           class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/30">
                </div>
                <input type="hidden" name="per_page" value="{{ request('per_page', 15) }}">
                <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Cari</button>
                <a href="{{ route('inspection-item-types.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
            </form>
        </div>

        <x-table
            :columns="['Jenis Barang', 'Kata Kunci', 'Template', 'Status', 'Aksi']"
            :pagination="$types"
            empty="Belum ada jenis barang."
        >
            @foreach($types as $type)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5">
                        <div class="font-semibold text-gray-800">{{ $type->name }}</div>
                        <div class="text-xs font-mono text-gray-500">{{ $type->code }}</div>
                        @if($type->description)
                            <div class="text-xs text-gray-400 mt-0.5 max-w-md">{{ $type->description }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-2.5">
                        <div class="flex flex-wrap gap-1 max-w-sm">
                            @forelse(array_slice($type->normalizedKeywords(), 0, 6) as $keyword)
                                <span class="inline-flex px-1.5 py-0.5 text-[.65rem] font-mono rounded bg-gray-100 text-gray-700">{{ $keyword }}</span>
                            @empty
                                <span class="text-xs text-amber-600">Belum ada kata kunci</span>
                            @endforelse
                            @if(count($type->normalizedKeywords()) > 6)
                                <span class="inline-flex px-1.5 py-0.5 text-[.65rem] font-semibold rounded bg-sp-primary/10 text-sp-primary">
                                    +{{ count($type->normalizedKeywords()) - 6 }}
                                </span>
                            @endif
                        </div>
                    </td>
                    <td class="px-4 py-2.5 text-sm">
                        <a href="{{ route('inspection-templates.index', ['item_type_id' => $type->id]) }}"
                           class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-full bg-blue-100 text-blue-700 hover:bg-blue-200">
                            <i class="bi bi-list-check"></i>{{ $type->templates_count }}
                        </a>
                    </td>
                    <td class="px-4 py-2.5">
                        @if($type->is_active)
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800">Aktif</span>
                        @else
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-gray-200 text-gray-700">Non-Aktif</span>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 whitespace-nowrap">
                        <div class="flex items-center gap-1.5">
                            <a href="{{ route('inspection-item-types.edit', $type) }}"
                               class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-sp-primary border border-sp-primary/30 rounded hover:bg-sp-primary/5">
                                <i class="bi bi-pencil"></i> Edit
                            </a>
                            <form action="{{ route('inspection-item-types.destroy', $type) }}" method="POST" class="inline"
                                  onsubmit="return confirm('Hapus jenis barang {{ $type->name }}?')">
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
