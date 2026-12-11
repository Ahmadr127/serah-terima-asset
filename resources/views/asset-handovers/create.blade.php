@extends('layouts.app')

@section('title', 'Buat Serah Terima Aset')

@section('content')
@php
    $conditionOptions = collect([['value' => '', 'label' => '-- Tidak diubah --']])
        ->merge(collect($options['conditions'] ?? [])->map(fn ($opt) => [
            'value' => $opt['id'],
            'label' => $opt['name'] ?? $opt['label'] ?? ('#'.$opt['id']),
        ]))
        ->values();

    $statusOptions = collect([['value' => '', 'label' => '-- Tidak diubah --']])
        ->merge(collect($options['statuses'] ?? [])->map(fn ($opt) => [
            'value' => $opt['id'],
            'label' => $opt['name'] ?? $opt['label'] ?? ('#'.$opt['id']),
        ]))
        ->values();

    $assetLabel = $asset
        ? $asset->asset_code.' — '.$asset->asset_name.' (PIC: '.($asset->pic_name ?: '—').')'
        : null;
@endphp
<div class="w-full space-y-4">
    <div class="flex items-center justify-between gap-3">
        <div>
            <a href="{{ route('asset-handovers.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            <h1 class="text-xl font-bold text-gray-800 mt-1">Buat Serah Terima Aset</h1>
            <p class="text-sm text-gray-500">Dokumen dibuat melalui API <code>assets_rs</code>. PIC Lama dari aset, PIC Baru dipilih dari <code>db_user</code>.</p>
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

    {{-- 1) Pilih aset: searchable select dengan pencarian langsung ke assets_rs --}}
    <x-card>
        <x-slot name="title">1. Pilih Aset (sumber: assets_rs)</x-slot>
        <x-slot name="subtitle">Ketik kode, nama, atau nomor inventaris. Hasil diambil langsung dari API assets_rs.</x-slot>

        <form method="GET" action="{{ route('asset-handovers.create') }}" class="flex flex-wrap gap-2 items-end" id="asset-search-form">
            <div class="flex-1 min-w-[280px]">
                <x-searchable-select
                    name="external_id"
                    label="Aset"
                    :options="[]"
                    :selected="old('external_id', $asset?->external_id)"
                    :selected-label="$assetLabel"
                    :remote="route('asset-handovers.search-assets')"
                    :min-chars="2"
                    placeholder="-- Cari dan pilih aset --"
                    :required="true"
                    class="mb-0"
                />
            </div>
            <button class="px-3 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Pilih Aset</button>
            @if($asset)
                <a href="{{ route('asset-handovers.create') }}" class="px-3 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
            @endif
        </form>

        @if($assetError)
            <div class="mt-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $assetError }}</div>
        @endif

        @if($asset)
            <div class="mt-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-gray-800 mt-1">{{ $asset->asset_name }}</div>
                        <div class="text-xs text-gray-600 font-mono">{{ $asset->asset_code }} @if($asset->asset_number) · No. Inventaris: {{ $asset->asset_number }} @endif</div>
                        <div class="text-xs text-gray-600 mt-1">PIC Lama saat ini: <span class="font-semibold">{{ $asset->pic_name ?: '—' }}</span>@if($asset->pic_nip) <span class="text-gray-400">({{ $asset->pic_nip }})</span>@endif</div>
                    </div>
                    <a href="{{ route('asset-handovers.create') }}" class="flex-shrink-0 text-xs text-gray-500 hover:text-gray-700 underline">Ganti</a>
                </div>
            </div>
        @else
            <p class="mt-3 text-xs text-gray-500">Aset yang dipilih akan disinkronkan ke snapshot lokal sebelum dokumen serah terima dikirim ke assets_rs.</p>
        @endif
    </x-card>

    {{-- 2) Form serah terima --}}
    <x-card>
        <x-slot name="title">2. Isi Dokumen Serah Terima</x-slot>

        <form method="POST" action="{{ route('asset-handovers.store') }}" enctype="multipart/form-data" class="space-y-4" id="handover-form">
            @csrf
            <input type="hidden" name="external_id" value="{{ old('external_id', $asset?->external_id) }}">

            @if(!$asset)
                <div class="rounded-md border border-gray-200 bg-gray-50 px-3 py-3 text-sm text-gray-600">
                    Pilih aset terlebih dahulu pada langkah 1.
                </div>
            @endif

            {{-- Petugas yang memproses serah terima; otomatis terpilih sesuai user login. --}}
            <x-searchable-select
                name="petugas_user_id"
                label="Petugas (db_user)"
                :options="$userOptions"
                :selected="old('petugas_user_id', auth()->user()?->db_user_id)"
                placeholder="-- Pilih Petugas --"
                :required="true"
                :disabled="!$asset"
                hint="Otomatis terpilih sesuai user login. Ubah bila petugas yang memproses berbeda."
                class="mb-0"
            />
            @if($usersError)
                <p class="-mt-2 text-xs text-amber-700">Gagal memuat user db_user: {{ $usersError }}</p>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <x-searchable-select
                        name="to_user_id"
                        label="PIC Baru (db_user)"
                        :options="$userOptions"
                        :selected="old('to_user_id')"
                        placeholder="-- Pilih PIC Baru --"
                        :required="true"
                        :disabled="!$asset"
                        hint="Sumber: db_user (read-only). ID dikirim sebagai to_user_id ke assets_rs."
                    />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Unit PIC Baru</label>
                    <input type="text" id="to_unit_display" value="" readonly
                           placeholder="Terisi otomatis dari unit PIC Baru"
                           class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-gray-100 text-gray-700 cursor-not-allowed">
                    <p class="mt-1 text-xs text-gray-500">Diambil dari <code>db_user.users.unit_id</code> milik PIC Baru (tidak dapat diubah).</p>
                </div>

                <x-input name="handover_date" label="Tanggal Serah Terima" type="date" :required="true" :value="old('handover_date', now()->toDateString())" />

                <div>
                    <x-searchable-select
                        name="condition_id"
                        label="Kondisi (opsional)"
                        :options="$conditionOptions"
                        :selected="old('condition_id')"
                        placeholder="-- Tidak diubah --"
                        :disabled="!$asset"
                    />
                </div>

                <div>
                    <x-searchable-select
                        name="status_id"
                        label="Status Aset (opsional)"
                        :options="$statusOptions"
                        :selected="old('status_id')"
                        placeholder="-- Tidak diubah --"
                        :disabled="!$asset"
                    />
                    @if($optionsError)
                        <p class="-mt-2 mb-2 text-xs text-amber-700">Opsi assets_rs tidak lengkap: {{ $optionsError }}</p>
                    @endif
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Lampiran (PDF/JPG/PNG, maks 5MB)</label>
                    <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-sm" {{ !$asset ? 'disabled' : '' }}>
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Catatan</label>
                <textarea name="notes" rows="3" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md" placeholder="Catatan serah terima (opsional)" {{ !$asset ? 'disabled' : '' }}>{{ old('notes') }}</textarea>
            </div>

            {{-- 3) Tanda tangan digital QR (dari NIP) --}}
            @include('asset-handovers._form')

            <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                <strong>Perhatian:</strong> aksi ini akan membuat dokumen serah terima di <code>assets_rs</code> dan <strong>memindahkan PIC aset</strong> ke PIC Baru yang dipilih (atomik di assets_rs).
            </div>

            <div class="flex items-center gap-2 pt-2 border-t border-gray-100">
                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark disabled:opacity-50" {{ !$asset ? 'disabled' : '' }}>
                    <i class="bi bi-save"></i> Simpan & Buat Dokumen
                </button>
                <a href="{{ route('asset-handovers.index') }}" class="px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Batal</a>
            </div>
        </form>
    </x-card>
</div>
@endsection

@push('scripts')
@include('asset-handovers._form-scripts')
<script>
/* ---------- Unit PIC Baru: auto-fill tampilan ---------- */
document.addEventListener('change', function (event) {
    if (!event.target || event.target.id !== 'to_user_id') return;

    const selected = (event.detail && event.detail.option) ? event.detail.option : {};
    const unitInput = document.getElementById('to_unit_display');
    if (unitInput) {
        const namaUnit = selected.unit || '';
        const kodeUnit = selected.unitCode || '';
        unitInput.value = namaUnit ? (kodeUnit ? namaUnit + ' (' + kodeUnit + ')' : namaUnit) : '';
    }
});
</script>
@endpush
