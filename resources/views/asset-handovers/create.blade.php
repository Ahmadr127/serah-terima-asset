@extends('layouts.app')

@section('title', 'Buat Serah Terima Aset')

@section('content')
<div class="w-full space-y-4">
    <div class="flex items-center justify-between gap-3">
        <div>
            <a href="{{ route('asset-handovers.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            <h1 class="text-xl font-bold text-gray-800 mt-1">Buat Serah Terima Aset</h1>
            <p class="text-sm text-gray-500">Dokumen akan dibuat melalui API <code>assets_rs</code>. PIC penerima diambil dari <code>db_user</code>.</p>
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

    {{-- 1) Pilih aset --}}
    <x-card>
        <x-slot name="title">1. Pilih Aset (sumber: assets_rs)</x-slot>
        <form method="GET" action="{{ route('asset-handovers.create') }}" class="flex flex-wrap gap-2 items-end">
            <div class="flex-1 min-w-[240px]">
                <label class="block text-xs font-semibold text-gray-600 mb-1">Cari aset (kode / nama / no inventaris)</label>
                <input type="text" name="q" value="{{ $assetSearch }}" placeholder="Contoh: FAPK/726 atau PC RAKITAN..."
                       class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/30">
            </div>
            <button class="px-3 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Cari Aset</button>
        </form>

        @if($assetSearchError)
            <div class="mt-3 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">{{ $assetSearchError }}</div>
        @endif

        @if($assetSearch !== '' && !$asset)
            <div class="mt-3">
                <x-table :columns="['Kode', 'Nama Aset', 'PIC Saat Ini', 'Aksi']" empty="Tidak ada aset cocok.">
                    @foreach($assetResults as $a)
                        @php
                            $aArr = is_array($a) ? $a : (array) $a;
                            $extId = $aArr['external_id'] ?? $aArr['id'] ?? null;
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-3 py-2 font-mono text-xs">{{ $aArr['asset_code'] ?? $aArr['kode_manual'] ?? $aArr['kode'] ?? '—' }}</td>
                            <td class="px-3 py-2">{{ $aArr['asset_name'] ?? $aArr['nama_asset'] ?? '—' }}</td>
                            <td class="px-3 py-2 text-xs text-gray-600">{{ $aArr['pic_name'] ?? $aArr['pic'] ?? '—' }}</td>
                            <td class="px-3 py-2 text-right">
                                @if($extId)
                                    <a href="{{ route('asset-handovers.create', ['external_id' => $extId]) }}" class="inline-flex px-2 py-1 text-xs font-semibold text-white bg-emerald-600 rounded hover:bg-emerald-700">Pilih</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-table>
                <p class="mt-1 text-xs text-gray-500">Menampilkan maksimal 10 hasil pertama. Persempit pencarian bila aset belum terlihat.</p>
            </div>
        @endif

        @if($asset)
            <div class="mt-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-xs font-semibold text-emerald-700 uppercase">Aset dipilih</div>
                        <div class="text-sm font-semibold text-gray-800 mt-1">{{ $asset->asset_name }}</div>
                        <div class="text-xs text-gray-600 font-mono">{{ $asset->asset_code }} @if($asset->inventory_number) · No. Inventaris: {{ $asset->inventory_number }} @endif</div>
                        <div class="text-xs text-gray-600 mt-1">PIC saat ini (snapshot lokal): <span class="font-semibold">{{ $asset->pic_name ?: '—' }}</span> @if($asset->location_label) · Lokasi: {{ $asset->location_label }} @endif</div>
                        <div class="text-[11px] text-gray-400 mt-1">external_id (assets_rs): {{ $asset->external_id }}</div>
                    </div>
                    <a href="{{ route('asset-handovers.create') }}" class="text-xs text-gray-500 hover:text-gray-700 underline">Ganti</a>
                </div>
            </div>
        @elseif($assetError)
            <div class="mt-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $assetError }}</div>
        @else
            <p class="mt-3 text-xs text-gray-500">Cari lalu pilih aset. Aset yang dipilih akan disinkronkan ke snapshot lokal sebelum form serah terima dikirim ke assets_rs.</p>
        @endif
    </x-card>

    {{-- 2) Form serah terima --}}
    <x-card>
        <x-slot name="title">2. Isi Dokumen Serah Terima</x-slot>

        <form method="POST" action="{{ route('asset-handovers.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <input type="hidden" name="external_id" value="{{ old('external_id', $asset?->external_id) }}">

            @if(!$asset)
                <div class="rounded-md border border-gray-200 bg-gray-50 px-3 py-3 text-sm text-gray-600">
                    Pilih aset terlebih dahulu pada langkah 1.
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">PIC Penerima (db_user) <span class="text-red-500">*</span></label>
                    <select name="to_user_id" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-white" {{ !$asset ? 'disabled' : '' }} required>
                        <option value="">-- Pilih PIC penerima --</option>
                        @foreach($users as $u)
                            @php
                                $uid = $u->id ?? null;
                                $label = ($u->nama_lengkap ?? $u->name ?? $u->username ?? 'User #'.$uid);
                                $extra = trim(($u->nip ?? '') . (($u->nip && ($u->nama_unit ?? null)) ? ' · ' : '') . ($u->nama_unit ?? ''));
                            @endphp
                            @if($uid)
                                <option value="{{ $uid }}" @selected((string)old('to_user_id') === (string)$uid)>
                                    {{ $label }}@if($extra) ({{ $extra }})@endif
                                </option>
                            @endif
                        @endforeach
                    </select>
                    @if($usersError)
                        <p class="mt-1 text-xs text-amber-700">Gagal memuat user db_user: {{ $usersError }}</p>
                    @else
                        <p class="mt-1 text-xs text-gray-500">Sumber user: db_user (read-only). ID dikirim sebagai <code>to_user_id</code> ke assets_rs.</p>
                    @endif
                </div>

                <x-input name="handover_date" label="Tanggal Serah Terima" type="date" :required="true" :value="old('handover_date', now()->toDateString())" />

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Lokasi (opsional)</label>
                    <select name="location_id" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-white" {{ !$asset ? 'disabled' : '' }}>
                        <option value="">-- Tidak diubah / pilih lokasi --</option>
                        @foreach(($options['locations'] ?? []) as $opt)
                            <option value="{{ $opt['id'] }}" @selected((string)old('location_id') === (string)$opt['id'])>{{ $opt['name'] ?? $opt['label'] ?? ('#'.$opt['id']) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Kondisi (opsional)</label>
                    <select name="condition_id" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-white" {{ !$asset ? 'disabled' : '' }}>
                        <option value="">-- Tidak diubah --</option>
                        @foreach(($options['conditions'] ?? []) as $opt)
                            <option value="{{ $opt['id'] }}" @selected((string)old('condition_id') === (string)$opt['id'])>{{ $opt['name'] ?? $opt['label'] ?? ('#'.$opt['id']) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Status Aset (opsional)</label>
                    <select name="status_id" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-white" {{ !$asset ? 'disabled' : '' }}>
                        <option value="">-- Tidak diubah --</option>
                        @foreach(($options['statuses'] ?? []) as $opt)
                            <option value="{{ $opt['id'] }}" @selected((string)old('status_id') === (string)$opt['id'])>{{ $opt['name'] ?? $opt['label'] ?? ('#'.$opt['id']) }}</option>
                        @endforeach
                    </select>
                    @if($optionsError)
                        <p class="mt-1 text-xs text-amber-700">Opsi assets_rs tidak lengkap: {{ $optionsError }}</p>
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

            @include('asset-handovers.partials.inspection', [
                'itemTypes' => $itemTypes,
                'selectedItemType' => $selectedItemType,
                'inspectionTemplate' => $inspectionTemplate,
                'resolution' => $resolution,
                'asset' => $asset,
            ])

            <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                <strong>Perhatian:</strong> aksi ini akan membuat dokumen serah terima di <code>assets_rs</code> dan <strong>memindahkan PIC aset</strong> ke penerima yang dipilih (atomik di assets_rs).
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
