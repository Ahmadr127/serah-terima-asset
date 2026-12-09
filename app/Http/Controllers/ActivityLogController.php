<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\Integration\DbUserService;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function __construct(private readonly DbUserService $dbUsers) {}

    public function index(Request $request)
    {
        $query = ActivityLog::with(['causer', 'subject'])->latest('id');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('description', 'ilike', "%{$search}%")
                  ->orWhere('log_name', 'ilike', "%{$search}%")
                  ->orWhere('event', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('log_name')) {
            $query->where('log_name', $request->log_name);
        }

        if ($request->filled('event')) {
            $query->where('event', $request->event);
        }

        if ($request->filled('causer_id')) {
            $query->where('causer_id', $request->causer_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $perPage = in_array((int) $request->input('per_page', 10), [5, 10, 25, 50, 100]) ? (int) $request->input('per_page', 10) : 10;

        $logs = $query->paginate($perPage)->withQueryString();

        // Dropdown pelaku: label identitas diambil sekali dari db_user (hindari N+1).
        $users = $this->causerOptions();
        $logNames = ActivityLog::select('log_name')->distinct()->pluck('log_name');
        $events = ActivityLog::select('event')->distinct()->pluck('event');

        return view('activity-logs.index', compact('logs', 'users', 'logNames', 'events'));
    }

    /**
     * Opsi dropdown "pelaku" (causer) dengan label identitas dari db_user.
     *
     * Satu query ke db_user untuk seluruh user, lalu dipetakan ke profil akses
     * lokal. Bila db_user tidak tersedia, label jatuh ke username lokal.
     *
     * @return \Illuminate\Support\Collection<int, object>
     */
    private function causerOptions()
    {
        $profiles = User::orderBy('username')->get(['id', 'db_user_id', 'username']);

        $names = [];

        try {
            if ($this->dbUsers->isAvailable()) {
                $names = $this->dbUsers->allUsers()
                    ->mapWithKeys(fn ($row) => [(int) $row->id => (string) ($row->nama_lengkap ?? '')])
                    ->all();
            }
        } catch (\Throwable) {
            $names = [];
        }

        return $profiles->map(fn (User $u) => (object) [
            'id' => $u->id,
            'name' => $names[(int) $u->db_user_id] ?? $u->username,
        ]);
    }

    public function show(ActivityLog $activityLog)
    {
        $activityLog->load(['causer', 'subject']);

        return view('activity-logs.show', compact('activityLog'));
    }

    public function forSubject(Request $request, string $type, int $id)
    {
        // contoh: /activity-logs/subject/user/2  -> tampilkan log untuk user id 2
        $modelClass = match ($type) {
            'user' => \App\Models\User::class,
            'role' => \App\Models\Role::class,
            'organization-unit' => \App\Models\OrganizationUnit::class,
            default => abort(404, 'Unknown subject type')
        };

        $query = ActivityLog::where('subject_type', $modelClass)->where('subject_id', $id)->latest('id');
        $perPage = in_array((int) $request->input('per_page', 10), [5, 10, 25, 50, 100]) ? (int) $request->input('per_page', 10) : 10;
        $logs = $query->paginate($perPage)->withQueryString();
        $subject = $modelClass::findOrFail($id);

        return view('activity-logs.index', compact('logs', 'subject'));
    }
}
