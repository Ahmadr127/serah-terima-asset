<?php

namespace App\Services;

use App\Models\HandoverOfficer;
use App\Models\HandoverSignature;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Menyiapkan data untuk export PDF Berita Acara Serah Terima Aset.
 *
 * Catatan penting:
 * - Dokumen serah terima berasal dari API assets_rs (bukan tabel lokal).
 * - Tanda tangan disimpan lokal pada disk privat. Untuk PDF, berkas PNG
 *   diubah menjadi data URI base64 agar Dompdf tidak perlu membaca disk.
 * - Bila TTD tidak ada, bagian tanda tangan untuk pihak tersebut TIDAK
 *   dirender sama sekali (tidak dibuatkan kolom kosong).
 */
class HandoverPdfService
{
    /**
     * Susun data view PDF dari respons API + TTD lokal.
     *
     * @param  array<string, mixed>  $handover  respons `data` dari assets_rs
     * @param  Collection<string, HandoverSignature>  $signatures  di-key per role
     * @return array<string, mixed>
     */
    public function build(array $handover, Collection $signatures, ?HandoverOfficer $officer = null): array
    {
        $from = (array) ($handover['from'] ?? []);
        $to = (array) ($handover['to'] ?? []);
        $asset = (array) ($handover['asset'] ?? []);

        $signatureLama = $signatures[HandoverSignature::ROLE_GIVER] ?? null;
        $signatureBaru = $signatures[HandoverSignature::ROLE_RECEIVER] ?? null;
        $signaturePetugas = $signatures[HandoverSignature::ROLE_OFFICER] ?? null;

        $signatureLama = $this->withDataUri($signatureLama);
        $signatureBaru = $this->withDataUri($signatureBaru);
        $signaturePetugas = $this->withDataUri($signaturePetugas);

        // Pihak yang menandatangani: utamakan data TTD (nama saat menandatangani),
        // lalu fallback ke data dokumen.
        $signers = [];

        if ($signatureLama) {
            $signers[] = [
                'role' => 'PIC Lama',
                'name' => $signatureLama->signer_name ?: ($from['nama'] ?? '—'),
                'nip' => $signatureLama->signer_nip ?? ($from['nip'] ?? null),
                'unit' => $signatureLama->signer_unit ?? ($from['unit'] ?? null),
                'signed_at' => $signatureLama->signed_at,
                'image' => $signatureLama->data_uri,
            ];
        }

        if ($signatureBaru) {
            $signers[] = [
                'role' => 'PIC Baru',
                'name' => $signatureBaru->signer_name ?: ($to['nama'] ?? '—'),
                'nip' => $signatureBaru->signer_nip ?? ($to['nip'] ?? null),
                'unit' => $signatureBaru->signer_unit ?? ($to['unit'] ?? null),
                'signed_at' => $signatureBaru->signed_at,
                'image' => $signatureBaru->data_uri,
            ];
        }

        if ($signaturePetugas) {
            $signers[] = [
                'role' => 'Petugas',
                'name' => $signaturePetugas->signer_name ?: ($officer?->name ?? '—'),
                'nip' => $signaturePetugas->signer_nip ?? ($officer?->nip ?? null),
                'unit' => $signaturePetugas->signer_unit ?? ($officer?->unit ?? null),
                'signed_at' => $signaturePetugas->signed_at,
                'image' => $signaturePetugas->data_uri,
            ];
        }

        $handoverDate = ! empty($handover['handover_date'])
            ? Carbon::parse($handover['handover_date'])->locale('id')
            : null;

        return [
            'handover' => $handover,
            'asset' => $asset,
            'from' => $from,
            'to' => $to,
            'officer' => $officer,
            'documentNumber' => (string) ($handover['document_number'] ?? '—'),
            'handoverDate' => $handoverDate,
            'handoverDateLabel' => $handoverDate
                ? $handoverDate->translatedFormat('d F Y')
                : '—',
            'handoverDayLabel' => $handoverDate
                ? $handoverDate->translatedFormat('l')
                : '—',
            'signers' => $signers,
            'logoPath' => $this->logoPath(),
            'generatedAt' => now()->locale('id'),
        ];
    }

    /** Nama berkas PDF yang aman dipakai di header Content-Disposition. */
    public function filename(array $handover): string
    {
        $number = (string) ($handover['document_number'] ?? $handover['id'] ?? 'serah-terima');
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '-', $number) ?: 'serah-terima';

        return 'BAST-'.trim($safe, '-').'.pdf';
    }

    /**
     * Path absolut logo pada folder `public`.
     *
     * Dompdf butuh path filesystem (bukan URL) agar bisa disematkan.
     */
    private function logoPath(): ?string
    {
        $relative = (string) config('serah_terima.logo', 'images/logo.png');
        $absolute = public_path($relative);

        return is_file($absolute) ? $absolute : null;
    }

    /**
     * Tambahkan data URI PNG pada objek TTD agar bisa dirender Dompdf.
     */
    private function withDataUri(?HandoverSignature $signature): ?HandoverSignature
    {
        if (! $signature) {
            return null;
        }

        $signature->data_uri = null;

        if (! $signature->fileExists()) {
            return $signature;
        }

        try {
            $binary = Storage::disk(HandoverSignature::DISK)->get($signature->file_path);
        } catch (\Throwable) {
            return $signature;
        }

        if (! is_string($binary) || $binary === '') {
            return $signature;
        }

        $signature->data_uri = 'data:'.$signature->mime_type.';base64,'.base64_encode($binary);

        return $signature;
    }
}
