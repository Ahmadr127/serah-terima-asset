<?php

namespace App\Http\Controllers;

use App\Models\AssetInspection;
use App\Models\InspectionItemType;
use App\Models\InspectionTemplate;
use App\Services\Integration\AssetsApiClient;
use App\Services\Integration\AssetsApiException;
use App\Services\Integration\DbUserService;
use App\Services\Integration\InventoryService;
use App\Services\Inspection\InspectionService;
use App\Services\Inspection\InspectionTemplateResolver;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AssetHandoverController extends Controller
{
    public function __construct(
        private readonly AssetsApiClient $api,
        private readonly DbUserService $dbUsers,
        private readonly InventoryService $inventory,
        private readonly InspectionTemplateResolver $resolver,
        private readonly InspectionService $inspections,
    ) {}

    public function index(Request $request)
    {
        $error = null;
        $handovers = collect();
        $perPage = $this->perPage($request);

        try {
            $response = $this->api->listHandovers([
                'q' => $request->string('search')->toString(),
                'page' => max(1, $request->integer('page', 1)),
                'per_page' => $perPage,
            ]);

            // assets_rs paginated shape: { success, message, data: [...], meta: {...} }
            $handovers = collect($response['data'] ?? []);
            $meta = $response['meta'] ?? [];
        } catch (AssetsApiException $e) {
            $meta = [];
            $error = $e->getMessage();
        } catch (\Throwable $e) {
            $meta = [];
            $error = $e->getMessage();
        }

        // Bentuk paginator agar bisa memakai komponen `x-table` yang sama
        // dengan halaman daftar lain (pemilih per_page + links()).
        $paginator = new LengthAwarePaginator(
            $handovers,
            (int) ($meta['total'] ?? $handovers->count()),
            (int) ($meta['per_page'] ?? $perPage),
            (int) ($meta['current_page'] ?? 1),
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('asset-handovers.index', [
            'handovers' => $paginator,
            'meta' => $meta,
            'error' => $error,
            'search' => $request->string('search')->toString(),
            'perPage' => $perPage,
        ]);
    }

    private function perPage(Request $request): int
    {
        $requested = (int) $request->query('per_page', 15);

        return in_array($requested, [5, 10, 25, 50, 100], true) ? $requested : 15;
    }

    public function create(Request $request)
    {
        $users = collect();
        $usersError = null;
        try {
            $users = $this->dbUsers->allUsers();
        } catch (\Throwable $e) {
            $usersError = $e->getMessage();
        }

        $options = ['locations' => [], 'conditions' => [], 'statuses' => []];
        $optionsError = null;
        try {
            $opt = $this->api->handoverOptions();
            $options = $opt['data'] ?? $options;
        } catch (\Throwable $e) {
            $optionsError = $e->getMessage();
        }

        $asset = null;
        $assetError = null;
        $externalId = $request->integer('external_id');
        if ($externalId > 0) {
            try {
                $asset = $this->inventory->openByExternalId($externalId, Auth::id());
            } catch (\Throwable $e) {
                $assetError = $e->getMessage();
            }
        }

        $assetSearch = trim((string) $request->query('q', ''));
        $assetResults = collect();
        $assetSearchError = null;
        if ($assetSearch !== '' && $externalId <= 0) {
            try {
                $result = $this->inventory->list(['search' => $assetSearch, 'per_page' => 10]);
                $assetResults = collect($result['assets']->items());
            } catch (\Throwable $e) {
                $assetSearchError = $e->getMessage();
            }
        }

        // ---- Template pemeriksaan (otomatis dari jenis barang aset) ----
        $itemTypes = InspectionItemType::query()
            ->where('is_active', true)
            ->withCount(['templates' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->filter(fn (InspectionItemType $type) => $type->templates_count > 0)
            ->values();

        $resolution = $asset ? $this->resolver->resolveForAsset($asset) : null;

        // Petugas boleh mengganti jenis barang; pilihannya dikirim lewat query
        // string sehingga checklist dirender ulang di server (tanpa AJAX).
        $requestedTypeId = $request->integer('inspection_item_type_id');
        $selectedTypeId = $requestedTypeId > 0
            ? $requestedTypeId
            : $resolution['item_type']?->id ?? null;

        $selectedItemType = $selectedTypeId
            ? $itemTypes->firstWhere('id', $selectedTypeId)
            : null;

        $inspectionTemplate = $selectedItemType ? $this->resolver->templateFor($selectedItemType->id) : null;

        return view('asset-handovers.create', compact(
            'users', 'usersError', 'options', 'optionsError',
            'asset', 'assetError', 'assetSearch', 'assetResults', 'assetSearchError',
            'itemTypes', 'selectedItemType', 'inspectionTemplate', 'resolution'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'external_id' => ['required', 'integer', 'min:1'],
            'to_user_id' => ['required', 'integer', 'min:1'],
            'handover_date' => ['required', 'date'],
            'location_id' => ['nullable', 'integer'],
            'condition_id' => ['nullable', 'integer'],
            'status_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],

            // Pemeriksaan kondisi (disimpan lokal, bukan ke assets_rs).
            'inspection_template_id' => ['nullable', 'integer', Rule::exists('inspection_templates', 'id')],
            'inspection_statuses' => ['nullable', 'array'],
            'inspection_statuses.*' => ['nullable', Rule::in(array_keys(AssetInspection::STATUSES))],
            'inspection_notes' => ['nullable', 'array'],
            'inspection_notes.*' => ['nullable', 'string', 'max:255'],
            'inspection_notes_general' => ['nullable', 'string', 'max:2000'],
        ], [
            'external_id.required' => 'Pilih aset terlebih dahulu.',
            'to_user_id.required' => 'Pilih PIC penerima.',
        ]);

        $payload = [
            'to_user_id' => (int) $data['to_user_id'],
            'handover_date' => $data['handover_date'],
            'location_id' => $data['location_id'] ?? null,
            'condition_id' => $data['condition_id'] ?? null,
            'status_id' => $data['status_id'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];

        // Template pemeriksaan (opsional). Checklist boleh dikosongkan, jadi tidak
        // ada validasi butir wajib sebelum handover dibuat.
        $inspectionTemplate = null;
        if (! empty($data['inspection_template_id'])) {
            $inspectionTemplate = InspectionTemplate::query()->find($data['inspection_template_id']);
        }

        try {
            $response = $this->api->createHandover(
                (int) $data['external_id'],
                $payload,
                $request->file('attachment')
            );
        } catch (AssetsApiException $e) {
            $msg = $e->getMessage();
            if ($e->errors !== []) {
                $msg .= ' ('.implode(' ', array_values($e->errors)).')';
            }

            return back()->withInput()->with('error', 'Gagal membuat serah terima: '.$msg);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Gagal membuat serah terima: '.$e->getMessage());
        }

        $handover = $response['data'] ?? $response;
        $handoverId = $handover['id'] ?? null;
        $number = $handover['document_number'] ?? null;

        // segarkan snapshot aset lokal agar PIC terbaru tercermin
        try {
            $this->inventory->openByExternalId((int) $data['external_id'], Auth::id());
        } catch (\Throwable) {
            // best effort
        }

        // Simpan hasil pemeriksaan. Handover sudah tersimpan di assets_rs, jadi
        // kegagalan di sini TIDAK membatalkan dokumen — hanya diberi peringatan.
        $inspectionWarning = null;
        if ($handoverId && $inspectionTemplate) {
            try {
                $this->inspections->save(
                    (int) $handoverId,
                    (int) $data['external_id'],
                    $inspectionTemplate,
                    $data['inspection_statuses'] ?? [],
                    $data['inspection_notes'] ?? [],
                    $data['inspection_notes_general'] ?? null,
                );
            } catch (\Throwable $e) {
                $inspectionWarning = 'Dokumen tersimpan, tetapi hasil pemeriksaan gagal disimpan: '.$e->getMessage();
            }
        }

        $message = $number ? "Serah terima {$number} berhasil dibuat." : 'Serah terima berhasil dibuat.';

        $redirect = $handoverId
            ? redirect()->route('asset-handovers.show', $handoverId)
            : redirect()->route('asset-handovers.index');

        return $inspectionWarning
            ? $redirect->with('success', $message)->with('warning', $inspectionWarning)
            : $redirect->with('success', $message);
    }

    public function show(int $handover)
    {
        try {
            $response = $this->api->getHandover($handover);
            $data = $response['data'] ?? $response;
        } catch (AssetsApiException $e) {
            abort($e->status >= 400 && $e->status < 500 ? $e->status : 502, $e->getMessage());
        }

        $inspection = $this->inspections->findByHandover($handover);

        return view('asset-handovers.show', [
            'handover' => $data,
            'inspection' => $inspection,
        ]);
    }

    public function attachment(int $handover)
    {
        try {
            $file = $this->api->downloadHandoverAttachment($handover);
        } catch (AssetsApiException $e) {
            abort($e->status >= 400 && $e->status < 500 ? $e->status : 502, $e->getMessage());
        }

        $filename = $file['filename'] ?: 'lampiran-serah-terima-'.$handover;
        $filename = preg_replace('/[^\w.\-]+/', '_', $filename) ?: 'lampiran';

        return response($file['contents'], 200, [
            'Content-Type' => $file['content_type'],
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
