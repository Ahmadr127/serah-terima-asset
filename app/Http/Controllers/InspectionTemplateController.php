<?php

namespace App\Http\Controllers;

use App\Http\Requests\Inspection\TemplateRequest;
use App\Models\InspectionItemType;
use App\Models\InspectionTemplate;
use App\Models\InspectionTemplateItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Template pemeriksaan per jenis barang.
 *
 * Satu jenis barang boleh punya beberapa template; template aktif pertama yang
 * dipakai otomatis saat serah terima (lihat InspectionTemplateResolver).
 * Butir pemeriksaan (engsel, baterai, keyboard, ...) dikelola langsung di form
 * template agar satu submit menyimpan template + checklist sekaligus.
 */
class InspectionTemplateController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $itemTypeId = $request->input('item_type_id');

        $templates = InspectionTemplate::query()
            ->with('itemType')
            ->withCount(['items' => fn ($q) => $q->where('is_active', true)])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('code', 'ilike', "%{$search}%")
                        ->orWhere('name', 'ilike', "%{$search}%");
                });
            })
            ->when($itemTypeId !== null && $itemTypeId !== '', fn ($q) => $q->where('item_type_id', (int) $itemTypeId))
            ->orderBy('item_type_id')
            ->orderBy('name')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('inspection-templates.index', [
            'templates' => $templates,
            'itemTypes' => InspectionItemType::orderBy('sort_order')->orderBy('name')->get(),
            'search' => $search,
            'itemTypeId' => $itemTypeId,
        ]);
    }

    public function create(Request $request)
    {
        $template = new InspectionTemplate([
            'item_type_id' => $request->integer('item_type_id') ?: null,
            'is_active' => true,
        ]);

        return view('inspection-templates.form', [
            'template' => $template,
            'itemTypes' => InspectionItemType::orderBy('sort_order')->orderBy('name')->get(),
            'items' => collect([$this->blankItem(0)]),
            'action' => route('inspection-templates.store'),
            'method' => 'POST',
        ]);
    }

    public function store(TemplateRequest $request)
    {
        $data = $request->validated();

        $template = DB::transaction(function () use ($data, $request) {
            $template = InspectionTemplate::create([
                'item_type_id' => $data['item_type_id'],
                'code' => $data['code'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? false),
            ]);

            $this->syncItems($template, $request->input('items', []));

            return $template;
        });

        return redirect()->route('inspection-templates.edit', $template)
            ->with('success', 'Template pemeriksaan berhasil dibuat.');
    }

    public function edit(InspectionTemplate $inspectionTemplate)
    {
        $inspectionTemplate->load(['items', 'itemType']);

        return view('inspection-templates.form', [
            'template' => $inspectionTemplate,
            'itemTypes' => InspectionItemType::orderBy('sort_order')->orderBy('name')->get(),
            'items' => $inspectionTemplate->items->isEmpty()
                ? collect([$this->blankItem(0)])
                : $inspectionTemplate->items->values(),
            'action' => route('inspection-templates.update', $inspectionTemplate),
            'method' => 'PUT',
        ]);
    }

    public function update(TemplateRequest $request, InspectionTemplate $inspectionTemplate)
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $request, $inspectionTemplate) {
            $inspectionTemplate->update([
                'item_type_id' => $data['item_type_id'],
                'code' => $data['code'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? false),
            ]);

            $this->syncItems($inspectionTemplate, $request->input('items', []));
        });

        return redirect()->route('inspection-templates.edit', $inspectionTemplate)
            ->with('success', 'Template pemeriksaan berhasil diperbarui.');
    }

    public function destroy(InspectionTemplate $inspectionTemplate)
    {
        // Hasil pemeriksaan menyimpan salinan nama/kode butir, jadi aman dihapus.
        $inspectionTemplate->delete();

        return redirect()->route('inspection-templates.index')
            ->with('success', 'Template pemeriksaan berhasil dihapus.');
    }

    /**
     * Simpan butir template: baris dengan `id` di-update, baris baru dibuat,
     * baris yang dihapus di form ikut dihapus dari database.
     *
     * Urutan butir TIDAK diinput manual: mengikuti urutan baris di form.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function syncItems(InspectionTemplate $template, array $rows): void
    {
        $keepIds = [];
        $sort = 0;

        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));

            // Baris kosong (sisa baris tambahan di form) diabaikan.
            if ($name === '') {
                continue;
            }

            $sort += 10;

            $attributes = [
                'group_label' => $this->nullIfBlank($row['group_label'] ?? null),
                'name' => $name,
                'hint' => $this->nullIfBlank($row['hint'] ?? null),
                'is_active' => (bool) ($row['is_active'] ?? false),
                'sort_order' => $sort,
            ];

            $id = (int) ($row['id'] ?? 0);

            if ($id > 0) {
                $item = $template->items()->whereKey($id)->first();

                if ($item) {
                    $item->update($attributes);
                    $keepIds[] = $item->id;

                    continue;
                }
            }

            // `code` wajib unik per template; turunkan dari nama bila kosong.
            $attributes['code'] = $this->uniqueItemCode($template, (string) ($row['code'] ?? ''), $name);

            $item = $template->items()->create($attributes);
            $keepIds[] = $item->id;
        }

        // Hapus butir yang tidak lagi ada di form.
        $template->items()->whereNotIn('id', $keepIds)->delete();
    }

    private function uniqueItemCode(InspectionTemplate $template, string $code, string $name): string
    {
        $base = Str::slug($code !== '' ? $code : $name, '_');

        if ($base === '') {
            $base = 'item';
        }

        $base = Str::limit($base, 50, '');
        $candidate = $base;
        $i = 2;

        while ($template->items()->where('code', $candidate)->exists()) {
            $candidate = $base.'_'.$i;
            $i++;
        }

        return $candidate;
    }

    private function blankItem(int $index): InspectionTemplateItem
    {
        return new InspectionTemplateItem([
            'group_label' => null,
            'name' => '',
            'hint' => null,
            'is_active' => true,
            'sort_order' => $index * 10,
        ]);
    }

    private function nullIfBlank(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function perPage(Request $request): int
    {
        $requested = (int) $request->query('per_page', 15);

        return in_array($requested, [5, 10, 25, 50, 100], true) ? $requested : 15;
    }
}
