<?php

namespace App\Services\Integration;

use App\Models\Asset;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Integrasi master aset dari API assets_rs + snapshot lokal.
 *
 * Master (identitas, PIC, lokasi, status) berasal dari API. Tabel `assets`
 * lokal hanya menyimpan snapshot yang ditautkan lewat `external_id`.
 */
class InventoryService
{
    public function __construct(private readonly AssetsApiClient $api) {}

    public function isApiConfigured(): bool
    {
        return $this->api->isConfigured();
    }

    public function assetTypeKey(): string
    {
        return (string) config('services.assets_api.asset_type', '');
    }

    public function assetTypeName(): string
    {
        return (string) config('services.assets_api.asset_type_name', 'Semua Aset');
    }

    public function isTypeScoped(): bool
    {
        $type = trim($this->assetTypeKey());

        return $type !== '' && ! in_array(strtolower($type), ['all', '*', 'semua'], true);
    }

    /**
     * Daftar aset (read-only). Sumber utama API; fallback ke snapshot lokal.
     *
     * @return array{assets: LengthAwarePaginator, source: string, error: ?string}
     */
    public function list(array $filters = []): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = min(max((int) ($filters['per_page'] ?? 25), 5), 100);

        if (! $this->api->isConfigured()) {
            return ['assets' => $this->localList($filters), 'source' => 'local', 'error' => null];
        }

