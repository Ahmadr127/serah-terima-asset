{{--
    Checklist pemeriksaan kondisi aset.

    Template dipilih OTOMATIS dari jenis barang aset (lihat
    InspectionTemplateResolver). Petugas tetap bisa mengganti jenis barang;
    karena form ini halaman biasa (tanpa AJAX), penggantian dilakukan lewat
    tautan GET yang memuat ulang halaman dengan `inspection_item_type_id`.

    Hasil disimpan lokal setelah handover berhasil dibuat di assets_rs.
--}}
@php
    $statuses = \App\Models\AssetInspection::STATUSES;
    $oldStatuses = old('inspection_statuses', []);
    $oldNotes = old('inspection_notes', []);
    $baseQuery = array_filter([
        'external_id' => $asset?->external_id,
        'q' => $assetSearch ?? null,
    ]);
@endphp

<div class="rounded-lg border border-gray-200 overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 bg-gray-50 border-b border-gray-200">
        <div class="min-w-0">
            <h6 class="font-bold text-sp-navy">
                <i class="bi bi-clipboard2-check"></i> Pemeriksaan Kondisi Aset
            </h6>
            <p class="text-xs text-gray-500 mt-0.5">
                Checklist dipilih otomatis berdasarkan jenis barang aset.
            </p>
        </div>

        @if($selectedItemType)
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold rounded-full bg-sp-primary/10 text-sp-primary">
                    <i class="bi bi-tag"></i>{{ $selectedItemType->name }}
                </span>
                @if(!empty($resolution['matched_keyword']))
                    <span class="text-[11px] text-gray-400">
                        cocok dari kata kunci “{{ $resolution['matched_keyword'] }}”
                    </span>
                @endif
            </div>
        @endif
    </div>

    <div class="px-4 py-3 border-b border-gray-100">
        <label class="block text-xs font-semibold text-gray-600 mb-1">
            Jenis Barang (bisa diganti bila tebakan otomatis tidak tepat)
        </label>
        <div class="flex flex-wrap gap-2">
            <select onchange="if (this.value) { window.location = this.value; }"
                    class="flex-1 min-w-[240px] px-3 py-2 text-sm border border-gray-300 rounded-md bg-white"
                    {{ !$asset ? 'disabled' : '' }}>
                <option value="">— Tanpa pemeriksaan —</option>
                @foreach($itemTypes as $type)
                    <option value="{{ route('asset-handovers.create', array_merge($baseQuery, ['inspection_item_type_id' => $type->id])) }}"
                            @selected($selectedItemType && $selectedItemType->id === $type->id)>
                        {{ $type->name }}
                    </option>
                @endforeach
            </select>

            @if($selectedItemType)
                <a href="{{ route('asset-handovers.create', $baseQuery) }}"
                   class="inline-flex items-center gap-1 px-3 py-2 text-xs font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                    <i class="bi bi-arrow-counterclockwise"></i> Kembali ke otomatis
                </a>
            @endif
        </div>

        @if($asset && ! $selectedItemType)
            <p class="mt-2 text-xs text-amber-700">
                <i class="bi bi-info-circle"></i>
                Jenis barang tidak terdeteksi otomatis. Pilih jenis barang di atas agar checklist pemeriksaan muncul.
            </p>
        @endif
    </div>

    @if($inspectionTemplate)
        <input type="hidden" name="inspection_template_id" value="{{ $inspectionTemplate->id }}">

        @php $grouped = $inspectionTemplate->groupedItems(); @endphp

        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-max">
                <thead>
                    <tr class="bg-gray-100">
                        <th class="px-3 py-2.5 text-left font-semibold text-gray-700">Butir Pemeriksaan</th>
                        <th class="px-3 py-2.5 text-center font-semibold text-gray-700 w-24">Baik</th>
                        <th class="px-3 py-2.5 text-center font-semibold text-gray-700 w-24">Rusak</th>
                        <th class="px-3 py-2.5 text-center font-semibold text-gray-700 w-28">Tidak Ada</th>
                        <th class="px-3 py-2.5 text-left font-semibold text-gray-700 w-64">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($grouped as $group)
                        <tr class="bg-gray-50">
                            <td colspan="5" class="px-3 py-1.5 text-xs font-bold uppercase tracking-wide text-gray-600">
                                {{ $group['label'] }}
                            </td>
                        </tr>

                        @foreach($group['items'] as $item)
                            @php
                                $current = $oldStatuses[$item->id] ?? \App\Models\AssetInspection::STATUS_OK;
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-3 py-2">
                                    <div class="font-medium text-gray-800">
                                        {{ $item->name }}
                                    </div>
                                    @if($item->hint)
                                        <div class="text-[11px] text-gray-500">{{ $item->hint }}</div>
                                    @endif
                                </td>

                                @foreach($statuses as $value => $label)
                                    <td class="px-3 py-2 text-center">
                                        <input type="radio"
                                               name="inspection_statuses[{{ $item->id }}]"
                                               value="{{ $value }}"
                                               @checked($current === $value)
                                               class="h-4 w-4 text-sp-primary border-gray-300 focus:ring-sp-primary/30"
                                               {{ !$asset ? 'disabled' : '' }}>
                                    </td>
                                @endforeach

                                <td class="px-3 py-2">
                                    <input type="text"
                                           name="inspection_notes[{{ $item->id }}]"
                                           value="{{ $oldNotes[$item->id] ?? '' }}"
                                           placeholder="Catatan (opsional)"
                                           class="w-full px-2 py-1 text-xs border border-gray-300 rounded-md"
                                           {{ !$asset ? 'disabled' : '' }}>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-gray-100">
            <label class="block text-sm font-semibold text-gray-700 mb-1">Catatan Pemeriksaan (keseluruhan)</label>
            <textarea name="inspection_notes_general" rows="2"
                      class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md"
                      placeholder="Mis. baterai sudah lemah, engsel kiri longgar"
                      {{ !$asset ? 'disabled' : '' }}>{{ old('inspection_notes_general') }}</textarea>
        </div>
    @elseif($asset)
        <div class="px-4 py-4 text-sm text-gray-500">
            Belum ada template pemeriksaan untuk jenis barang ini.
            @if(auth()->user()->hasPermission('manage_inspection_templates'))
                <a href="{{ route('inspection-templates.create') }}" class="text-sp-primary underline">Buat template</a>.
            @endif
        </div>
    @endif
</div>
