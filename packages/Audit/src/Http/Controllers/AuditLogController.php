<?php

namespace Packages\Audit\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Packages\Audit\Contracts\AuditServiceContract;
use Spatie\Activitylog\Models\Activity;

class AuditLogController extends Controller
{
    public function index(Request $request, AuditServiceContract $audit): View
    {
        $filters = $request->validate([
            'log_name' => ['nullable', 'string', 'max:80'],
            'event' => ['nullable', 'string', 'max:80'],
            'search' => ['nullable', 'string', 'max:255'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'subject_type' => ['nullable', 'string', 'max:255'],
            'subject_id' => ['nullable', 'integer'],
            'causer_id' => ['nullable', 'integer'],
        ]);

        return view('audit::admin.audit.index', [
            'activities' => $audit->activity($filters),
            'audit' => $audit,
            'filters' => $filters,
            'logNames' => $audit->logNames(),
            'events' => $audit->events(),
        ]);
    }

    public function show(Activity $activity, AuditServiceContract $audit): View
    {
        $activity->load(['causer', 'subject']);

        $history = Activity::query()
            ->with(['causer', 'subject'])
            ->when($activity->subject_type && $activity->subject_id, function ($query) use ($activity): void {
                $query->where('subject_type', $activity->subject_type)
                    ->where('subject_id', $activity->subject_id);
            })
            ->latest()
            ->limit(25)
            ->get();

        return view('audit::admin.audit.show', [
            'activity' => $activity,
            'audit' => $audit,
            'history' => $history,
        ]);
    }
}
