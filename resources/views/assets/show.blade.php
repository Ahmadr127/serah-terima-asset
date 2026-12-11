@extends('layouts.app')

@section('title', 'Detail Aset')

@section('content')
@php
    $p = is_array($payload) ? $payload : [];
    $pic = $p['pic_user'] ?? [];
@endphp
<div class="w-full space-y-3 text-sm">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <a href="{{ route('assets.index') }}" class="inline-flex items-center gap-1 text-gray-500 hover:text-gray-700">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            <h1 class="font-bold text-gray-800 mt-1">Detail Aset</h1>
            <p class="text-gray-500">{{ $asset->asset_code }} - {{ $asset->asset_name }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('asset-handovers.create', ['external_id' => $asset->external_id]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                <i class="bi bi-arrow-left-right"></i> Serah Terima
            </a>
        </div>
    </div>

    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-3 space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-2 md:divide-x md:divide-gray-200 md:[&>div:nth-child(odd)]:pr-6 md:[&>div:nth-child(even)]:pl-6">
                <div>
                    <div class="py-1.5 border-b border-gray-200 font-semibold text-gray-900">Informasi Aset</div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Kode Aset</label>
                        <div class="flex-1 font-semibold font-mono">{{ $asset->asset_code ?: '-' }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">No. Inventaris</label>
                        <div class="flex-1">{{ $asset->asset_number ?: '-' }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Nama Aset</label>
                        <div class="flex-1 font-semibold">{{ $asset->asset_name ?: '-' }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Tipe</label>
                        <div class="flex-1">{{ $asset->asset_type ?: '-' }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Kategori</label>
                        <div class="flex-1">{{ $p['kategori'] ?? '-' }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Merk</label>
                        <div class="flex-1">{{ $asset->brand ?: ($p['brand'] ?? '-') }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Model</label>
                        <div class="flex-1">{{ $p['model'] ?? $asset->model ?? '-' }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Serial Number</label>
                        <div class="flex-1">{{ $asset->serial_number ?: '-' }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Tahun Pembelian</label>
                        <div class="flex-1">{{ $p['tahun_pembelian'] ?? '-' }}</div>
                    </div>
                </div>

                <div>
                    <div class="py-1.5 border-b border-gray-200 font-semibold text-gray-900">Status & Lokasi</div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Status</label>
                        <div class="flex-1 font-semibold">{{ $asset->asset_status ?: '-' }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Kondisi</label>
                        <div class="flex-1">{{ $asset->condition_label ?: '-' }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Lokasi</label>
                        <div class="flex-1">{{ $asset->location_label ?: '-' }}</div>
                    </div>

                    <div class="py-1.5 border-b border-gray-200 font-semibold text-gray-900 mt-2">PIC Saat Ini (assets_rs)</div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Nama</label>
                        <div class="flex-1 font-semibold">{{ $asset->pic_name ?: ($pic['nama_lengkap'] ?? '-') }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">NIP / Username</label>
                        <div class="flex-1">{{ $asset->pic_nip ?: ($pic['nip'] ?? '-') }} @if(!empty($pic['username']))<span class="text-gray-400">({{ $pic['username'] }})</span>@endif</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Unit</label>
                        <div class="flex-1">{{ $asset->unit_name ?: ($pic['unit'] ?? '-') }}</div>
                    </div>

                    <div class="py-1.5 border-b border-gray-200 font-semibold text-gray-900 mt-2">Metadata Sinkronisasi</div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">External ID</label>
                        <div class="flex-1 font-mono">{{ $asset->external_id }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Sumber Update API</label>
                        <div class="flex-1">{{ $asset->source_updated_at ? $asset->source_updated_at->format('d/m/Y H:i') : '-' }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Snapshot Lokal</label>
                        <div class="flex-1">{{ $asset->updated_at?->format('d/m/Y H:i') ?? '-' }}</div>
                    </div>
                </div>
            </div>

            <!-- Riwayat Serah Terima -->
            <div>
                <div class="py-1.5 border-b border-gray-200 font-bold text-gray-900">Riwayat Serah Terima</div>
                @if($handoversError)
                    <div class="py-2 text-amber-700">Riwayat serah terima tidak dapat dimuat: {{ $handoversError }}</div>
                @elseif(empty($handovers) || count($handovers) === 0)
                    <div class="py-2 text-gray-500">Belum ada riwayat serah terima.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-gray-100">
                                    <th class="py-1.5 pr-3 text-left font-semibold text-gray-500 uppercase">No. Dokumen</th>
                                    <th class="py-1.5 pr-3 text-left font-semibold text-gray-500 uppercase">Tanggal</th>
                                    <th class="py-1.5 pr-3 text-left font-semibold text-gray-500 uppercase">Dari (PIC Lama)</th>
                                    <th class="py-1.5 pr-3 text-left font-semibold text-gray-500 uppercase">Kepada (PIC Baru)</th>
                                    <th class="py-1.5 text-left font-semibold text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($handovers as $row)
                                    @php $row = is_array($row) ? $row : (array) $row; @endphp
                                    <tr class="border-b border-gray-100">
                                        <td class="py-1.5 pr-3 font-mono whitespace-nowrap">{{ $row['document_number'] ?? '-' }}</td>
                                        <td class="py-1.5 pr-3 whitespace-nowrap">{{ !empty($row['handover_date']) ? \Carbon\Carbon::parse($row['handover_date'])->format('d/m/Y') : '-' }}</td>
                                        <td class="py-1.5 pr-3">
                                            <div>{{ data_get($row, 'from.nama', '-') }}</div>
                                            @if(data_get($row, 'from.unit'))<div class="text-gray-500">{{ data_get($row, 'from.unit') }}</div>@endif
                                        </td>
                                        <td class="py-1.5 pr-3">
                                            <div>{{ data_get($row, 'to.nama', '-') }}</div>
                                            @if(data_get($row, 'to.unit'))<div class="text-gray-500">{{ data_get($row, 'to.unit') }}</div>@endif
                                        </td>
                                        <td class="py-1.5 whitespace-nowrap">
                                            @if(!empty($row['id']))
                                                <a href="{{ route('asset-handovers.show', $row['id']) }}" class="inline-flex items-center gap-1 px-2 py-1 font-semibold text-sp-primary border border-sp-primary/30 rounded hover:bg-sp-primary/5">Detail</a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

