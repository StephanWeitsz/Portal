<?php

namespace Packages\Posts\Models;

use Illuminate\Database\Eloquent\Model;
use Packages\Audit\Concerns\LogsAuditActivity;

class CommunitySetting extends Model
{
    use LogsAuditActivity;


    protected string $auditLogName = 'moderation';

    protected array $auditLogAttributes = ['key', 'value'];

    protected $fillable = ['key', 'value'];

    protected $casts = ['value' => 'array'];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    public static function postingDisabled(): bool
    {
        return (bool) data_get(static::getValue('posting_disabled', false), 'enabled', false);
    }

    public static function maxActiveMarketplaceAds(): int
    {
        return (int) data_get(static::getValue('marketplace', ['max_active_ads' => 3]), 'max_active_ads', 3);
    }
}
