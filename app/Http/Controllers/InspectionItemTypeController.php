<?php

namespace App\Http\Controllers;

use App\Http\Requests\Inspection\ItemTypeRequest;
use App\Models\InspectionItemType;
use App\Models\InspectionTemplate;
use Illuminate\Http\Request;

/**
 * Master JENIS BARANG untuk pemeriksaan aset (laptop, desktop pc, printer, ...).
 *
 * assets_rs hanya punya 7 tipe besar sehingga tidak bisa membedakan laptop dari
 * PC. Jenis barang di sini lebih spesifik dan dipakai `InspectionTemplateResolver`
 * untuk memilih template pemeriksaan otomatis saat serah terima.
 *
 * Halaman ini berada di bawah menu "Template Pemeriksaan" (tanpa menu terpisah).
 */
class InspectionItemTypeController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $types = InspectionItemType::query()
            ->withCount('templates')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('code', 'ilike', "%{$search}%")
                        ->orWhere('name', 'ilike', "%{$search}%")
                        ->orWhere('description', 'ilike', "%{$search}%");
                });
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('inspection-item-types.index', [
            'types' => $types,
            'search' => $search,
        ]);
    }

    public function create()
    {
        return view('inspection-item-types.form', [
            'itemType' => new InspectionItemType(['is_active' => true, 'sort_order' => 0]),
            'action' => route('inspection-item-types.store'),
            'method' => 'POST',
        ]);
    }

    public function store(ItemTypeRequest $request)
    {
        $data = $request->validated();
        $data['keywords'] = $this->normalizeKeywords($data['keywords'] ?? null);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        InspectionItemType::create($data);

        return redirect()->route('inspection-item-types.index')
            ->with('success', 'Jenis barang berhasil ditambahkan.');
    }

    public function edit(InspectionItemType $inspectionItemType)
    {
        return view('inspection-item-types.form', [
            'itemType' => $inspectionItemType,
            'action' => route('inspection-item-types.update', $inspectionItemType),
            'method' => 'PUT',
        ]);
    }

    public function update(ItemTypeRequest $request, InspectionItemType $inspectionItemType)
    {
        $data = $request->validated();
        $data['keywords'] = $this->normalizeKeywords($data['keywords'] ?? null);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        $inspectionItemType->update($data);

        return redirect()->route('inspection-item-types.index')
            ->with('success', 'Jenis barang berhasil diperbarui.');
    }

    public function destroy(InspectionItemType $inspectionItemType)
    {
        if ($inspectionItemType->templates()->exists()) {
            return redirect()->route('inspection-item-types.index')
                ->with('error', 'Jenis barang tidak dapat dihapus karena masih memiliki template pemeriksaan.');
        }

        $inspectionItemType->delete();

        return redirect()->route('inspection-item-types.index')
            ->with('success', 'Jenis barang berhasil dihapus.');
    }

    /**
     * Kata kunci disimpan sebagai array JSON; di form diisi satu baris per kata
     * kunci (atau dipisah koma) supaya mudah diketik petugas.
     *
     * @return array<int, string>
     */
    private function normalizeKeywords(?string $raw): array
    {
        $raw = (string) $raw;

        $parts = preg_split('/[\r\n,]+/', $raw) ?: [];

        return collect($parts)
            ->map(fn ($k) => mb_strtolower(trim((string) $k)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function perPage(Request $request): int
    {
        $requested = (int) $request->query('per_page', 15);

        return in_array($requested, [5, 10, 25, 50, 100], true) ? $requested : 15;
    }
}
