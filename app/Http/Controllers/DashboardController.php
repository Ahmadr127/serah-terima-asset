<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\HandoverSignature;
use App\Models\Role;
use App\Models\User;
use App\Services\Integration\AssetsApiClient;
use App\Services\Integration\InventoryService;
use Illuminate\Support\Facades\Auth;
use Throwable;

class DashboardController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly AssetsApiClient $api,
    ) {}

    public function index()
    {
        $user = Auth::user();

        [$totalUsers, $totalUnits, $directoryError] = $this->directoryCounts();
        [$assetTotal, $assetSource, $assetError] = $this->assetTotal();
        [$handoverTotal, $recentHandovers, $handoverError] = $this->handoverSummary();

        $signatureTotal = HandoverSignature::count();
        $signatureLama = HandoverSignature::where('signer_role', HandoverSignature::ROLE_GIVER)->count();
        $signatureBaru = HandoverSignature::where('signer_role', HandoverSignature::ROLE_RECEIVER)->count();
        $signatureComplete = HandoverSignature::query()
            ->select('handover_external_id')
            ->groupBy('handover_external_id')
            ->havingRaw('count(distinct signer_role) >= 2')
            ->get()
            ->count();

        $stats = [
            ['label' => 'Total Aset', 'value' => $assetTotal, 'icon' => 'bi-pc-display', 'color' => 'bg-sp-primary', 'hint' => $assetSource === 'api' ? 'Master assets_rs' : 'Snapshot lokal'],
            ['label' => 'Serah Terima', 'value' => $handoverTotal, 'icon' => 'bi-arrow-left-right', 'color' => 'bg-blue-500', 'hint' => 'Dokumen di assets_rs'],
            ['label' => 'Tanda Tangan', 'value' => $signatureTotal, 'icon' => 'bi-vector-pen', 'color' => 'bg-purple-500', 'hint' => $signatureComplete.' dokumen lengkap'],
            ['label' => 'Pengguna', 'value' => $totalUsers, 'icon' => 'bi-people-fill', 'color' => 'bg-emerald-500', 'hint' => $totalUnits.' departemen'],
        ];

        $chartLabels = [];
        $chartLama = [];
        $chartBaru = [];
        for ($i = 5; $i >= 0; $i--) {
            $start = now()->subMonths($i)->startOfMonth();
            $end = now()->subMonths($i)->endOfMonth();
            $chartLabels[] = $start->translatedFormat('M Y');
            $chartLama[] = HandoverSignature::where('signer_role', HandoverSignature::ROLE_GIVER)->whereBetween('created_at', [$start, $end])->count();
            $chartBaru[] = HandoverSignature::where('signer_role', HandoverSignature::ROLE_RECEIVER)->whereBetween('created_at', [$start, $end])->count();
        }

        $secondary = [
            ['label' => 'Departemen', 'value' => $totalUnits, 'icon' => 'bi-buildings-fill'],
            ['label' => 'Roles Akses', 'value' => Role::count(), 'icon' => 'bi-person-fill-check'],
            ['label' => 'TTD PIC Lama', 'value' => $signatureLama, 'icon' => 'bi-person-dash-fill'],
            ['label' => 'TTD PIC Baru', 'value' => $signatureBaru, 'icon' => 'bi-person-plus-fill'],
        ];

        return view('dashboard', compact(
            'user', 'stats', 'secondary', 'chartLabels', 'chartLama', 'chartBaru',
            'recentHandovers', 'assetError', 'handoverError', 'directoryError', 'assetSource'
        ));
    }

    private function assetTotal(): array
    {
        try {
            $result = $this->inventory->list(['per_page' => 5]);
            return [(int) $result['assets']->total(), (string) ($result['source'] ?? 'local'), $result['error'] ?? null];
        } catch (Throwable $e) {
            return [0, 'local', $e->getMessage()];
        }
    }

    private function handoverSummary(): array
    {
        try {
            $response = $this->api->listHandovers(['page' => 1, 'per_page' => 6]);
            $rows = collect($response['data'] ?? [])->map(function ($row) {
                $row = (array) $row;
                return [
                    'id' => $row['id'] ?? null,
                    'document_number' => $row['document_number'] ?? '-',
                    'handover_date' => $row['handover_date'] ?? null,
                    'asset_name' => data_get($row, 'asset.nama_asset', '-'),
                    'asset_code' => data_get($row, 'asset.kode', ''),
                    'from_name' => data_get($row, 'from.nama', '-'),
                    'to_name' => data_get($row, 'to.nama', '-'),
                    'status' => $row['status'] ?? '-',
                ];
            })->values()->all();

            return [(int) ($response['meta']['total'] ?? count($rows)), $rows, null];
        } catch (Throwable $e) {
            return [0, [], $e->getMessage()];
        }
    }

    private function directoryCounts(): array
    {
        try {
            return [User::query()->count(), Department::query()->count(), null];
        } catch (Throwable $e) {
            return [0, 0, $e->getMessage()];
        }
    }
}
