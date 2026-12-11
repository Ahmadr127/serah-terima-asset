@extends('layouts.app')

@section('title', 'Serah Terima Aset')

@section('content')
@php
    $total = $handovers->total();
@endphp
<div class="w-full">
    <x-card padding="false">
        <x-slot name="title">Serah Terima Aset</x-slot>
        <x-slot name="subtitle">Dokumen serah terima. Sumber data: API assets_rs (PIC: db_user).</x-slot>
        <x-slot name="actions">
            <a href="{{ route('asset-handovers.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                <i class="bi bi-plus-lg"></i> Buat Serah Terima
            </a>
        </x-slot>

        @if($error)
            <div class="mx-4 mt-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                <i class="bi bi-exclamation-triangle"></i> Data dari API assets_rs tidak dapat dimuat: {{ $error }}
            </div>
        @endif

        @if(session('success'))
            <div class="mx-4 mt-4 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
                <i class="bi bi-check-circle"></i> {{ session('success') }}
            </div>
        @endif

        <div class="px-4 py-3 border-b border-gray-100">
            <form method="GET" class="flex flex-wrap gap-2 items-end">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Pencarian</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="No. dokumen / nama PIC..."
                           class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/30">
                </div>
                <input type="hidden" name="per_page" value="{{ $perPage }}">
                <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Cari</button>
                <a href="{{ route('asset-handovers.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
            </form>
        </div>

        <x-table
            :columns="['No. Dokumen', 'Tanggal', 'Aset', 'Dari (PIC Lama)', 'Kepada (PIC Baru)', 'Aksi']"
            :pagination="$handovers"
            :per-page="$perPage"
            empty="Belum ada dokumen serah terima."
        >
            @foreach($handovers as $row)
                @php $row = is_array($row) ? $row : (array) $row; @endphp
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5 font-mono text-xs whitespace-nowrap">{{ $row['document_number'] ?? '—' }}</td>
                    <td class="px-4 py-2.5 whitespace-nowrap">{{ !empty($row['handover_date']) ? \Carbon\Carbon::parse($row['handover_date'])->format('d/m/Y') : '—' }}</td>
                    <td class="px-4 py-2.5">
                        <div class="font-semibold text-gray-800">{{ data_get($row, 'asset.nama_asset', '—') }}</div>
                        <div class="text-[11px] text-gray-400">{{ data_get($row, 'asset.kode', '') }}</div>
                    </td>
                    <td class="px-4 py-2.5 text-xs">
                        <div>{{ data_get($row, 'from.nama', '—') }}</div>
                        @if(data_get($row, 'from.unit'))<div class="text-gray-400">{{ data_get($row, 'from.unit') }}</div>@endif
                    </td>
                    <td class="px-4 py-2.5 text-xs">
                        <div>{{ data_get($row, 'to.nama', '—') }}</div>
                        @if(data_get($row, 'to.unit'))<div class="text-gray-400">{{ data_get($row, 'to.unit') }}</div>@endif
                    </td>
                    {{-- <td class="px-4 py-2.5 text-xs">{{ $row['location'] ?? '—' }}</td> --}}
                    <td class="px-4 py-2.5 text-right whitespace-nowrap">
                        @if(!empty($row['id']))
                            <a href="{{ route('asset-handovers.show', $row['id']) }}" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-sp-primary border border-sp-primary/30 rounded hover:bg-sp-primary/5">Detail</a>
                            <a href="{{ route('asset-handovers.edit', $row['id']) }}" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-gray-600 border border-gray-300 rounded hover:bg-gray-50">Edit</a>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</div>
@endsection
