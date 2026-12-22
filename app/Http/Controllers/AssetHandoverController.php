<?php

namespace App\Http\Controllers;

use App\Models\HandoverOfficer;
use App\Models\HandoverSignature;
use App\Services\HandoverPdfService;
use App\Models\User;
use App\Services\HandoverSignatureService;
use App\Services\Integration\AssetsApiClient;
use App\Services\Integration\AssetsApiException;
use App\Services\Integration\InventoryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AssetHandoverController extends Controller
{
    public function __construct(
        private readonly AssetsApiClient $api,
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

    /**
     * Opsi `x-searchable-select` dari daftar user db_user.
     *
     * @param  Collection<int, object>  $users
     * @return Collection<int, array<string, mixed>>
     */
    private function userOptions(Collection $users): Collection
    {
        return $users->map(function ($u) {
            $uid = $u->id ?? null;
            $label = $u->nama_lengkap ?? $u->name ?? $u->username ?? 'User #'.$uid;
            $extra = trim(($u->nip ?? '').(($u->nip && ($u->nama_unit ?? null)) ? ' Â· ' : '').($u->nama_unit ?? ''));

            return [
                'value' => $uid,
                'label' => $label.(($extra !== '') ? ' ('.$extra.')' : ''),
                'name' => $label,
                'nip' => $u->nip ?? '',
                'unit' => $u->nama_unit ?? '',
                'unitCode' => $u->kode_unit ?? '',
            ];
        })->filter(fn ($o) => $o['value'] !== null && $o['value'] !== '')->values();
    }

    public function create(Request $request)
    {
        $users = collect();
        $usersError = null;
        try {
            $users = User::query()->with('department')->orderBy('name')->get()->map(fn($u) => (object)[
                'id' => $u->id,
                'nama_lengkap' => $u->name ?: $u->username,
                'nip' => $u->nik,
                'username' => $u->username,
                'email' => $u->email,
                'nama_unit' => $u->department?->name,
            ]);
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

        $handover = null;
        $signatures = collect();
        $userOptions = $this->userOptions($users);

        return view('asset-handovers.create', compact(
            'users', 'usersError', 'options', 'optionsError',
            'asset', 'assetError', 'handover', 'signatures', 'userOptions'
        ));
    }

    public function edit(int $handover)
    {
        try {
            $response = $this->api->getHandover($handover);
            $data = $response['data'] ?? $response;
        } catch (AssetsApiException $e) {
            abort($e->status >= 400 && $e->status < 500 ? $e->status : 502, $e->getMessage());
        }

        $users = collect();
        $usersError = null;
        try {
            $users = User::query()->with('department')->orderBy('name')->get()->map(fn($u) => (object)[
                'id' => $u->id,
                'nama_lengkap' => $u->name ?: $u->username,
                'nip' => $u->nik,
                'username' => $u->username,
                'email' => $u->email,
                'nama_unit' => $u->department?->name,
            ]);
        } catch (\Throwable $e) {
            $usersError = $e->getMessage();
        }

        $options = ['conditions' => [], 'statuses' => []];
        $optionsError = null;

        $asset = null;
        $assetError = null;
        $assetExternalId = (int) (data_get($data, 'fixed_asset_id') ?? data_get($data, 'asset.id'));
        if ($assetExternalId > 0) {
            try {
                $asset = $this->inventory->openByExternalId($assetExternalId, Auth::id());
            } catch (\Throwable $e) {
                $assetError = $e->getMessage();
            }
        }

        return view('asset-handovers.edit', [
            'handover' => $data,
            'users' => $users,
            'usersError' => $usersError,
            'options' => $options,
            'optionsError' => $optionsError,
            'asset' => $asset,
            'assetError' => $assetError,
            'signatures' => $this->signatures->allForHandover($handover),
            'userOptions' => $this->userOptions($users),
            'officer' => HandoverOfficer::where('handover_external_id', $handover)->first(),
        ]);
    }

    /**
     * Pencarian aset untuk komponen `x-searchable-select` (JSON).
     *
     * Mengembalikan maksimal 15 hasil agar dropdown tetap ringan. Dipakai
     * pada langkah "Pilih Aset" di form serah terima.
     */
    public function searchAssets(Request $request)
    {
        $term = trim((string) $request->query('q', ''));

        if (mb_strlen($term) < 2) {
            return response()->json(['data' => []]);
        }

        try {
            $result = $this->inventory->list(['search' => $term, 'per_page' => 15]);
        } catch (\Throwable $e) {
            return response()->json(['data' => [], 'message' => $e->getMessage()], 200);
        }

        $data = collect($result['assets']->items())->map(function ($a) {
            $a = is_array($a) ? (object) $a : $a;
            $extId = $a->external_id ?? null;
            $code = $a->asset_code ?? 'â€”';
            $name = $a->asset_name ?? 'â€”';
            $pic = $a->pic_name ?? 'â€”';

            return [
                'value' => (string) $extId,
                'label' => $code.' â€” '.$name.' (PIC: '.$pic.')',
                'name' => $name,
                'code' => $code,
                'pic' => $pic,
            ];
        })->filter(fn ($o) => $o['value'] !== '')->values()->all();

        return response()->json(['data' => $data]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'external_id' => ['required', 'integer', 'min:1'],
            'to_user_id' => ['required', 'integer', 'min:1'],
            'petugas_user_id' => ['required', 'integer', 'min:1'],
            'handover_date' => ['required', 'date'],
            'condition_id' => ['nullable', 'integer'],
            'status_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            // Checkbox penentu TTD mana yang dipakai.
            'ttd_pic_lama' => ['nullable', 'boolean'],
            'ttd_pic_baru' => ['nullable', 'boolean'],
            'ttd_petugas' => ['nullable', 'boolean'],
            // TTD dari kanvas tablet (data URL PNG). PIC Lama = penyerah,
            // PIC Baru = penerima. Wajib bila checkbox-nya dicentang.
            'signature_pic_lama' => ['nullable', 'string', 'max:2000000'],
            'signature_pic_baru' => ['nullable', 'string', 'max:2000000'],
            'signature_petugas' => ['nullable', 'string', 'max:2000000'],
        ], [
            'external_id.required' => 'Pilih aset terlebih dahulu.',
            'to_user_id.required' => 'Pilih PIC Baru.',
            'petugas_user_id.required' => 'Pilih petugas serah terima.',
            'signature_pic_lama.required_if' => 'TTD PIC lama dicentang, tetapi tanda tangannya belum diisi.',
            'signature_pic_baru.required_if' => 'TTD PIC baru dicentang, tetapi tanda tangannya belum diisi.',
            'signature_petugas.required_if' => 'TTD petugas dicentang, tetapi tanda tangannya belum diisi.',
        ]);

        $ttdPicLama = (bool) ($data['ttd_pic_lama'] ?? false);
        $ttdPicBaru = (bool) ($data['ttd_pic_baru'] ?? false);
        $ttdPetugas = (bool) ($data['ttd_petugas'] ?? false);

        if (! $ttdPicLama && ! $ttdPicBaru && ! $ttdPetugas) {
            throw ValidationException::withMessages([
                'ttd_pic_lama' => 'Pilih minimal satu tanda tangan: PIC lama, PIC baru, atau petugas.',
            ]);
        }

        // Jangan biarkan dokumen tersimpan tanpa TTD yang dicentang. Tanpa
        // validasi ini, QR yang gagal dibuat di browser akan hilang diam-diam.
        foreach ([
            'signature_pic_lama' => [$ttdPicLama, 'PIC lama'],
            'signature_pic_baru' => [$ttdPicBaru, 'PIC baru'],
            'signature_petugas' => [$ttdPetugas, 'petugas'],
        ] as $field => [$enabled, $label]) {
            if ($enabled && ! $this->signatures->isFilled($data[$field] ?? null)) {
                throw ValidationException::withMessages([
                    $field => 'TTD '.$label.' dicentang, tetapi QR belum dibuat. Tunggu QR selesai dibuat lalu simpan lagi.',
                ]);
            }
        }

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

        // Simpan TTD PIC lama dan PIC baru. Dokumen sudah tersimpan di
        // assets_rs, jadi kegagalan di sini TIDAK membatalkan dokumen â€” hanya
        // diberi peringatan.
        $signatureWarnings = [];
        if ($handoverId) {
            $signatureJobs = [
                HandoverSignature::ROLE_GIVER => [
                    'enabled' => $ttdPicLama,
                    'data' => $data['signature_pic_lama'] ?? null,
                    'signer' => $this->signerFromParty($handover['from'] ?? [], (int) $data['external_id']),
                ],
                HandoverSignature::ROLE_RECEIVER => [
                    'enabled' => $ttdPicBaru,
                    'data' => $data['signature_pic_baru'] ?? null,
                    'signer' => $this->signerFromParty($handover['to'] ?? [], (int) $data['external_id']),
                ],
                HandoverSignature::ROLE_OFFICER => [
                    'enabled' => $ttdPetugas,
                    'data' => $data['signature_petugas'] ?? null,
                    'signer' => $this->signerFromOfficer((int) $data['petugas_user_id'], (int) $data['external_id']),
                ],
            ];

            foreach ($signatureJobs as $role => $job) {
                if (! $job['enabled'] || ! $this->signatures->isFilled($job['data'])) {
                    continue;
                }

                try {
                    $this->signatures->save(
                        (int) $handoverId,
                        $job['data'],
                        $job['signer'],
                        $role,
                        Auth::id(),
                        'signature_'.$role,
                    );
                } catch (\Throwable $e) {
                    $signatureWarnings[] = 'TTD '.(HandoverSignature::ROLE_LABELS[$role] ?? $role).' gagal disimpan: '.$e->getMessage();
                }
            }
        }

        $message = $number ? "Serah terima {$number} berhasil dibuat." : 'Serah terima berhasil dibuat.';

        // Petugas disimpan lokal (assets_rs tidak menerima field ini).
        if ($handoverId) {
            try {
                $this->saveOfficer((int) $handoverId, (int) $data['petugas_user_id']);
            } catch (\Throwable $e) {
                $signatureWarnings[] = 'Petugas gagal disimpan: '.$e->getMessage();
            }
        }

        $redirect = $handoverId
            ? redirect()->route('asset-handovers.show', $handoverId)
            : redirect()->route('asset-handovers.index');

        return $signatureWarnings !== []
            ? $redirect->with('success', $message)->with('warning', implode(' ', $signatureWarnings))
            : $redirect->with('success', $message);
    }

    /**
     * Data penanda tangan dari salah satu pihak pada respons assets_rs.
     *
     * @param  array<string, mixed>  $party  `from` (PIC lama) atau `to` (PIC baru)
     * @return array<string, mixed>
     */
    private function signerFromParty(array $party, int $assetExternalId): array
    {
        return [
            'asset_external_id' => $assetExternalId,
            'signer_user_id' => $party['user_id'] ?? $party['id'] ?? null,
            'signer_name' => (string) ($party['nama'] ?? ''),
            'signer_nip' => $party['nip'] ?? null,
            'signer_unit' => $party['unit'] ?? null,
        ];
    }

    /**
     * Data penanda tangan petugas (dari db_user lokal).
     *
     * @return array<string, mixed>
     */
    private function signerFromOfficer(int $dbUserId, int $assetExternalId): array
    {
        $profile = User::with('department')->find($dbUserId);

        return [
            'asset_external_id' => $assetExternalId,
            'signer_user_id' => $profile->id ?? $dbUserId,
            'signer_name' => (string) ($profile->name ?? $profile?->username ?? ''),
            'signer_nip' => $profile->nik ?? null,
            'signer_unit' => $profile?->department?->name,
        ];
    }

    /**
     * Simpan (atau ganti) petugas lokal untuk satu dokumen serah terima.
     *
     * Snapshot nama/NIP/unit diambil dari db_user agar dokumen tetap terbaca
     * bila db_user sedang tidak tersedia.
     */
    private function saveOfficer(int $handoverId, int $dbUserId): void
    {
        $profile = User::with('department')->find($dbUserId);

        if (! $profile) {
            throw new \RuntimeException('User #'.$dbUserId.' tidak ditemukan.');
        }

        HandoverOfficer::updateOrCreate(
            ['handover_external_id' => $handoverId],
            [
                'db_user_id' => (int) $profile->id,
                'name' => (string) ($profile->name ?? $profile->username ?? ''),
                'nip' => $profile->nik,
                'unit' => $profile->department?->name,
                'created_by' => Auth::id(),
            ]
        );
    }

    /**
     * Update data lokal (petugas & TTD QR) untuk dokumen serah terima yang
     * sudah ada.
     *
     * Dokumen serah terima itu sendiri milik assets_rs (tanpa endpoint update),
     * jadi edit di sini hanya memperbarui petugas dan tanda tangan lokal.
     */
    public function update(Request $request, int $handover)
    {
        try {
            $response = $this->api->getHandover($handover);
            $handoverData = $response['data'] ?? $response;
        } catch (AssetsApiException $e) {
            return back()->with('error', 'Gagal memuat dokumen serah terima: '.$e->getMessage());
        }

        $data = $request->validate([
            'petugas_user_id' => ['required', 'integer', 'min:1'],
            'ttd_pic_lama' => ['nullable', 'boolean'],
            'ttd_pic_baru' => ['nullable', 'boolean'],
            'ttd_petugas' => ['nullable', 'boolean'],
            'signature_pic_lama' => ['nullable', 'string', 'max:2000000'],
            'signature_pic_baru' => ['nullable', 'string', 'max:2000000'],
            'signature_petugas' => ['nullable', 'string', 'max:2000000'],
        ], [
            'petugas_user_id.required' => 'Pilih petugas serah terima.',
        ]);

        $ttdPicLama = (bool) ($data['ttd_pic_lama'] ?? false);
        $ttdPicBaru = (bool) ($data['ttd_pic_baru'] ?? false);
        $ttdPetugas = (bool) ($data['ttd_petugas'] ?? false);

        if (! $ttdPicLama && ! $ttdPicBaru && ! $ttdPetugas) {
            throw ValidationException::withMessages([
                'ttd_pic_lama' => 'Pilih minimal satu tanda tangan: PIC lama, PIC baru, atau petugas.',
            ]);
        }

        // Pada halaman edit, tanda tangan yang sudah tersimpan boleh
        // dipertahankan tanpa generate ulang (hidden input kosong).
        $existing = $this->signatures->allForHandover($handover);

        if ($ttdPicLama && ! $this->signatures->isFilled($data['signature_pic_lama'] ?? null)
            && ! $existing->has(HandoverSignature::ROLE_GIVER)) {
            throw ValidationException::withMessages([
                'signature_pic_lama' => 'TTD PIC lama dicentang, tetapi tanda tangannya belum dibuat.',
            ]);
        }

        if ($ttdPicBaru && ! $this->signatures->isFilled($data['signature_pic_baru'] ?? null)
            && ! $existing->has(HandoverSignature::ROLE_RECEIVER)) {
            throw ValidationException::withMessages([
                'signature_pic_baru' => 'TTD PIC baru dicentang, tetapi tanda tangannya belum dibuat.',
            ]);
        }

        if ($ttdPetugas && ! $this->signatures->isFilled($data['signature_petugas'] ?? null)
            && ! $existing->has(HandoverSignature::ROLE_OFFICER)) {
            throw ValidationException::withMessages([
                'signature_petugas' => 'TTD petugas dicentang, tetapi tanda tangannya belum dibuat.',
            ]);
        }

        $assetExternalId = (int) (data_get($handoverData, 'fixed_asset_id') ?? data_get($handoverData, 'asset.id') ?? 0);
        $signatureWarnings = [];

        $signatureJobs = [
            HandoverSignature::ROLE_GIVER => [
                'enabled' => $ttdPicLama,
                'data' => $data['signature_pic_lama'] ?? null,
                'signer' => $this->signerFromParty((array) (data_get($handoverData, 'from') ?? []), $assetExternalId),
            ],
            HandoverSignature::ROLE_RECEIVER => [
                'enabled' => $ttdPicBaru,
                'data' => $data['signature_pic_baru'] ?? null,
                'signer' => $this->signerFromParty((array) (data_get($handoverData, 'to') ?? []), $assetExternalId),
            ],
            HandoverSignature::ROLE_OFFICER => [
                'enabled' => $ttdPetugas,
                'data' => $data['signature_petugas'] ?? null,
                'signer' => $this->signerFromOfficer((int) $data['petugas_user_id'], $assetExternalId),
            ],
        ];

        foreach ($signatureJobs as $role => $job) {
            if (! $job['enabled'] || ! $this->signatures->isFilled($job['data'])) {
                continue;
            }

            try {
                $this->signatures->save(
                    (int) $handover,
                    $job['data'],
                    $job['signer'],
                    $role,
                    Auth::id(),
                    'signature_'.$role,
                );
            } catch (\Throwable $e) {
                $signatureWarnings[] = 'TTD '.(HandoverSignature::ROLE_LABELS[$role] ?? $role).' gagal disimpan: '.$e->getMessage();
            }
        }

        $redirect = redirect()->route('asset-handovers.show', $handover);

        try {
            $this->saveOfficer((int) $handover, (int) $data['petugas_user_id']);
        } catch (\Throwable $e) {
            $signatureWarnings[] = 'Petugas gagal disimpan: '.$e->getMessage();
        }

        return $signatureWarnings !== []
            ? $redirect->with('success', 'Tanda tangan & petugas serah terima diperbarui.')->with('warning', implode(' ', $signatureWarnings))
            : $redirect->with('success', 'Tanda tangan & petugas serah terima diperbarui.');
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
            'signatures' => $this->signatures->allForHandover($handover),
            'officer' => HandoverOfficer::where('handover_external_id', $handover)->first(),
        ]);
    }

    /**
     * Tampilkan berkas PNG tanda tangan (privat, hanya untuk user terautentikasi).
     *
     * `$role` opsional; bila kosong dipakai TTD pemberi agar URL lama tetap valid.
     */
    public function signature(int $handover, ?string $role = null)
    {
        $role = in_array($role, HandoverSignatureService::ROLES, true)
            ? $role
            : HandoverSignature::ROLE_GIVER;

        $signature = $this->signatures->findByHandover($handover, $role);

        if (! $signature || ! $signature->fileExists()) {
            abort(404, 'Tanda tangan tidak ditemukan.');
        }

        return Storage::disk(HandoverSignature::DISK)->response(
            $signature->file_path,
            null,
            ['Cache-Control' => 'private, max-age=300']
        );
    }

    /**
     * Export Berita Acara Serah Terima sebagai PDF (kop resmi + TTD bila ada).
     *
     * TTD hanya ditampilkan bila berkasnya tersedia; bila tidak ada, bagian
     * tanda tangan pihak tersebut tidak dibuatkan tempat sama sekali.
     *
     * Mode:
     * - `download` (default): berkas diunduh (tombol Export PDF).
     * - `inline`: berkas ditampilkan di tab baru sehingga bisa langsung
     *   dicetak lewat viewer PDF browser (tombol Cetak) â€” bukan mencetak
     *   HTML halaman aplikasi.
     */
    public function exportPdf(Request $request, int $handover, HandoverPdfService $pdfService)
    {
        try {
            $response = $this->api->getHandover($handover);
            $data = $response['data'] ?? $response;
        } catch (AssetsApiException $e) {
            abort($e->status >= 400 && $e->status < 500 ? $e->status : 502, $e->getMessage());
        }

        $payload = $pdfService->build(
            $data,
            $this->signatures->allForHandover($handover),
            HandoverOfficer::where('handover_external_id', $handover)->first(),
        );

        $pdf = Pdf::loadView('asset-handovers.pdf', $payload)
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('defaultFont', 'DejaVu Serif');

        $filename = $pdfService->filename($data);
        $inline = $request->query('mode') === 'inline';

        return $inline
            ? $pdf->stream($filename, ['Attachment' => false])
            : $pdf->download($filename);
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



