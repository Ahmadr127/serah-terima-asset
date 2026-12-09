@extends('layouts.app')

@section('title', 'Detail Serah Terima Aset')

@section('content')
@php
    $h = is_array($handover) ? $handover : (array) $handover;
    $asset = $h['asset'] ?? [];
    $from = $h['from'] ?? [];
    $to = $h['to'] ?? [];
    $docNo = $h['document_number'] ?? ('#'.($h['id'] ?? ''));
@endphp
<div class="w-full space-y-4">
    <div class="flex items-center justify-between gap-3">
        <div>
            <a href="{{ route('asset-handovers.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            <h1 class="text-xl font-bold text-gray-800 mt-1">Detail Serah Terima</h1>
            <p class="text-sm text-gray-500">Dokumen <span class="font-mono">{{ $docNo }}</span> (sumber: assets_rs)</p>
        </div>
        <div class="flex items-center gap-2">
            @if(!empty($h['has_attachment']) && !empty($h['id']))
                <a href="{{ route('asset-handovers.attachment', $h['id']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-700 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                    <i class="bi bi-paperclip"></i> Lampiran
                </a>
            @endif
            <button onclick="window.print()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                <i class="bi bi-printer"></i> Cetak
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
            <i class="bi bi-check-circle"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('warning'))
        <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
            <i class="bi bi-exclamation-triangle"></i> {{ session('warning') }}
        </div>
    @endif

    <x-card>
        <x-slot name="title">Informasi Dokumen</x-slot>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div>
                <div class="text-xs text-gray-500">No. Dokumen</div>
                <div class="font-semibold font-mono">{{ $docNo }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500">Tanggal Serah Terima</div>
                <div class="font-semibold">{{ !empty($h['handover_date']) ? \Carbon\Carbon::parse($h['handover_date'])->translatedFormat('d F Y') : '—' }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500">Status</div>
                <div class="font-semibold">{{ $h['status'] ?? '—' }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500">Dibuat</div>
                <div>{{ !empty($h['created_at']) ? \Carbon\Carbon::parse($h['created_at'])->format('d/m/Y H:i') : '—' }}
                    @if(!empty($h['created_by'])) <span class="text-gray-400">oleh #{{ $h['created_by'] }}</span>@endif
                </div>
            </div>
        </div>
    </x-card>

    <x-card>
        <x-slot name="title">Aset</x-slot>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div>
                <div class="text-xs text-gray-500">Kode Aset</div>
                <div class="font-semibold font-mono">{{ $asset['kode'] ?? '—' }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500">Nama Aset</div>
                <div class="font-semibold">{{ $asset['nama_asset'] ?? '—' }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500">Tipe</div>
                <div>{{ $asset['tipe'] ?? '—' }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500">Lokasi Aset (master)</div>
                <div>{{ $asset['lokasi'] ?? '—' }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500">PIC Saat Ini (master assets_rs)</div>
                <div>
                    {{ data_get($asset, 'pic.nama', '—') }}
                    @if(data_get($asset, 'pic.unit')) <span class="text-gray-400">— {{ data_get($asset, 'pic.unit') }}</span>@endif
                </div>
            </div>
            @if(!empty($h['fixed_asset_id']))
            <div>
                <div class="text-xs text-gray-500">ID Aset (assets_rs)</div>
                <div class="font-mono">{{ $h['fixed_asset_id'] }}</div>
            </div>
            @endif
        </div>
    </x-card>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <x-card>
            <x-slot name="title">Pihak Menyerahkan (PIC Lama)</x-slot>
            <div class="space-y-2 text-sm">
                <div><div class="text-xs text-gray-500">Nama</div><div class="font-semibold">{{ $from['nama'] ?? '—' }}</div></div>
                <div><div class="text-xs text-gray-500">NIP / Username</div><div>{{ $from['nip'] ?? '—' }} @if(!empty($from['username']))<span class="text-gray-400">({{ $from['username'] }})</span>@endif</div></div>
                <div><div class="text-xs text-gray-500">Unit</div><div>{{ $from['unit'] ?? '—' }}</div></div>
            </div>
        </x-card>
        <x-card>
            <x-slot name="title">Pihak Menerima (PIC Baru)</x-slot>
            <div class="space-y-2 text-sm">
                <div><div class="text-xs text-gray-500">Nama</div><div class="font-semibold">{{ $to['nama'] ?? '—' }}</div></div>
                <div><div class="text-xs text-gray-500">NIP / Username</div><div>{{ $to['nip'] ?? '—' }} @if(!empty($to['username']))<span class="text-gray-400">({{ $to['username'] }})</span>@endif</div></div>
                <div><div class="text-xs text-gray-500">Unit</div><div>{{ $to['unit'] ?? '—' }}</div></div>
            </div>
        </x-card>
    </div>

    <x-card>
        <x-slot name="title">Detail Perpindahan</x-slot>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div><div class="text-xs text-gray-500">Kondisi</div><div>{{ $h['condition'] ?? '—' }}</div></div>
            <div><div class="text-xs text-gray-500">Status Aset</div><div>{{ $h['asset_status'] ?? '—' }}</div></div>
            <div class="md:col-span-2"><div class="text-xs text-gray-500">Catatan</div><div class="whitespace-pre-line">{{ $h['notes'] ?? '—' }}</div></div>
        </div>
    </x-card>

    {{-- Tanda tangan pemberi (disimpan lokal, assets_rs tidak punya field TTD). --}}
    <x-card>
        <x-slot name="title">Tanda Tangan Pemberi</x-slot>
        <x-slot name="subtitle">Disimpan di aplikasi ini sebagai berkas PNG, ditautkan ke dokumen assets_rs.</x-slot>

        @if(! $signature)
            <div class="rounded-md border border-gray-200 bg-gray-50 px-3 py-4 text-sm text-gray-500">
                <i class="bi bi-info-circle"></i> Dokumen ini belum memiliki tanda tangan pemberi.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                <div class="md:col-span-2 space-y-2">
                    <div>
                        <div class="text-xs text-gray-500">Penanda tangan (pemberi / PIC lama)</div>
                        <div class="font-semibold">{{ $signature->signer_name ?: '—' }}</div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <div class="text-xs text-gray-500">NIP / Username</div>
                            <div>{{ $signature->signer_nip ?: '—' }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Unit</div>
                            <div>{{ $signature->signer_unit ?: '—' }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Ditandatangani</div>
                            <div>{{ $signature->signedAtLabel() }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Berkas</div>
                            <div class="text-xs text-gray-600 font-mono break-all">{{ $signature->file_path }}</div>
                        </div>
                    </div>
                </div>
                <div>
                    <div class="text-xs text-gray-500 mb-1">Gambar tanda tangan</div>
                    @if($signature->fileExists())
                        <div class="rounded-md border border-gray-200 bg-white p-2">
                            <img src="{{ route('asset-handovers.signature', $h['id']) }}" alt="Tanda tangan pemberi"
                                 class="w-full h-auto max-h-40 object-contain">
                        </div>
                    @else
                        <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                            Berkas tanda tangan tidak ditemukan di storage.
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </x-card>

    <div class="text-xs text-gray-400 pb-4">
        Dokumen ini dibuat oleh sistem serah-terima-asset dan disimpan di assets_rs. Pemindahan PIC aset dilakukan secara atomik oleh assets_rs.
    </div>
</div>

<style>
@media print {
    .sidebar, nav, header, button, a[href="{{ route('asset-handovers.index') }}"] { display: none !important; }
    body { background: white; }
}
</style>
@endsection
