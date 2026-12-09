@extends('layouts.app')

@section('title', 'Detail Aset')

@section('content')
@php
    $p = is_array($payload) ? $payload : [];
    $pic = $p['pic_user'] ?? [];
@endphp
<div class="w-full space-y-4">
    <div class="flex items-center justify-between gap-3">
        <div>
            <a href="{{ route('assets.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            <h1 class="text-xl font-bold text-gray-800 mt-1">Detail Aset</h1>
            <p class="text-sm text-gray-500">{{ $asset->asset_code }} — {{ $asset->asset_name }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('asset-handovers.create', ['external_id' => $asset->external_id]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                <i class="bi bi-arrow-left-right"></i> Serah Terima
            </a>
        </div>
    </div>

    <x-card>
        <x-slot name="title">Informasi Aset</x-slot>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div><div class="text-xs text-gray-500">Kode Aset</div><div class="font-semibold font-mono">{{ $asset->asset_code ?: '—' }}</div></div>
            <div><div class="text-xs text-gray-500">No. Inventaris</div><div>{{ $asset->asset_number ?: '—' }}</div></div>
            <div class="md:col-span-2"><div class="text-xs text-gray-500">Nama Aset</div><div class="font-semibold">{{ $asset->asset_name ?: '—' }}</div></div>
            <div><div class="text-xs text-gray-500">Tipe</div><div>{{ $asset->asset_type ?: '—' }}</div></div>
            <div><div class="text-xs text-gray-500">Kategori</div><div>{{ $p['kategori'] ?? '—' }}</div></div>
            <div><div class="text-xs text-gray-500">Merk</div><div>{{ $asset->brand ?: ($p['brand'] ?? '—') }}</div></div>
            <div><div class="text-xs text-gray-500">Model</div><div>{{ $p['model'] ?? $asset->model ?? '—' }}</div></div>
            <div><div class="text-xs text-gray-500">Serial Number</div><div>{{ $asset->serial_number ?: '—' }}</div></div>
            <div><div class="text-xs text-gray-500">Tahun Pembelian</div><div>{{ $p['tahun_pembelian'] ?? '—' }}</div></div>
        </div>
    </x-card>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <x-card>
            <x-slot name="title">Status & Lokasi</x-slot>
            <div class="space-y-2 text-sm">
                <div><div class="text-xs text-gray-500">Status</div><div class="font-semibold">{{ $asset->asset_status ?: '—' }}</div></div>
                <div><div class="text-xs text-gray-500">Kondisi</div><div>{{ $asset->condition_label ?: '—' }}</div></div>
                <div><div class="text-xs text-gray-500">Lokasi</div><div>{{ $asset->location_label ?: '—' }}</div></div>
            </div>
        </x-card>
        <x-card>
            <x-slot name="title">PIC Saat Ini (assets_rs)</x-slot>
            <div class="space-y-2 text-sm">
                <div><div class="text-xs text-gray-500">Nama</div><div class="font-semibold">{{ $asset->pic_name ?: ($pic['nama_lengkap'] ?? '—') }}</div></div>
                <div><div class="text-xs text-gray-500">NIP / Username</div><div>{{ $asset->pic_nip ?: ($pic['nip'] ?? '—') }} @if(!empty($pic['username']))<span class="text-gray-400">({{ $pic['username'] }})</span>@endif</div></div>
                <div><div class="text-xs text-gray-500">Unit</div><div>{{ $asset->unit_name ?: ($pic['unit'] ?? '—') }}</div></div>
            </div>
        </x-card>
    </div>

    <x-card>
        <x-slot name="title">Metadata Sinkronisasi</x-slot>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div><div class="text-xs text-gray-500">External ID (assets_rs)</div><div class="font-mono">{{ $asset->external_id }}</div></div>
            <div><div class="text-xs text-gray-500">Sumber update terakhir (API)</div><div>{{ $asset->source_updated_at ? $asset->source_updated_at->format('d/m/Y H:i') : '—' }}</div></div>
            <div><div class="text-xs text-gray-500">Snapshot lokal diperbarui</div><div>{{ $asset->updated_at?->format('d/m/Y H:i') ?? '—' }}</div></div>
        </div>
    </x-card>
</div>
@endsection
