<?php

namespace Packages\Audit\Services;

use Packages\Core\Services\BaseService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Packages\Audit\Contracts\AuditServiceContract;
use Spatie\Activitylog\Models\Activity;

class AuditService extends BaseService implements AuditServiceContract
{
    public function moduleName(): string
    {
        return 'Audit';
    }

    public function activity(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        return Activity::query()
            ->with(['causer', 'subject'])
            ->when($filters['log_name'] ?? null, fn (Builder $query, string $logName): Builder => $query->where('log_name', $logName))
            ->when($filters['event'] ?? null, fn (Builder $query, string $event): Builder => $query->where('event', $event))
            ->when($filters['subject_type'] ?? null, fn (Builder $query, string $subjectType): Builder => $query->where('subject_type', $subjectType))
            ->when($filters['subject_id'] ?? null, fn (Builder $query, string $subjectId): Builder => $query->where('subject_id', $subjectId))
            ->when($filters['causer_id'] ?? null, fn (Builder $query, string $causerId): Builder => $query->where('causer_id', $causerId))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from): Builder => $query->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to): Builder => $query->where('created_at', '<=', Carbon::parse($to)->endOfDay()))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): Builder {
                return $query->where(function (Builder $query) use ($search): void {
                    $query->where('description', 'like', "%{$search}%")
                        ->orWhere('properties', 'like', "%{$search}%")
                        ->orWhere('attribute_changes', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function logNames(): array
    {
        return [
            'finance' => 'Finance',
            'approvals' => 'Approvals',
            'moderation' => 'Moderation',
            'roles' => 'Role changes',
            'ownership' => 'Ownership',
            'rules' => 'Rule changes',
            'compliance' => 'Compliance',
            'vehicles' => 'Vehicles',
            'queries' => 'Queries',
            'events' => 'Events',
            'audit' => 'Audit',
        ];
    }

    public function events(): array
    {
        return [
            'created' => 'Created',
            'updated' => 'Updated',
            'deleted' => 'Deleted',
        ];
    }

    public function subjectLabel(Activity $activity): string
    {
        return $this->modelLabel($activity->subject_type, $activity->subject_id, $activity->subject);
    }

    public function causerLabel(Activity $activity): string
    {
        return $this->modelLabel($activity->causer_type, $activity->causer_id, $activity->causer);
    }

    private function modelLabel(?string $type, mixed $id, mixed $model): string
    {
        if (! $type || ! $id) {
            return 'System';
        }

        $name = data_get($model, 'name')
            ?? data_get($model, 'title')
            ?? data_get($model, 'reference')
            ?? data_get($model, 'account_number')
            ?? data_get($model, 'property_number');

        $label = str(class_basename($type))->headline()->toString();

        return filled($name) ? "{$label}: {$name}" : "{$label} #{$id}";
    }
}
