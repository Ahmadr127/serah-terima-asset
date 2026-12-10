@extends('layouts.app')

@section('title', 'Data Aset')

@section('content')
@php
    $isPaginator = $assets instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
    $total = $isPaginator ? $assets->total() : count($assets);
@endphp
<div class="w-full">
    <x-card padding="false">
        <x-slot name="title">Data Aset</x-slot>
        <x-slot name="subtitle">Sumber master: API assets_rs{{ $isTypeScoped ? ' (tipe: '.$typeName.')' : ' (semua tipe aset)' }}. Snapshot lokal disimpan saat aset dibuka.</x-slot>

        @if($error)
            <div class="mx-4 mt-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                <i class="bi bi-exclamation-triangle"></i> Gagal memuat dari API assets_rs (menampilkan snapshot lokal bila ada): {{ $error }}
            </div>
        @endif

        <div class="px-4 py-3 border-b border-gray-100">
            <form method="GET" class="flex flex-wrap gap-2 items-end">
                <div class="flex-1 min-w-[240px]">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Cari aset</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Kode / nama aset / serial / PIC..."
                           class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/30">
                </div>
                <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Cari</button>
                <a href="{{ route('assets.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
            </form>
        </div>

        <div class="px-4 py-2 text-xs text-gray-500 border-b border-gray-100 flex items-center justify-between">
            <div>Sumber: <span class="font-semibold">{{ $source === 'api' ? 'API assets_rs' : 'Snapshot lokal' }}</span></div>
            <div>Total: {{ $total }}</div>
        </div>

        <x-table
            :columns="['Kode', 'Nama Aset', 'Tipe', 'PIC / Unit', 'Lokasi', 'Kondisi', 'Status', 'Aksi']"
            :pagination="$isPaginator ? $assets : null"
            empty="Tidak ada data aset."
        >
            @foreach($assets as $row)
                @php $a = is_array($row) ? (object) $row : $row; @endphp
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5 font-mono text-xs whitespace-nowrap">{{ $a->asset_code ?? '—' }}</td>
                    <td class="px-4 py-2.5 max-w-[400px]">
                        <div class="font-semibold text-gray-800 truncate">{{ $a->asset_name ?? '—' }}</div>
                        @if(!empty($a->serial_number))<div class="text-[11px] text-gray-400">SN: {{ $a->serial_number }}</div>@endif
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $a->asset_type ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">
                        <div>{{ $a->pic_name ?? '—' }}</div>
                        @if(!empty($a->unit_name))<div class="text-gray-400">{{ $a->unit_name }}</div>@endif
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $a->location_label ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $a->condition_label ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $a->asset_status ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-right whitespace-nowrap">
                        @if(!empty($a->external_id))
                            <a href="{{ route('assets.show', $a->external_id) }}" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-sp-primary border border-sp-primary/30 rounded hover:bg-sp-primary/5">Detail</a>
                            <a href="{{ route('asset-handovers.create', ['external_id' => $a->external_id]) }}" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-emerald-700 border border-emerald-300 rounded hover:bg-emerald-50">Serah Terima</a>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</div>
@endsection
