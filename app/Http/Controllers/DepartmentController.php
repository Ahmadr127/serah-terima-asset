<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Master departemen lokal.
 *
 * Departemen adalah data milik client (sumber nama dari SSO saat sync, tapi
 * bisa dilengkapi/dirapikan admin lokal). Tidak disinkronkan balik ke SSO.
 */
class DepartmentController extends Controller
{
    public function __construct(protected ActivityLogService $activityLogger) {}

    public function index(Request $request)
    {
        $query = Department::query()->withCount('users');

        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'ilike', "%{$s}%")
                    ->orWhere('code', 'ilike', "%{$s}%");
            });
        }

        if ($request->filled('is_active') && $request->is_active !== '') {
            $query->where('is_active', (bool) $request->is_active);
        }

        $perPage = (int) $request->input('per_page', 10);
        $perPage = in_array($perPage, [5, 10, 25, 50, 100], true) ? $perPage : 10;

        $departments = $query->orderBy('name')->paginate($perPage)->withQueryString();

        return view('departments.index', [
            'departments' => $departments,
            'search' => (string) $request->query('search', ''),
            'isActive' => (string) $request->query('is_active', ''),
        ]);
    }

    public function create()
    {
        return view('departments.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:50', 'unique:departments,code'],
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['code'] = filled($data['code'] ?? null) ? strtoupper(trim((string) $data['code'])) : null;
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        $department = Department::create($data);

        $this->activityLogger->log(
            $department,
            'created',
            ['attributes' => $department->fresh()->toArray()],
            "Departemen {$department->name} dibuat"
        );

        return redirect()->route('departments.index')->with('success', 'Departemen berhasil dibuat.');
    }

    public function edit(Department $department)
    {
        $department->loadCount('users');

        return view('departments.edit', compact('department'));
    }

    public function update(Request $request, Department $department)
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:50', Rule::unique('departments', 'code')->ignore($department->id)],
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['code'] = filled($data['code'] ?? null) ? strtoupper(trim((string) $data['code'])) : null;
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        $old = $department->toArray();
        $department->update($data);

        $this->activityLogger->logUpdated($department, $old, $department->fresh()->toArray());

        return redirect()->route('departments.index')->with('success', 'Departemen berhasil diperbarui.');
    }

    public function destroy(Department $department)
    {
        if ($department->users()->exists()) {
            return redirect()->route('departments.index')
                ->with('error', 'Departemen tidak bisa dihapus karena masih dipakai pengguna.');
        }

        $department->delete();

        $this->activityLogger->logDeleted($department, "Departemen {$department->name} dihapus");

        return redirect()->route('departments.index')->with('success', 'Departemen berhasil dihapus.');
    }
}
