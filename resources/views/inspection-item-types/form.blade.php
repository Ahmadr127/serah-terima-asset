@extends('layouts.app')

@section('title', $method === 'POST' ? 'Tambah Jenis Barang' : 'Edit Jenis Barang')

@section('content')
@php $isEdit = $method !== 'POST'; @endphp
<div class="w-full space-y-4">
    <div>
        <a href="{{ route('inspection-item-types.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
        <h1 class="text-xl font-bold text-gray-800 mt-1">
            {{ $isEdit ? 'Edit Jenis Barang: '.$itemType->name : 'Tambah Jenis Barang' }}
        </h1>
        <p class="text-sm text-gray-500">
            Kata kunci dipakai untuk menebak jenis barang dari nama/tipe/brand aset di assets_rs.
        </p>
    </div>

    @if($errors->any())
        <div class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $action }}" method="POST">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <x-card>
            <x-slot name="title">Data Jenis Barang</x-slot>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-input name="name" label="Nama Jenis Barang" placeholder="Contoh: Laptop" :value="$itemType->name" :required="true" />
                <x-input name="code" label="Kode" placeholder="Contoh: laptop" :value="$itemType->code" :required="true" />
                <x-input name="icon" label="Ikon (Bootstrap Icons)" placeholder="bi-laptop" :value="$itemType->icon" />
                <x-input name="sort_order" label="Urutan" type="number" :value="$itemType->sort_order ?? 0" />
            </div>

            <div class="mb-3">
                <label for="description" class="block text-sm font-semibold text-sp-navy mb-1">Deskripsi</label>
                <textarea name="description" id="description" rows="2"
                          class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">{{ old('description', $itemType->description) }}</textarea>
                @error('description')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            <div class="mb-3">
                <label for="keywords" class="block text-sm font-semibold text-sp-navy mb-1">Kata Kunci Pencocokan</label>
                <textarea name="keywords" id="keywords" rows="5"
                          placeholder="laptop&#10;notebook&#10;thinkpad"
                          class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md font-mono outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">{{ old('keywords', implode("\n", $itemType->normalizedKeywords())) }}</textarea>
                @error('keywords')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                <p class="mt-1 text-xs text-gray-500">
                    Satu kata kunci per baris (boleh juga dipisah koma). Pencocokan dilakukan pada
                    <strong>nama aset</strong>, lalu <strong>tipe</strong>, lalu <strong>brand</strong> — huruf kecil, tanpa spasi di tepi.
                </p>
            </div>

            <div class="mb-1">
                <label for="is_active" class="block text-sm font-semibold text-sp-navy mb-1">Status</label>
                <select name="is_active" id="is_active"
                        class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md bg-white focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                    <option value="1" @selected((string) old('is_active', (int) ($itemType->is_active ?? 1)) === '1')>Aktif</option>
                    <option value="0" @selected((string) old('is_active', (int) ($itemType->is_active ?? 1)) === '0')>Tidak Aktif</option>
                </select>
                <p class="mt-1 text-xs text-gray-500">Jenis barang non-aktif tidak dipakai saat pencocokan otomatis.</p>
            </div>

            <x-slot name="footer">
                <div class="flex items-center justify-end gap-2">
                    <a href="{{ route('inspection-item-types.index') }}"
                       class="inline-flex items-center px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                        Batal
                    </a>
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                        <i class="bi bi-floppy"></i> {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Jenis' }}
                    </button>
                </div>
            </x-slot>
        </x-card>
    </form>
</div>
@endsection
