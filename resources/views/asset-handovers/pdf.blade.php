@php
    use Illuminate\Support\Carbon;

    $cfg = config('serah_terima');
    $asset = $asset ?? [];
    $from = $from ?? [];
    $to = $to ?? [];
    $officer = $officer ?? null;
    $signers = $signers ?? [];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $cfg['document_title'] }} {{ $documentNumber }}</title>
    <style>
        @page {
            margin: 22mm 18mm 18mm 18mm;
        }

        body {
            font-family: "DejaVu Serif", Georgia, serif;
            font-size: 11pt;
            color: #111;
            line-height: 1.5;
        }

        /* ---------- Logo (pojok kanan atas, tanpa kop surat) ---------- */
        .logo-wrap {
            text-align: right;
            margin: 0 0 10px;
        }

        .logo-wrap img {
            width: 62px;
        }

        /* ---------- Judul ---------- */
        .title-wrap {
            text-align: center;
            margin: 4px 0 4px;
        }

        .title {
            font-size: 13.5pt;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 0.6px;
            margin: 0;
        }

        .title-number {
            font-size: 10.5pt;
            margin: 3px 0 0;
        }

        .intro {
            margin: 16px 0 10px;
            text-align: justify;
        }

        /* ---------- Tabel data ---------- */
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 10px;
        }

        table.data td {
            padding: 2.5px 4px;
            vertical-align: top;
        }

        table.data td.label {
            width: 27%;
            font-weight: normal;
        }

        table.data td.sep {
            width: 2%;
        }

        table.data td.value {
            width: 71%;
            font-weight: bold;
        }

        .section-title {
            font-weight: bold;
            margin: 14px 0 4px;
        }

        /* ---------- Tanda tangan ---------- */
        .signature-area {
            width: 100%;
            margin-top: 26px;
            page-break-inside: avoid;
        }

        .signature-area table {
            width: 100%;
            border-collapse: collapse;
        }

        .signature-area td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 10px;
        }

        .signature-city {
            text-align: right;
            margin-bottom: 12px;
        }

        .signature-role {
            margin-bottom: 2px;
        }

        .signature-box {
            height: 78px;
            margin: 6px auto 4px;
        }

        .signature-box img {
            max-height: 74px;
            max-width: 190px;
        }

        .signature-name {
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
        }

        .signature-meta {
            font-size: 9pt;
            margin: 1px 0 0;
        }

        .footer-note {
            margin-top: 26px;
            font-size: 8pt;
            color: #555;
            border-top: 0.6pt solid #bbb;
            padding-top: 5px;
            text-align: center;
        }

        .notes-box {
            border: 0.8pt solid #999;
            padding: 7px 9px;
            min-height: 34px;
            text-align: justify;
        }
    </style>
