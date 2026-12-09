@extends('layouts.app')

@section('title', $method === 'POST' ? 'Tambah Template Pemeriksaan' : 'Edit Template Pemeriksaan')

@section('content')
@php
    $isEdit = $method !== 'POST';

    $initialItems = collect($items)->map(function ($item) {
        return [
            'id' => $item->id,
            'group_label' => (string) ($item->group_label ?? ''),
            'name' => (string) ($item->name ?? ''),
            'hint' => (string) ($item->hint ?? ''),
            'is_active' => (bool) ($item->is_active ?? true),
        ];
    })->values()->all();

    $oldItems = old('items');
    if (is_array($oldItems)) {
        $initialItems = collect($oldItems)->map(function ($row) {
            return [
                'id' => $row['id'] ?? null,
                'group_label' => (string) ($row['group_label'] ?? ''),
                'name' => (string) ($row['name'] ?? ''),
                'hint' => (string) ($row['hint'] ?? ''),
                'is_active' => (bool) ($row['is_active'] ?? false),
            ];
        })->values()->all();
    }

    if ($initialItems === []) {
        $initialItems = [[
            'id' => null, 'group_label' => '', 'name' => '', 'hint' => '', 'is_active' => true,
        ]];
    }

    $groups = \App\Models\InspectionTemplateItem::GROUPS;
@endphp

