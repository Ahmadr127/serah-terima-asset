<?php

namespace App\Services\Inspection;

use App\Models\InspectionItemType;
use App\Models\InspectionTemplate;

/**
 * Menentukan JENIS BARANG + template pemeriksaan dari data aset assets_rs.
 *
 * assets_rs hanya menyediakan 7 tipe besar (mis. "F/A PERALATAN KOMPUTER"),
 * sehingga pencocokan dilakukan berlapis:
 *   1. kata kunci pada `nama_asset`  (paling menentukan)
 *   2. kata kunci pada `tipe` aset
 *   3. kata kunci pada `brand`
 *
 * Di dalam satu lapisan, kandidat yang kata kuncinya muncul PALING AWAL menang
 * (nama aset biasanya diawali jenis barangnya), lalu kata kunci terpanjang.
 * Contoh: "PC (Monitor dan CPU) untuk pelayanan vaksin" -> Desktop PC, bukan
 * Monitor, karena "pc" muncul di posisi 0.
 *
 * Bila tidak ada yang cocok, hasilnya null dan petugas dapat memilih jenis
 * barang secara manual di form serah terima.
 */
class InspectionTemplateResolver
{
    /**
     * @param  array{name?:?string,type?:?string,brand?:?string}  $asset
     * @return array{item_type: ?InspectionItemType, template: ?InspectionTemplate, matched_keyword: ?string, score: int}
     */
    public function resolve(array $asset): array
    {
        $fields = [
            'name' => $this->normalize($asset['name'] ?? ''),
            'type' => $this->normalize($asset['type'] ?? ''),
            'brand' => $this->normalize($asset['brand'] ?? ''),
        ];

        $weights = ['name' => 3, 'type' => 2, 'brand' => 1];

        $best = null;

        foreach ($this->candidateTypes() as $itemType) {
            foreach ($itemType->normalizedKeywords() as $keyword) {
                foreach ($fields as $field => $haystack) {
                    if ($haystack === '') {
                        continue;
                    }

                    $position = $this->matchPosition($haystack, $keyword);

                    if ($position === null) {
                        continue;
                    }

                    // Skor: lapisan field dulu, lalu posisi kemunculan (makin awal
                    // makin baik), lalu panjang kata kunci (makin spesifik).
                    $score = ($weights[$field] * 10000)
                        - ($position * 10)
                        + min(mb_strlen($keyword), 50) / 100;

                    if ($best === null || $score > $best['score']) {
                        $best = [
                            'item_type' => $itemType,
                            'matched_keyword' => $keyword,
                            'score' => $score,
                            'field' => $field,
                        ];
                    }
                }
            }
        }

        if ($best === null) {
            return ['item_type' => null, 'template' => null, 'matched_keyword' => null, 'score' => 0];
        }

        return [
            'item_type' => $best['item_type'],
            'template' => $best['item_type']->activeTemplate(),
            'matched_keyword' => $best['matched_keyword'],
            'score' => (int) round($best['score']),
        ];
    }

    /**
     * Resolusi langsung dari model aset lokal (snapshot) atau payload API.
     *
     * @param  array<string, mixed>|\App\Models\Asset|null  $asset
     */
    public function resolveForAsset(mixed $asset): array
    {
        if ($asset === null) {
            return ['item_type' => null, 'template' => null, 'matched_keyword' => null, 'score' => 0];
        }

        $payload = is_array($asset) ? $asset : (array) ($asset->api_payload ?? []);

        $name = $payload['nama_asset'] ?? (is_object($asset) ? ($asset->asset_name ?? null) : null);
        $type = $payload['tipe'] ?? (is_object($asset) ? ($asset->asset_type ?? null) : null);
        $brand = $payload['brand'] ?? (is_object($asset) ? ($asset->brand ?? null) : null);

        return $this->resolve([
            'name' => $name,
            'type' => $type,
            'brand' => $brand,
        ]);
    }

    /**
     * Template untuk jenis barang tertentu (dipakai saat petugas memilih manual).
     */
    public function templateFor(?int $itemTypeId): ?InspectionTemplate
    {
        if (! $itemTypeId) {
            return null;
        }

        return InspectionItemType::query()
            ->with(['templates' => fn ($q) => $q->where('is_active', true)])
            ->find($itemTypeId)
            ?->activeTemplate();
    }

    /**
     * @return \Illuminate\Support\Collection<int, InspectionItemType>
     */
    private function candidateTypes()
    {
        return InspectionItemType::query()
            ->where('is_active', true)
            ->with(['templates' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();
    }

    private function normalize(mixed $value): string
    {
        return mb_strtolower(trim((string) $value));
    }

    /**
     * Posisi kemunculan kata kunci, atau null bila tidak cocok.
     *
     * Kata kunci pendek (<= 4 huruf seperti "ac", "pc", "ups") wajib cocok
     * sebagai KATA UTUH supaya "Vacuum Cleaner" tidak dianggap AC dan
     * "packing" tidak dianggap PC. Kata kunci panjang boleh cocok sebagian
     * ("print" pada "printer epson").
     */
    private function matchPosition(string $haystack, string $keyword): ?int
    {
        if ($keyword === '') {
            return null;
        }

        if (mb_strlen($keyword) <= 4) {
            $pattern = '/(?<![\p{L}\p{N}])'.preg_quote($keyword, '/').'(?![\p{L}\p{N}])/u';

            return preg_match($pattern, $haystack, $m, PREG_OFFSET_CAPTURE) === 1
                ? mb_strlen(substr($haystack, 0, $m[0][1]))
                : null;
        }

        $position = mb_strpos($haystack, $keyword);

        return $position === false ? null : $position;
    }
}
