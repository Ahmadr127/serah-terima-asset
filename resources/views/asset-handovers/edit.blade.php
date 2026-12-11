@extends('layouts.app')

@section('title', 'Edit Serah Terima Aset')

@section('content')
@php
    $h = is_array($handover) ? $handover : (array) $handover;
    $assetData = $h['asset'] ?? [];
    $from = $h['from'] ?? [];
    $to = $h['to'] ?? [];
    $officer = $officer ?? null;
    $docNo = $h['document_number'] ?? ('#'.($h['id'] ?? ''));
@endphp
<div class="w-full space-y-4">
    <div class="flex items-center justify-between gap-3">
        <div>
            <a href="{{ route('asset-handovers.show', $h['id'] ?? 0) }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700">
                <i class="bi bi-arrow-left"></i> Kembali ke Detail
            </a>
            <h1 class="text-xl font-bold text-gray-800 mt-1">Edit Data Serah Terima</h1>
            <p class="text-sm text-gray-500">Dokumen <span class="font-mono">{{ $docNo }}</span>. Data dokumen dikelola oleh <code>assets_rs</code>; di sini Anda dapat memperbarui petugas dan tanda tangan digital (QR dari NIP).</p>
        </div>
    </div>

    @if(session('error'))
        <div class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
            </ul>
        </div>
    @endif

    <x-card>
        <x-slot name="title">Informasi Dokumen (read-only)</x-slot>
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
                <div class="text-xs text-gray-500">Aset</div>
                <div class="font-semibold">{{ data_get($assetData, 'nama_asset', '—') }}</div>
                <div class="text-xs text-gray-500 font-mono">{{ data_get($assetData, 'kode', '') }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500">PIC Lama → PIC Baru</div>
                <div class="font-semibold">{{ data_get($from, 'nama', '—') }} <span class="text-gray-400 font-normal">→</span> {{ data_get($to, 'nama', '—') }}</div>
            </div>
        </div>
    </x-card>

    <x-card>
        <x-slot name="title">Perbarui Data Lokal Dokumen</x-slot>
        <x-slot name="subtitle">Petugas dan tanda tangan digital (QR) disimpan di aplikasi ini. QR dibuat dari NIP penandatangan.</x-slot>

        <form method="POST" action="{{ route('asset-handovers.update', $h['id']) }}" class="space-y-4" id="handover-edit-form">
            @csrf
            @method('PUT')

            <x-searchable-select
                name="petugas_user_id"
                label="Petugas (db_user)"
                :options="$userOptions"
                :selected="old('petugas_user_id', $officer?->db_user_id ?? auth()->user()?->db_user_id)"
                placeholder="-- Pilih Petugas --"
                :required="true"
                hint="Otomatis terpilih sesuai user login. Ubah bila petugas yang memproses berbeda."
            />

            <div class="border-t border-gray-100"></div>

            @include('asset-handovers._form')

            <div class="flex items-center gap-2 pt-2 border-t border-gray-100">
                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-save"></i> Simpan Perubahan
                </button>
                <a href="{{ route('asset-handovers.show', $h['id']) }}" class="px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Batal</a>
            </div>
        </form>
    </x-card>
</div>
@endsection

@push('scripts')
@include('asset-handovers._form-scripts')
@endpush
