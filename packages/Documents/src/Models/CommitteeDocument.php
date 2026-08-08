<?php

namespace Packages\Documents\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'category',
    'title',
    'description',
    'status',
    'storage_provider',
    'file_path',
    'mime_type',
    'file_size',
    'external_url',
    'external_document_id',
    'external_folder',
    'review_date',
    'published_at',
    'created_by_id',
    'updated_by_id',
])]
class CommitteeDocument extends Model
{
    use LogsActivity, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    public const PROVIDER_LOCAL = 'local';

    public const PROVIDER_GOOGLE_DRIVE = 'google_drive';

    public const PROVIDER_EXTERNAL_LINK = 'external_link';

    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_PUBLISHED => 'Published',
            self::STATUS_ARCHIVED => 'Archived',
        ];
    }

    public static function storageProviders(): array
    {
        return [
            self::PROVIDER_LOCAL => 'Portal file',
            self::PROVIDER_GOOGLE_DRIVE => 'Google document management',
            self::PROVIDER_EXTERNAL_LINK => 'External link',
        ];
    }

    public static function defaultCategories(): array
    {
        return [
            'Committee',
            'Conduct',
            'Finance',
            'Maintenance',
            'Security',
            'SOP',
            'Trustees',
        ];
    }

    protected function casts(): array
    {
        return [
            'review_date' => 'date',
            'published_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('documents')
            ->logOnly(['category', 'title', 'status', 'storage_provider', 'external_url', 'review_date'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "committee document {$event}");
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('title', 'like', "%{$term}%")
                ->orWhere('category', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")
                ->orWhere('external_document_id', 'like', "%{$term}%");
        });
    }

    public function scopeCategory(Builder $query, ?string $category): Builder
    {
        if (blank($category) || $category === 'all') {
            return $query;
        }

        return $query->where('category', $category);
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        if (blank($status) || $status === 'all') {
            return $query;
        }

        return $query->where('status', $status);
    }

    public function scopeStorageProvider(Builder $query, ?string $provider): Builder
    {
        if (blank($provider) || $provider === 'all') {
            return $query;
        }

        return $query->where('storage_provider', $provider);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }

    public function statusLabel(): string
    {
        return self::statuses()[$this->status] ?? str($this->status)->headline()->toString();
    }

    public function storageProviderLabel(): string
    {
        return self::storageProviders()[$this->storage_provider] ?? str($this->storage_provider)->headline()->toString();
    }

    public function accessUrl(): ?string
    {
        if ($this->external_url) {
            return $this->external_url;
        }

        if ($this->file_path) {
            return Storage::disk('public')->url($this->file_path);
        }

        return null;
    }
}
