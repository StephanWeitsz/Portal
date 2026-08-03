<?php

namespace Packages\Audit\Concerns;

use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

trait LogsAuditActivity
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        $logName = property_exists($this, 'auditLogName') ? $this->auditLogName : 'audit';
        $attributes = property_exists($this, 'auditLogAttributes') ? $this->auditLogAttributes : ['*'];
        $except = property_exists($this, 'auditLogExcept') ? $this->auditLogExcept : [
            'created_at',
            'updated_at',
            'deleted_at',
        ];

        return LogOptions::defaults()
            ->useLogName($logName)
            ->logOnly($attributes)
            ->logExcept($except)
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(
                fn (string $event): string => str(class_basename($this))->headline()->lower()->toString().' '.$event
            );
    }
}
