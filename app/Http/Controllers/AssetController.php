<?php

namespace App\Http\Controllers;

use App\Services\Integration\AssetsApiClient;
use App\Services\Integration\AssetsApiException;
use App\Services\Integration\InventoryService;
use Illuminate\Http\Request;
use Throwable;

class AssetController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly AssetsApiClient $api,
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'page', 'per_page']);
        $result = $this->inventory->list($filters);

        return view('assets.index', [
            'assets' => $result['assets'],
            'source' => $result['source'] ?? 'local',
            'error' => $result['error'] ?? null,
            'search' => $request->string('search')->toString(),
            'typeName' => $this->inventory->assetTypeName(),
            'isTypeScoped' => $this->inventory->isTypeScoped(),
        ]);
    }

    public function show(int $asset)
    {
        // $asset adalah external_id aset di assets_rs.
        try {
            $assetModel = $this->inventory->openByExternalId($asset, auth()->id());
        } catch (AssetsApiException $e) {
            abort($e->status >= 400 && $e->status < 500 ? $e->status : 502, $e->getMessage());
        } catch (Throwable $e) {
            abort(502, 'Gagal mengambil detail aset dari assets_rs: '.$e->getMessage());
        }

        $payload = is_array($assetModel->api_payload) ? $assetModel->api_payload : [];

        $handovers = [];
        $handoversError = null;
        try {
            $response = $this->api->listAssetHandovers($asset, ['per_page' => 50]);
            $data = $response['data'] ?? [];
            // forAsset() API mengembalikan {asset:..., handovers:[...]} di dalam data
            if (is_array($data) && array_key_exists('handovers', $data)) {
                $handovers = $data['handovers'] ?? [];
            } elseif (is_array($data) && array_is_list($data)) {
                $handovers = $data;
            } else {
                $handovers = $data['handovers'] ?? [];
            }
        } catch (Throwable $e) {
            $handoversError = $e->getMessage();
        }

        return view('assets.show', [
            'asset' => $assetModel,
            'payload' => $payload,
            'handovers' => $handovers,
            'handoversError' => $handoversError,
        ]);
    }
}
