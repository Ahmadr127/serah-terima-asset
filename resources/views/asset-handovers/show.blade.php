@extends('layouts.app')

@section('title', 'Detail Serah Terima Aset')

@section('content')
@php
    $h = is_array($handover) ? $handover : (array) $handover;
    $asset = $h['asset'] ?? [];
    $from = $h['from'] ?? [];
    $to = $h['to'] ?? [];
    $officer = $officer ?? null;
    $docNo = $h['document_number'] ?? ('#'.($h['id'] ?? ''));
@endphp
<div class="w-full space-y-3 text-sm">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <a href="{{ route('asset-handovers.index') }}" class="inline-flex items-center gap-1 text-gray-500 hover:text-gray-700">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            <h1 class="font-bold text-gray-800 mt-1">Detail Serah Terima</h1>
            <p class="text-gray-500">Dokumen <span class="font-mono">{{ $docNo }}</span></p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if(!empty($h['has_attachment']) && !empty($h['id']))
                <a href="{{ route('asset-handovers.attachment', $h['id']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 font-semibold text-gray-700 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                    <i class="bi bi-paperclip"></i> Lampiran
                </a>
            @endif
            @if(!empty($h['id']))
                <a href="{{ route('asset-handovers.edit', $h['id']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 font-semibold text-gray-700 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                    <i class="bi bi-pencil"></i> Edit
                </a>
                <a href="{{ route('asset-handovers.pdf', $h['id']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 font-semibold text-white rounded-md bg-red-600 hover:bg-red-700">
                    <i class="bi bi-file-earmark-pdf"></i> Export PDF
                </a>
                <a href="{{ route('asset-handovers.pdf', ['handover' => $h['id'], 'mode' => 'inline']) }}"
                   target="_blank" rel="noopener"
                   title="Buka PDF resmi di tab baru, lalu tekan tombol cetak pada viewer PDF"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-printer"></i> Cetak
                </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-emerald-800">
            <i class="bi bi-check-circle"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('warning'))
        <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-amber-800">
            <i class="bi bi-exclamation-triangle"></i> {{ session('warning') }}
        </div>
    @endif

    {{-- Informasi Dokumen & Aset --}}
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-3">
            <div class="grid grid-cols-1 md:grid-cols-2 md:divide-x md:divide-gray-200 md:[&>div:nth-child(odd)]:pr-6 md:[&>div:nth-child(even)]:pl-6">
                <div>
                    <div class="py-1.5 border-b border-gray-200 font-bold text-gray-900">Informasi Dokumen</div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">No. Dokumen</label>
                        <div class="flex-1 font-semibold font-mono">{{ $docNo }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Tanggal</label>
                        <div class="flex-1 font-semibold">{{ !empty($h['handover_date']) ? \Carbon\Carbon::parse($h['handover_date'])->translatedFormat('d F Y') : '-' }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Status</label>
                        <div class="flex-1">{{ $h['status'] ?? '-' }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Petugas</label>
                        <div class="flex-1">
                            <div class="font-semibold">{{ $officer?->name ?? '-' }}</div>
                            @if($officer && ($officer->nip || $officer->unit))
                                <div class="text-gray-500">{{ $officer->nip ?: '' }}@if($officer->nip && $officer->unit) - @endif{{ $officer->unit ?: '' }}</div>
                            @endif
                        </div>
                    </div>
                </div>

                <div>
                    <div class="py-1.5 border-b border-gray-200 font-bold text-gray-900">Aset</div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Kode Aset</label>
                        <div class="flex-1 font-semibold font-mono">{{ $asset['kode'] ?? '-' }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Nama Aset</label>
                        <div class="flex-1 font-semibold">{{ $asset['nama_asset'] ?? '-' }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Tipe / Lokasi</label>
                        <div class="flex-1">{{ $asset['tipe'] ?? '-' }} @if(!empty($asset['lokasi']))<span class="text-gray-400">- {{ $asset['lokasi'] }}</span>@endif</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">PIC Saat Ini</label>
                        <div class="flex-1">
                            {{ data_get($asset, 'pic.nama', '-') }}
                            @if(data_get($asset, 'pic.unit')) <span class="text-gray-400">- {{ data_get($asset, 'pic.unit') }}</span>@endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Pihak Terlibat --}}
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-3">
            <div class="grid grid-cols-1 md:grid-cols-2 md:divide-x md:divide-gray-200 md:[&>div:nth-child(odd)]:pr-6 md:[&>div:nth-child(even)]:pl-6">
                <div>
                    <div class="py-1.5 border-b border-gray-200 font-bold text-gray-900">Pihak Menyerahkan (PIC Lama)</div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Nama</label>
                        <div class="flex-1 font-semibold">{{ $from['nama'] ?? '-' }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">NIP / Username</label>
                        <div class="flex-1">{{ $from['nip'] ?? '-' }} @if(!empty($from['username']))<span class="text-gray-400">({{ $from['username'] }})</span>@endif</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Unit</label>
                        <div class="flex-1">{{ $from['unit'] ?? '-' }}</div>
                    </div>
                </div>

                <div>
                    <div class="py-1.5 border-b border-gray-200 font-bold text-gray-900">Pihak Menerima (PIC Baru)</div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Nama</label>
                        <div class="flex-1 font-semibold">{{ $to['nama'] ?? '-' }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">NIP / Username</label>
                        <div class="flex-1">{{ $to['nip'] ?? '-' }} @if(!empty($to['username']))<span class="text-gray-400">({{ $to['username'] }})</span>@endif</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Unit</label>
                        <div class="flex-1">{{ $to['unit'] ?? '-' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Detail Perpindahan --}}
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-3">
            <div class="grid grid-cols-1 md:grid-cols-2 md:divide-x md:divide-gray-200 md:[&>div:nth-child(odd)]:pr-6 md:[&>div:nth-child(even)]:pl-6">
                <div>
                    <div class="py-1.5 border-b border-gray-200 font-bold text-gray-900">Detail Perpindahan</div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Kondisi</label>
                        <div class="flex-1">{{ $h['condition'] ?? '-' }}</div>
                    </div>
                    <div class="flex items-start py-1.5 border-b border-gray-100">
                        <label class="font-semibold text-gray-500 uppercase w-28 sm:w-40 flex-shrink-0 pr-3">Status Aset</label>
                        <div class="flex-1">{{ $h['asset_status'] ?? '-' }}</div>
                    </div>
                </div>
                <div>
                    <div class="py-1.5 border-b border-gray-200 font-bold text-gray-900">Catatan</div>
                    <div class="py-1.5 text-gray-900 whitespace-pre-line min-h-[2.5rem]">{{ $h['notes'] ?? '-' }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tanda Tangan --}}
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-3">
            @php
                $signatureCards = [
                    \App\Models\HandoverSignature::ROLE_GIVER => [
                        'signature' => $signatures[\App\Models\HandoverSignature::ROLE_GIVER] ?? null,
                        'party' => $from,
                        'label' => 'Pemberi (PIC Lama)',
                    ],
                    \App\Models\HandoverSignature::ROLE_RECEIVER => [
                        'signature' => $signatures[\App\Models\HandoverSignature::ROLE_RECEIVER] ?? null,
                        'party' => $to,
                        'label' => 'Penerima (PIC Baru)',
                    ],
                    \App\Models\HandoverSignature::ROLE_OFFICER => [
                        'signature' => $signatures[\App\Models\HandoverSignature::ROLE_OFFICER] ?? null,
                        'party' => [
                            'nama' => $officer?->name ?? null,
                            'nip' => $officer?->nip ?? null,
                            'unit' => $officer?->unit ?? null,
                        ],
                        'label' => 'Petugas',
                    ],
                ];
            @endphp
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                @foreach($signatureCards as $role => $card)
                    <div class="border border-gray-200 rounded-md overflow-hidden">
                        <div class="px-3 py-1.5 border-b border-gray-200 bg-gray-50 font-bold text-gray-900 flex items-center justify-between gap-2">
                            <span>{{ $card['label'] }}</span>
                            @if($card['signature'])
                                <span class="text-emerald-700 font-semibold">Sudah TTD</span>
                            @else
                                <span class="text-gray-500 font-semibold">Belum TTD</span>
                            @endif
                        </div>
                        <div class="p-3 space-y-1.5">
                            <div class="flex items-start">
                                <label class="font-semibold text-gray-500 uppercase w-16 flex-shrink-0 pr-2">Nama</label>
                                <div class="flex-1 font-semibold">{{ $card['signature']->signer_name ?? ($card['party']['nama'] ?? '-') }}</div>
                            </div>
                            <div class="flex items-start">
                                <label class="font-semibold text-gray-500 uppercase w-16 flex-shrink-0 pr-2">NIP</label>
                                <div class="flex-1">{{ ($card['signature']->signer_nip ?? $card['party']['nip'] ?? '') ?: '-' }}</div>
                            </div>
                            <div class="flex items-start">
                                <label class="font-semibold text-gray-500 uppercase w-16 flex-shrink-0 pr-2">Unit</label>
                                <div class="flex-1">{{ ($card['signature']->signer_unit ?? $card['party']['unit'] ?? '') ?: '-' }}</div>
                            </div>

                            @if($card['signature'])
                                <div class="pt-1">
                                    @if($card['signature']->fileExists())
                                        <div class="rounded border border-gray-200 bg-white p-2">
                                            <img src="{{ route('asset-handovers.signature', [$h['id'], $role]) }}"
                                                 alt="Tanda tangan {{ $card['label'] }}"
                                                 class="w-full h-auto max-h-28 object-contain">
                                        </div>
                                    @else
                                        <div class="text-amber-700">Berkas tanda tangan tidak ditemukan.</div>
                                    @endif
                                    <div class="text-gray-500 mt-1">{{ $card['signature']->signedAtLabel() }}</div>
                                </div>
                            @else
                                <div class="text-gray-500 pt-1">Belum ada tanda tangan.</div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
