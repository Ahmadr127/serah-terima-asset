<?php

namespace App\Http\Controllers;

use App\Models\HandoverSignature;
use App\Services\HandoverSignatureService;
use App\Services\Integration\AssetsApiClient;
use App\Services\Integration\AssetsApiException;
use App\Services\Integration\DbUserService;
use App\Services\Integration\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AssetHandoverController extends Controller
{
    public function __construct(
        private readonly AssetsApiClient $api,
        private readonly DbUserService $dbUsers,
        private readonly InventoryService $inventory,
        private readonly HandoverSignatureService $signatures,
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

        // Lokasi tidak lagi diinput di form (mengikuti lokasi master aset),
        // jadi hanya kondisi & status yang dibutuhkan dari assets_rs.
        $options = ['conditions' => [], 'statuses' => []];
        $optionsError = null;
        try {
            $opt = $this->api->handoverOptions();
            $data = $opt['data'] ?? [];
            $options = [
                'conditions' => $data['conditions'] ?? [],
                'statuses' => $data['statuses'] ?? [],
            ];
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

        return view('asset-handovers.create', compact(
            'users', 'usersError', 'options', 'optionsError',
            'asset', 'assetError', 'assetSearch', 'assetResults', 'assetSearchError'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'external_id' => ['required', 'integer', 'min:1'],
            'to_user_id' => ['required', 'integer', 'min:1'],
            'handover_date' => ['required', 'date'],
            'condition_id' => ['nullable', 'integer'],
            'status_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            // TTD pemberi dari kanvas tablet (data URL PNG).
            'signature_data' => ['required', 'string', 'max:2000000'],
        ], [
            'external_id.required' => 'Pilih aset terlebih dahulu.',
            'to_user_id.required' => 'Pilih PIC penerima.',
            'signature_data.required' => 'Tanda tangan pemberi wajib diisi.',
        ]);

        $payload = [
            'to_user_id' => (int) $data['to_user_id'],
            'handover_date' => $data['handover_date'],
            // Lokasi tidak diinput: assets_rs memakai lokasi master aset.
            'location_id' => null,
            'condition_id' => $data['condition_id'] ?? null,
            'status_id' => $data['status_id'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];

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

        // Simpan TTD pemberi. Dokumen sudah tersimpan di assets_rs, jadi
        // kegagalan di sini TIDAK membatalkan dokumen — hanya diberi peringatan.
        $signatureWarning = null;
        if ($handoverId) {
            try {
                $this->signatures->save(
                    (int) $handoverId,
                    $data['signature_data'],
                    $this->signerFromHandover($handover, (int) $data['external_id']),
                    Auth::id()
                );
            } catch (\Throwable $e) {
                $signatureWarning = 'Dokumen tersimpan, tetapi tanda tangan gagal disimpan: '.$e->getMessage();
            }
        }

        $message = $number ? "Serah terima {$number} berhasil dibuat." : 'Serah terima berhasil dibuat.';

        $redirect = $handoverId
            ? redirect()->route('asset-handovers.show', $handoverId)
            : redirect()->route('asset-handovers.index');

        return $signatureWarning
            ? $redirect->with('success', $message)->with('warning', $signatureWarning)
            : $redirect->with('success', $message);
    }

    /**
     * Data penanda tangan (pemberi = PIC lama) dari respons assets_rs.
     *
     * @param  array<string, mixed>  $handover
     * @return array<string, mixed>
     */
    private function signerFromHandover(array $handover, int $assetExternalId): array
    {
        $from = $handover['from'] ?? [];

        return [
            'asset_external_id' => $assetExternalId,
            'signer_user_id' => $from['user_id'] ?? $from['id'] ?? null,
            'signer_name' => (string) ($from['nama'] ?? ''),
            'signer_nip' => $from['nip'] ?? null,
            'signer_unit' => $from['unit'] ?? null,
        ];
    }

    public function show(int $handover)
    {
        try {
            $response = $this->api->getHandover($handover);
            $data = $response['data'] ?? $response;
        } catch (AssetsApiException $e) {
            abort($e->status >= 400 && $e->status < 500 ? $e->status : 502, $e->getMessage());
        }

        return view('asset-handovers.show', [
            'handover' => $data,
            'signature' => $this->signatures->findByHandover($handover),
        ]);
    }

    /** Tampilkan berkas PNG tanda tangan (privat, hanya untuk user terautentikasi). */
    public function signature(int $handover)
    {
        $signature = $this->signatures->findByHandover($handover);

        if (! $signature || ! $signature->fileExists()) {
            abort(404, 'Tanda tangan tidak ditemukan.');
        }

        return Storage::disk(HandoverSignature::DISK)->response(
            $signature->file_path,
            null,
            ['Cache-Control' => 'private, max-age=300']
        );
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
