<?php

namespace App\Services\Inspection;

use App\Models\AssetInspection;
use App\Models\AssetInspectionItem;
use App\Models\InspectionTemplate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan & membaca hasil pemeriksaan aset pada dokumen serah terima.
 *
 * Satu handover = satu hasil pemeriksaan (unique handover_external_id), sehingga
 * pengisian ulang akan mengganti hasil sebelumnya, bukan menumpuk.
 */
class InspectionService
{
    /**
     * Simpan hasil pemeriksaan.
     *
     * @param  array<int|string, string>  $statuses  [template_item_id => baik|rusak|tidak_ada]
     * @param  array<int|string, ?string>  $notes     [template_item_id => catatan]
     */
    public function save(
        int $handoverExternalId,
        ?int $assetExternalId,
        InspectionTemplate $template,
        array $statuses,
        array $notes = [],
        ?string $generalNotes = null,
    ): AssetInspection {
        $items = $template->activeItems()->get();

        if ($items->isEmpty()) {
            throw ValidationException::withMessages([
                'inspection_template_id' => 'Template pemeriksaan ini belum memiliki butir pemeriksaan.',
            ]);
        }

        return DB::transaction(function () use (
            $handoverExternalId, $assetExternalId, $template, $statuses, $notes, $generalNotes, $items
        ) {
            $counts = [
                AssetInspection::STATUS_OK => 0,
                AssetInspection::STATUS_DAMAGED => 0,
                AssetInspection::STATUS_MISSING => 0,
            ];

            $inspection = AssetInspection::query()->updateOrCreate(
                ['handover_external_id' => $handoverExternalId],
                [
                    'asset_external_id' => $assetExternalId,
                    'item_type_id' => $template->item_type_id,
                    'template_id' => $template->id,
                    'item_type_name' => $template->itemType?->name,
                    'template_name' => $template->name,
                    'notes' => $generalNotes,
                    'inspected_by' => Auth::id(),
                    'inspected_at' => now(),
                ]
            );

            // Ganti hasil lama agar tidak menumpuk.
            $inspection->items()->delete();

            $sort = 0;

            foreach ($items as $item) {
                $status = (string) ($statuses[$item->id] ?? AssetInspection::STATUS_OK);

                if (! array_key_exists($status, AssetInspection::STATUSES)) {
                    $status = AssetInspection::STATUS_OK;
                }

                $counts[$status]++;

                AssetInspectionItem::create([
                    'asset_inspection_id' => $inspection->id,
                    'template_item_id' => $item->id,
                    'group_label' => $item->group_label,
                    'item_code' => $item->code,
                    'item_name' => $item->name,
                    'status' => $status,
                    'notes' => $this->nullIfBlank($notes[$item->id] ?? null),
                    'sort_order' => $sort += 10,
                ]);
            }

            $inspection->forceFill([
                'total_items' => $items->count(),
                'ok_items' => $counts[AssetInspection::STATUS_OK],
                'damaged_items' => $counts[AssetInspection::STATUS_DAMAGED],
                'missing_items' => $counts[AssetInspection::STATUS_MISSING],
            ])->save();

            return $inspection->refresh();
        });
    }

    public function findByHandover(int $handoverExternalId): ?AssetInspection
    {
        return AssetInspection::query()
            ->with(['items', 'inspector'])
            ->where('handover_external_id', $handoverExternalId)
            ->first();
    }

    /**
     * Peta status hasil pemeriksaan untuk mengisi ulang form (old input fallback).
     *
     * @return array<int, array{status: string, notes: ?string}>
     */
    public function statusMapFor(?AssetInspection $inspection): array
    {
        if (! $inspection) {
            return [];
        }

        return $inspection->items
            ->mapWithKeys(fn (AssetInspectionItem $item) => [
                (int) $item->template_item_id => [
                    'status' => $item->status,
                    'notes' => $item->notes,
                ],
            ])
            ->all();
    }

    private function nullIfBlank(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
