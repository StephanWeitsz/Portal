<?php

namespace Packages\Compliance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'compliance_case_id',
    'uploaded_by_id',
    'disk',
    'path',
    'original_name',
    'mime_type',
    'size',
    'category',
])]
class ComplianceCaseAttachment extends Model
{
    public const CATEGORY_EVIDENCE = 'evidence';

    public const CATEGORY_NOTICE = 'notice';

    public function complianceCase(): BelongsTo
    {
        return $this->belongsTo(ComplianceCase::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_id');
    }

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }
}