</head>
<body>
    {{-- Logo saja di pojok kanan atas (tanpa kop surat) --}}
    @if($logoPath)
        <div class="logo-wrap">
            <img src="{{ $logoPath }}" alt="Logo">
        </div>
    @endif

    {{-- Judul dokumen --}}
    <div class="title-wrap">
        <p class="title">{{ $cfg['document_title'] }}</p>
        <p class="title-number">Nomor: {{ $documentNumber }}</p>
    </div>

    <p class="intro">
        Pada hari ini, {{ $handoverDayLabel }}
        tanggal {{ $handoverDateLabel }}, bertempat di {{ $cfg['hospital_name'] }},
        telah dilakukan serah terima aset sebagai berikut:
    </p>

    {{-- Data aset --}}
    <div class="section-title">A. Data Aset</div>
    <table class="data">
        <tr>
            <td class="label">Kode Aset</td>
            <td class="sep">:</td>
            <td class="value">{{ ($asset['kode'] ?? '') ?: '—' }}</td>
        </tr>
        <tr>
            <td class="label">Nama Aset</td>
            <td class="sep">:</td>
            <td class="value">{{ ($asset['nama_asset'] ?? '') ?: '—' }}</td>
        </tr>
        <tr>
            <td class="label">Tipe / Kategori</td>
            <td class="sep">:</td>
            <td class="value">{{ ($asset['tipe'] ?? '') ?: '—' }}</td>
        </tr>
        <tr>
            <td class="label">Lokasi</td>
            <td class="sep">:</td>
            <td class="value">{{ ($handover['location'] ?? $asset['lokasi'] ?? '') ?: '—' }}</td>
        </tr>
        <tr>
            <td class="label">Kondisi</td>
            <td class="sep">:</td>
            <td class="value">{{ ($handover['condition'] ?? '') ?: '—' }}</td>
        </tr>
        <tr>
            <td class="label">Status Aset</td>
            <td class="sep">:</td>
            <td class="value">{{ ($handover['asset_status'] ?? '') ?: '—' }}</td>
        </tr>
    </table>

    {{-- Pihak serah terima --}}
    <div class="section-title">B. Pihak Serah Terima</div>
    <table class="data">
        <tr>
            <td class="label">PIC Lama</td>
            <td class="sep">:</td>
            <td class="value">
                {{ ($from['nama'] ?? '') ?: '—' }}
                @if(!empty($from['unit']))
                    <span style="font-weight: normal;">— {{ $from['unit'] }}</span>
                @endif
            </td>
        </tr>
        <tr>
            <td class="label">PIC Baru </td>
            <td class="sep">:</td>
            <td class="value">
                {{ ($to['nama'] ?? '') ?: '—' }}
                @if(!empty($to['unit']))
                    <span style="font-weight: normal;">— {{ $to['unit'] }}</span>
                @endif
            </td>
        </tr>
        @if($officer)
            <tr>
                <td class="label">Petugas</td>
                <td class="sep">:</td>
                <td class="value">
                    {{ $officer->name ?: '—' }}
                    @if($officer->nip)
                        <span style="font-weight: normal;">(NIP. {{ $officer->nip }})</span>
                    @endif
                    @if($officer->unit)
                        <span style="font-weight: normal;">— {{ $officer->unit }}</span>
                    @endif
                </td>
            </tr>
        @endif
    </table>

    {{-- Catatan --}}
    @if(!empty($handover['notes']))
        <div class="section-title">C. Catatan</div>
        <div class="notes-box">{{ $handover['notes'] }}</div>
    @endif

    <p class="intro" style="margin-top: 14px;">
        Demikian berita acara serah terima ini dibuat dengan sebenarnya dan untuk
        dipergunakan sebagaimana mestinya.
    </p>

    {{-- Tanda tangan: hanya dirender bila datanya ada --}}
    @if(!empty($signers))
        <div class="signature-area">
            <div class="signature-city">
                {{ $cfg['city'] }}, {{ $handoverDateLabel }}
            </div>

            <table>
                <tr>
                    @foreach($signers as $signer)
                        <td>
                            <div class="signature-role">{{ $signer['role'] }}</div>
                            <div class="signature-box">
                                @if(!empty($signer['image']))
                                    <img src="{{ $signer['image'] }}" alt="Tanda tangan {{ $signer['role'] }}">
                                @endif
                            </div>
                            <p class="signature-name">{{ $signer['name'] ?: '—' }}</p>
                            @if(!empty($signer['nip']))
                                <p class="signature-meta">NIP. {{ $signer['nip'] }}</p>
                            @endif
                            @if(!empty($signer['unit']))
                                <p class="signature-meta">{{ $signer['unit'] }}</p>
                            @endif
                        </td>
                    @endforeach
                </tr>
            </table>
        </div>
    @endif

    <div class="footer-note">
        Dokumen ini dihasilkan otomatis oleh Sistem Serah Terima Aset {{ $cfg['hospital_name'] }}
        pada {{ $generatedAt->translatedFormat('d F Y H:i') }} WIB.
    </div>
</body>
</html>