        try {
            $params = [
                'q' => $filters['search'] ?? null,
                'status_id' => $filters['status_id'] ?? null,
                'condition_id' => $filters['condition_id'] ?? null,
                'location_id' => $filters['location_id'] ?? null,
                'pic_user_id' => $filters['pic_user_id'] ?? null,
                'page' => $page,
                'per_page' => $perPage,
            ];

            $response = $this->isTypeScoped()
                ? $this->api->listAssetsByType($this->assetTypeKey(), $params)
                : $this->api->listAssets($params);
            $rows = collect($response['data'] ?? []);
            $meta = $response['meta'] ?? [];

            $profiles = $this->profilesFor($rows->pluck('id')->all());
            $items = $rows->map(fn (array $row) => $this->viewRow($row, $profiles->get((int) $row['id'])));

            $paginator = new LengthAwarePaginator(
                $items,
                (int) ($meta['total'] ?? $items->count()),
                (int) ($meta['per_page'] ?? $perPage),
                (int) ($meta['current_page'] ?? $page),
                ['path' => request()->url(), 'query' => request()->query()]
            );

            return ['assets' => $paginator, 'source' => 'api', 'error' => null];
        } catch (Throwable $e) {
            return ['assets' => $this->localList($filters), 'source' => 'local', 'error' => $e->getMessage()];
        }
    }

    /** Buka detail by external id: tarik dari API lalu simpan snapshot lokal. */
    public function openByExternalId(int $externalId, ?int $userId = null): Asset
    {
        $existing = Asset::withTrashed()->where('external_id', $externalId)->first();

        if (! $this->api->isConfigured()) {
            if ($existing) {
                return $existing;
            }
            throw new AssetsApiException('Integrasi API assets_rs belum dikonfigurasi.', 503);
        }

        $response = $this->isTypeScoped()
            ? $this->api->getAssetByType($this->assetTypeKey(), $externalId)
            : $this->api->getAsset($externalId);
        $apiAsset = $response['data'] ?? $response;

        if (! is_array($apiAsset) || ! isset($apiAsset['id'])) {
            throw new AssetsApiException('Aset tidak ditemukan pada API assets_rs.', 404, is_array($apiAsset) ? $apiAsset : null);
        }

        return $this->ensureProfile($apiAsset, $userId);
    }

    public function ensureProfile(array $apiAsset, ?int $userId = null): Asset
    {
        $externalId = (int) ($apiAsset['id'] ?? 0);
        if ($externalId <= 0) {
            throw new AssetsApiException('Respons API aset tidak memiliki id.', 502, $apiAsset);
        }

        return DB::transaction(function () use ($apiAsset, $externalId, $userId) {
            $asset = Asset::withTrashed()->where('external_id', $externalId)->first();

            $attributes = [
                'external_id' => $externalId,
                'asset_code' => $this->displayCode($apiAsset),
                'asset_name' => $this->truncate($apiAsset['nama_asset'] ?? null, 255),
                'asset_type' => $this->truncate($apiAsset['tipe'] ?? null, 255),
                'asset_number' => $this->truncate($apiAsset['asset_number'] ?? null, 255),
                'serial_number' => $this->truncate($apiAsset['serial_number'] ?? null, 100),
                'brand' => $this->truncate($apiAsset['brand'] ?? null, 100),
                'asset_status' => $this->truncate($apiAsset['status'] ?? null, 100),
                'condition_label' => $this->truncate($apiAsset['kondisi'] ?? null, 100),
                'pic_user_id' => $apiAsset['pic_user_id'] ?? null,
                'pic_name' => $this->truncate($apiAsset['pic_user']['nama_lengkap'] ?? $apiAsset['pic'] ?? null, 255),
                'pic_nip' => $this->truncate($apiAsset['pic_user']['nip'] ?? null, 50),
                'unit_name' => $this->truncate($apiAsset['pic_user']['unit'] ?? null, 255),
                'location_label' => $this->truncate($apiAsset['lokasi'] ?? null, 255),
                'source_updated_at' => $this->dateTimeOrNull($apiAsset['updated_at'] ?? null),
                'api_payload' => $apiAsset,
                'updated_by' => $userId,
            ];

            if ($asset) {
                $attributes['deleted_at'] = null;
                $asset->update($attributes);
            } else {
                $attributes['created_by'] = $userId;
                $asset = Asset::create($attributes);
            }

            return $asset;
        });
    }

    public function displayCode(array $apiAsset): string
    {
        return (string) ($apiAsset['kode_manual']
            ?: $apiAsset['kode']
            ?: $apiAsset['asset_number']
            ?: 'RS-'.$apiAsset['id']);
    }

    private function viewRow(array $apiAsset, ?Asset $profile): object
    {
        return (object) [
            'id' => $profile?->id,
            'external_id' => $apiAsset['id'] ?? null,
            'asset_code' => $profile?->asset_code ?? $this->displayCode($apiAsset),
            'asset_name' => $apiAsset['nama_asset'] ?? $profile?->asset_name,
            'asset_type' => $apiAsset['tipe'] ?? $profile?->asset_type,
            'brand' => $apiAsset['brand'] ?? $profile?->brand,
            'serial_number' => $apiAsset['serial_number'] ?? $profile?->serial_number,
            'pic_name' => $apiAsset['pic_user']['nama_lengkap'] ?? $apiAsset['pic'] ?? $profile?->pic_name,
            'unit_name' => $apiAsset['pic_user']['unit'] ?? $profile?->unit_name,
            'location_label' => $apiAsset['lokasi'] ?? $profile?->location_label,
            'condition_label' => $apiAsset['kondisi'] ?? $profile?->condition_label,
            'asset_status' => $apiAsset['status'] ?? $profile?->asset_status,
            'is_api' => true,
            'has_profile' => $profile !== null,
        ];
    }

    /** @return Collection<int, Asset> */
    public function profilesFor(array $externalIds): Collection
    {
        $ids = collect($externalIds)->map(fn ($id) => (int) $id)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        return Asset::whereIn('external_id', $ids->all())->get()->keyBy(fn (Asset $a) => (int) $a->external_id);
    }

    public function localList(array $filters = [])
    {
        $search = trim((string) ($filters['search'] ?? ''));

        $paginator = Asset::query()
            ->when($search !== '', fn ($q) => $q->where(function ($query) use ($search) {
                $query->where('asset_code', 'like', "%{$search}%")
                    ->orWhere('asset_name', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('pic_name', 'like', "%{$search}%");
            }))
            ->orderBy('asset_code')
            ->paginate((int) ($filters['per_page'] ?? 25))
            ->withQueryString();

        return $paginator->through(fn (Asset $asset) => (object) [
            'id' => $asset->id,
            'external_id' => $asset->external_id,
            'asset_code' => $asset->asset_code,
            'asset_name' => $asset->asset_name,
            'asset_type' => $asset->asset_type,
            'brand' => $asset->brand,
            'serial_number' => $asset->serial_number,
            'pic_name' => $asset->pic_name,
            'unit_name' => $asset->unit_name,
            'location_label' => $asset->location_label,
            'condition_label' => $asset->condition_label,
            'asset_status' => $asset->asset_status,
            'is_api' => false,
            'has_profile' => true,
        ]);
    }

    private function truncate(mixed $value, int $length): ?string
    {
        $value = $this->nullIfBlank($value);

        return $value === null ? null : Str::limit($value, $length, '');
    }

    private function nullIfBlank(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }

    private function dateTimeOrNull(mixed $value): ?string
    {
        if (empty($value)) {
            return null;
        }
        try {
            return Carbon::parse($value)->toDateTimeString();
        } catch (Throwable) {
            return null;
        }
    }
}
