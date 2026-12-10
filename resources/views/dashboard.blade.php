@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-5">
    {{-- Sambutan + aksi cepat sesuai fitur inti --}}
    <x-card>
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Selamat Datang, {{ $user->name }}!</h2>
                <p class="text-gray-500">Kelola aset, serah terima, dan tanda tangan PIC dalam satu tempat.</p>
            </div>
            @if($user->hasPermission('manage_handovers'))
                <a href="{{ route('asset-handovers.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-plus-lg"></i> Buat Serah Terima
                </a>
            @endif
        </div>

        <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-3">
            @if($user->hasPermission('view_assets'))
            <a href="{{ route('assets.index') }}" class="flex items-center p-3 bg-sp-primary/5 hover:bg-sp-primary/10 rounded-lg transition-colors">
                <div class="w-9 h-9 bg-sp-primary rounded-lg flex items-center justify-center mr-3 text-white flex-shrink-0 shadow-sm"><i class="bi bi-pc-display"></i></div>
                <div class="min-w-0">
                    <div class="font-semibold text-sp-navy">Data Aset</div>
                    <div class="text-xs text-sp-primary">Cari aset &amp; lihat PIC saat ini</div>
                </div>
            </a>
            @endif

            @if($user->hasPermission('manage_handovers'))
            <a href="{{ route('asset-handovers.index') }}" class="flex items-center p-3 bg-blue-500/5 hover:bg-blue-500/10 rounded-lg transition-colors">
                <div class="w-9 h-9 bg-blue-500 rounded-lg flex items-center justify-center mr-3 text-white flex-shrink-0 shadow-sm"><i class="bi bi-arrow-left-right"></i></div>
                <div class="min-w-0">
                    <div class="font-semibold text-sp-navy">Serah Terima</div>
                    <div class="text-xs text-blue-500">Riwayat dokumen &amp; tanda tangan</div>
                </div>
            </a>
            @endif

            @if($user->hasPermission('view_directory'))
            <a href="{{ route('directory-users.index') }}" class="flex items-center p-3 bg-emerald-500/5 hover:bg-emerald-500/10 rounded-lg transition-colors">
                <div class="w-9 h-9 bg-emerald-500 rounded-lg flex items-center justify-center mr-3 text-white flex-shrink-0 shadow-sm"><i class="bi bi-people-fill"></i></div>
                <div class="min-w-0">
                    <div class="font-semibold text-sp-navy">Pengguna &amp; Unit</div>
                    <div class="text-xs text-emerald-600">Direktori PIC dari db_user</div>
                </div>
            </a>
            @endif
        </div>
    </x-card>

    {{-- Statistik fitur inti --}}
    {{-- <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach($stats as $stat)
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-4 flex items-center gap-3">
                <div class="w-11 h-11 rounded-lg {{ $stat['color'] }} text-white flex items-center justify-center flex-shrink-0 shadow-sm">
                    <i class="bi {{ $stat['icon'] }} text-xl"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-semibold text-gray-500 uppercase tracking-wide truncate">{{ $stat['label'] }}</div>
                    <div class="text-2xl font-extrabold text-sp-navy leading-tight truncate">{{ number_format($stat['value'], 0, ',', '.') }}</div>
                    @if(!empty($stat['hint']))
                        <div class="text-[11px] text-gray-400 truncate">{{ $stat['hint'] }}</div>
                    @endif
                </div>
            </div>
        @endforeach
    </div> --}}

    @if($assetError || $handoverError || $directoryError)
    <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800 space-y-1">
        @if($assetError)
            <div><i class="bi bi-exclamation-triangle"></i> Data aset tidak dapat dimuat penuh: {{ $assetError }}</div>
        @endif
        @if($handoverError)
            <div><i class="bi bi-exclamation-triangle"></i> Data serah terima dari assets_rs tidak dapat dimuat: {{ $handoverError }}</div>
        @endif
        @if($directoryError)
            <div><i class="bi bi-exclamation-triangle"></i> Data pengguna/unit dari db_user tidak dapat dibaca: {{ $directoryError }}</div>
        @endif
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {{-- Chart TTD per bulan --}}
        <x-card class="lg:col-span-2" title="Tanda Tangan per Bulan" subtitle="TTD tersimpan di aplikasi ini, dipisah PIC lama dan PIC baru (6 bulan terakhir)">
            <x-chart
                type="bar"
                :labels="$chartLabels"
                :datasets="[
                    [
                        'label' => 'PIC Lama',
                        'data' => $chartLama,
                        'backgroundColor' => '#007774',
                        'borderRadius' => 4,
                    ],
                    [
                        'label' => 'PIC Baru',
                        'data' => $chartBaru,
                        'backgroundColor' => '#3b82f6',
                        'borderRadius' => 4,
                    ],
                ]"
                :height="260"
            />
        </x-card>

        {{-- Ringkasan sekunder --}}
        <x-card title="Ringkasan" subtitle="Data master &amp; kelengkapan tanda tangan">
            <ul class="divide-y divide-gray-100">
                @foreach($secondary as $item)
                    <li class="flex items-center justify-between gap-3 py-2.5">
                        <span class="flex items-center gap-2 text-sm text-gray-600">
                            <i class="bi {{ $item['icon'] }} text-sp-primary"></i> {{ $item['label'] }}
                        </span>
                        <span class="text-sm font-bold text-sp-navy">{{ number_format($item['value'], 0, ',', '.') }}</span>
                    </li>
                @endforeach
            </ul>
        </x-card>
    </div>

    {{-- Daftar serah terima terbaru --}}
    <x-card padding="false">
        <x-slot name="title">Serah Terima Terbaru</x-slot>
        <x-slot name="subtitle">Sumber: API assets_rs</x-slot>
        <x-slot name="actions">
            @if($user->hasPermission('manage_handovers'))
                <a href="{{ route('asset-handovers.index') }}" class="text-xs font-semibold text-sp-primary hover:underline">Lihat semua</a>
            @endif
        </x-slot>

        <x-table
            :columns="['No. Dokumen', 'Tanggal', 'Aset', 'PIC Lama', 'PIC Baru', 'Status', 'Aksi']"
            empty="Belum ada dokumen serah terima."
        >
            @foreach($recentHandovers as $row)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5 font-mono text-xs whitespace-nowrap">{{ $row['document_number'] }}</td>
                    <td class="px-4 py-2.5 text-xs whitespace-nowrap">
                        {{ !empty($row['handover_date']) ? \Carbon\Carbon::parse($row['handover_date'])->format('d/m/Y') : '—' }}
                    </td>
                    <td class="px-4 py-2.5">
                        <div class="font-semibold text-gray-800">{{ $row['asset_name'] }}</div>
                        @if($row['asset_code'])
                            <div class="text-[11px] text-gray-400">{{ $row['asset_code'] }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $row['from_name'] }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $row['to_name'] }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $row['status'] }}</td>
                    <td class="px-4 py-2.5 text-right whitespace-nowrap">
                        @if(!empty($row['id']))
                            <a href="{{ route('asset-handovers.show', $row['id']) }}" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-sp-primary border border-sp-primary/30 rounded hover:bg-sp-primary/5">Detail</a>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</div>
@endsection
