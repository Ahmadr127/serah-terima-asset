<?php

namespace App\Services;

use App\Models\HandoverSignature;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan tanda tangan pemberi pada dokumen serah terima.
 *
 * Input dari tablet berupa data URL PNG (`data:image/png;base64,...`) hasil
 * <canvas>. Service ini memvalidasi isinya, menulis berkas PNG ke disk privat,
 * lalu menyimpan metadata di `handover_signatures`.
 *
 * Dokumen serah terima tetap milik assets_rs; tabel ini hanya pelengkap lokal
 * yang ditautkan lewat `handover_external_id`.
 */
class HandoverSignatureService
{
    /** Batas ukuran PNG setelah di-decode (± 1 MB cukup untuk TTD tablet). */
    private const MAX_BYTES = 1024 * 1024;

    /** Folder penyimpanan di disk `local` (storage/app/private). */
    private const FOLDER = 'signatures/serah-terima';

    /**
     * Apakah isian TTD berisi goresan (bukan kanvas kosong).
     *
     * Dipakai untuk membedakan "tidak menandatangani" dari "menandatangani".
     */
    public function isFilled(?string $dataUrl): bool
    {
        return is_string($dataUrl) && trim($dataUrl) !== '';
    }

    /**
     * Simpan tanda tangan untuk satu dokumen serah terima.
     *
     * @param  array{asset_external_id?: int|string|null, signer_user_id?: int|string|null, signer_name?: string|null, signer_nip?: string|null, signer_unit?: string|null}  $signer
     *
     * @throws ValidationException bila data gambar tidak valid
     */
    public function save(int $handoverExternalId, ?string $dataUrl, array $signer = [], ?int $createdBy = null): HandoverSignature
    {
        $binary = $this->decode($dataUrl);

        $path = self::FOLDER.'/'.$handoverExternalId.'-'.Str::random(16).'.png';
        Storage::disk(HandoverSignature::DISK)->put($path, $binary);

        $existing = HandoverSignature::query()
            ->where('handover_external_id', $handoverExternalId)
            ->first();

        $oldPath = $existing?->file_path;

        try {
            $record = DB::transaction(function () use ($existing, $handoverExternalId, $signer, $createdBy, $path, $binary) {
                $record = $existing ?? new HandoverSignature(['handover_external_id' => $handoverExternalId]);

                $record->fill([
                    'asset_external_id' => $signer['asset_external_id'] ?? null,
                    'signer_role' => HandoverSignature::ROLE_GIVER,
                    'signer_user_id' => $signer['signer_user_id'] ?? null,
                    'signer_name' => (string) ($signer['signer_name'] ?? ''),
                    'signer_nip' => $signer['signer_nip'] ?? null,
                    'signer_unit' => $signer['signer_unit'] ?? null,
                    'file_path' => $path,
                    'mime_type' => 'image/png',
                    'file_size' => strlen($binary),
                    'signed_at' => now(),
                    'created_by' => $createdBy,
                ])->save();

                return $record;
            });
        } catch (\Throwable $e) {
            // Jangan tinggalkan berkas yatim bila penyimpanan baris gagal.
            Storage::disk(HandoverSignature::DISK)->delete($path);

            throw $e;
        }

        // Berkas lama (bila ada) dihapus setelah baris baru tersimpan.
        if ($oldPath && $oldPath !== $path) {
            Storage::disk(HandoverSignature::DISK)->delete($oldPath);
        }

        return $record;
    }

    /** Hapus tanda tangan beserta berkasnya (dipakai saat penandatanganan ulang). */
    public function forget(HandoverSignature $signature): void
    {
        if ($signature->file_path !== '') {
            Storage::disk(HandoverSignature::DISK)->delete($signature->file_path);
        }

        $signature->delete();
    }

    public function findByHandover(int $handoverExternalId): ?HandoverSignature
    {
        return HandoverSignature::query()
            ->where('handover_external_id', $handoverExternalId)
            ->first();
    }

    /**
     * Decode data URL PNG dari canvas menjadi biner PNG yang valid.
     *
     * @throws ValidationException
     */
    private function decode(?string $dataUrl): string
    {
        if (! $this->isFilled($dataUrl)) {
            throw ValidationException::withMessages([
                'signature_data' => 'Tanda tangan pemberi belum diisi.',
            ]);
        }

        $dataUrl = trim((string) $dataUrl);

        if (! preg_match('#^data:image/png;base64,#i', $dataUrl)) {
            throw ValidationException::withMessages([
                'signature_data' => 'Format tanda tangan tidak dikenali (harus PNG).',
            ]);
        }

        $encoded = substr($dataUrl, (int) strpos($dataUrl, ',') + 1);
        $binary = base64_decode(preg_replace('/\s+/', '', $encoded) ?? '', true);

        if ($binary === false || $binary === '') {
            throw ValidationException::withMessages([
                'signature_data' => 'Data tanda tangan tidak dapat dibaca.',
            ]);
        }

        if (strlen($binary) > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                'signature_data' => 'Ukuran tanda tangan terlalu besar (maks 1 MB).',
            ]);
        }

        // Pastikan benar-benar PNG, bukan berkas lain yang disamarkan.
        if (substr($binary, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            throw ValidationException::withMessages([
                'signature_data' => 'Data tanda tangan bukan berkas PNG yang sah.',
            ]);
        }

        return $binary;
    }
}
