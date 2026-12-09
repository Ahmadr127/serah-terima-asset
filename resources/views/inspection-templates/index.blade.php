@extends('layouts.app')

@section('title', 'Template Pemeriksaan')

@section('content')
<div class="w-full space-y-4">
    <x-card padding="false">
        <x-slot name="title">Template Pemeriksaan</x-slot>
        <x-slot name="subtitle">Checklist kondisi aset per jenis barang. Template aktif dipakai otomatis saat penginputan serah terima.</x-slot>
        <x-slot name="actions">
            <a href="{{ route('inspection-item-types.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-700 border border-gray-300 rounded-md bg-white hover:bg-gray-50 transition-colors">
                <i class="bi bi-tags"></i> Jenis Barang
            </a>
            <a href="{{ route('inspection-templates.create') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                <i class="bi bi-plus-lg"></i> Tambah Template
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
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Cari template</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Kode / nama template..."
                           class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/30">
                </div>
                <div class="min-w-[200px]">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Jenis Barang</label>
                    <select name="item_type_id" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white">
                        <option value="">Semua jenis</option>
                        @foreach($itemTypes as $type)
                            <option value="{{ $type->id }}" @selected((string) $itemTypeId === (string) $type->id)>{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
                <input type="hidden" name="per_page" value="{{ request('per_page', 15) }}">
                <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Filter</button>
                <a href="{{ route('inspection-templates.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
            </form>
        </div>

        <x-table
            :columns="['Jenis Barang', 'Template', 'Butir', 'Status', 'Aksi']"
            :pagination="$templates"
            empty="Belum ada template pemeriksaan."
        >
            @foreach($templates as $template)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5">
                        <div class="font-semibold text-gray-800">{{ $template->itemType?->name ?? '—' }}</div>
                        <div class="text-xs font-mono text-gray-500">{{ $template->itemType?->code }}</div>
                    </td>
                    <td class="px-4 py-2.5">
                        <div class="font-medium text-gray-800">{{ $template->name }}</div>
                        <div class="text-xs font-mono text-gray-500">{{ $template->code }}</div>
                        @if($template->description)
                            <div class="text-xs text-gray-400 mt-0.5 max-w-md">{{ $template->description }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-sm">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-full bg-blue-100 text-blue-700">
                            <i class="bi bi-list-check"></i>{{ $template->items_count }}
                        </span>
                    </td>
                    <td class="px-4 py-2.5">
                        @if($template->is_active)
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800">Aktif</span>
                        @else
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-gray-200 text-gray-700">Non-Aktif</span>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 whitespace-nowrap">
                        <div class="flex items-center gap-1.5">
                            <a href="{{ route('inspection-templates.edit', $template) }}"
                               class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-sp-primary border border-sp-primary/30 rounded hover:bg-sp-primary/5">
                                <i class="bi bi-pencil"></i> Edit
                            </a>
                            <form action="{{ route('inspection-templates.destroy', $template) }}" method="POST" class="inline"
                                  onsubmit="return confirm('Hapus template {{ $template->name }}?')">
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