<div class="w-full space-y-4">
    <div>
        <a href="{{ route('inspection-templates.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
        <h1 class="text-xl font-bold text-gray-800 mt-1">
            {{ $isEdit ? 'Edit Template: '.$template->name : 'Tambah Template Pemeriksaan' }}
        </h1>
        <p class="text-sm text-gray-500">
            Butir pemeriksaan diisi sesuai jenis barang, mis. laptop: engsel, baterai, keyboard; PC: monitor, keyboard, mouse.
        </p>
    </div>

    @if($errors->any())
        <div class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $action }}" method="POST" x-data="inspectionForm({{ Js::from($initialItems) }})">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <x-card>
            <x-slot name="title">1. Data Template</x-slot>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Jenis Barang <span class="text-red-500">*</span></label>
                    <select name="item_type_id" required
                            class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md bg-white focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                        <option value="">-- Pilih jenis barang --</option>
                        @foreach($itemTypes as $type)
                            <option value="{{ $type->id }}" @selected((string) old('item_type_id', $template->item_type_id) === (string) $type->id)>
                                {{ $type->name }} ({{ $type->code }})
                            </option>
                        @endforeach
                    </select>
                    @error('item_type_id')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    <p class="mt-1 text-xs text-gray-500">
                        Belum ada jenis barang yang cocok?
                        <a href="{{ route('inspection-item-types.create') }}" class="text-sp-primary underline">Tambah jenis barang</a>.
                    </p>
                </div>

                <x-input name="name" label="Nama Template" placeholder="Contoh: Laptop Standar" :value="$template->name" :required="true" />
                <x-input name="code" label="Kode Template" placeholder="Contoh: laptop_standar" :value="$template->code" :required="true" />

                <div class="md:col-span-2">
                    <label for="description" class="block text-sm font-semibold text-sp-navy mb-1">Deskripsi</label>
                    <textarea name="description" id="description" rows="2"
                              class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">{{ old('description', $template->description) }}</textarea>
                    @error('description')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="is_active" class="block text-sm font-semibold text-sp-navy mb-1">Status</label>
                    <select name="is_active" id="is_active"
                            class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md bg-white focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                        <option value="1" @selected((string) old('is_active', (int) ($template->is_active ?? 1)) === '1')>Aktif</option>
                        <option value="0" @selected((string) old('is_active', (int) ($template->is_active ?? 1)) === '0')>Tidak Aktif</option>
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Hanya template aktif yang dipakai otomatis saat serah terima.</p>
                </div>
            </div>
        </x-card>

        <x-card class="mt-4" padding="false">
            <x-slot name="title">2. Butir Pemeriksaan</x-slot>
            <x-slot name="subtitle">Urutan butir mengikuti urutan baris. Baris kosong diabaikan.</x-slot>
            <x-slot name="actions">
                <button type="button" @click="addRow()"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-plus-lg"></i> Tambah Butir
                </button>
            </x-slot>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="px-3 py-2.5 text-left font-semibold text-gray-700 w-48">Kelompok</th>
                            <th class="px-3 py-2.5 text-left font-semibold text-gray-700">Nama Butir</th>
                            <th class="px-3 py-2.5 text-left font-semibold text-gray-700">Petunjuk</th>
                            <th class="px-3 py-2.5 text-center font-semibold text-gray-700 w-20">Aktif</th>
                            <th class="px-3 py-2.5 w-14"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <template x-for="(row, index) in rows" :key="row.key">
                            <tr>
                                <td class="px-3 py-2 align-top">
                                    <input type="hidden" :name="`items[${index}][id]`" :value="row.id ?? ''">
                                    <input type="text" list="inspection-groups" :name="`items[${index}][group_label]`" x-model="row.group_label"
                                           placeholder="Fisik"
                                           class="w-full px-2 py-1.5 text-sm border border-gray-300 rounded-md">
                                </td>
                                <td class="px-3 py-2 align-top">
                                    <input type="text" :name="`items[${index}][name]`" x-model="row.name"
                                           placeholder="Engsel"
                                           class="w-full px-2 py-1.5 text-sm border border-gray-300 rounded-md">
                                </td>
                                <td class="px-3 py-2 align-top">
                                    <input type="text" :name="`items[${index}][hint]`" x-model="row.hint"
                                           placeholder="Cek kelonggaran / bunyi"
                                           class="w-full px-2 py-1.5 text-sm border border-gray-300 rounded-md">
                                </td>
                                <td class="px-3 py-2 align-top text-center">
                                    <input type="checkbox" value="1" :name="`items[${index}][is_active]`" x-model="row.is_active"
                                           class="rounded border-gray-300 text-sp-primary">
                                </td>
                                <td class="px-3 py-2 align-top text-right">
                                    <button type="button" @click="removeRow(index)"
                                            class="inline-flex items-center justify-center w-7 h-7 rounded-md text-red-600 border border-red-200 hover:bg-red-50"
                                            title="Hapus butir">
                                        <i class="bi bi-trash text-xs"></i>
                                    </button>
                                </td>
                            </tr>
                        </template>

                        <tr x-show="rows.length === 0">
                            <td colspan="5" class="px-3 py-8 text-center text-gray-500">
                                Belum ada butir. Klik “Tambah Butir”.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <datalist id="inspection-groups">
                @foreach($groups as $group)
                    <option value="{{ $group }}"></option>
                @endforeach
            </datalist>

            <x-slot name="footer">
                <div class="flex items-center justify-end gap-2">
                    <a href="{{ route('inspection-templates.index') }}"
                       class="inline-flex items-center px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                        Batal
                    </a>
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                        <i class="bi bi-floppy"></i> {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Template' }}
                    </button>
                </div>
            </x-slot>
        </x-card>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('inspectionForm', (initialRows = []) => ({
        seq: 0,
        rows: [],

        init() {
            this.rows = (initialRows || []).map((row) => ({
                key: ++this.seq,
                id: row.id ?? null,
                group_label: row.group_label ?? '',
                name: row.name ?? '',
                hint: row.hint ?? '',
                is_active: !! row.is_active,
            }));
        },

        addRow() {
            this.rows.push({
                key: ++this.seq,
                id: null,
                group_label: '',
                name: '',
                hint: '',
                is_active: true,
            });
        },

        removeRow(index) {
            this.rows.splice(index, 1);
        },
    }));
});
</script>
@endpush
