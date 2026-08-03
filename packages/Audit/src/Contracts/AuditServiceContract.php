<?php

namespace Packages\Audit\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\Activitylog\Models\Activity;

interface AuditServiceContract
{
    public function moduleName(): string;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function activity(array $filters = [], int $perPage = 25): LengthAwarePaginator;

    /**
     * @return array<string, string>
     */
    public function logNames(): array;

    /**
     * @return array<string, string>
     */
    public function events(): array;

    public function subjectLabel(Activity $activity): string;

    public function causerLabel(Activity $activity): string;
}
