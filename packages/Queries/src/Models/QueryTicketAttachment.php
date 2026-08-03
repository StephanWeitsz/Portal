<?php

namespace Packages\Queries\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['query_ticket_id', 'uploaded_by_id', 'disk', 'path', 'original_name', 'mime_type', 'size'])]
class QueryTicketAttachment extends Model
{
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(QueryTicket::class, 'query_ticket_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_id');
    }

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }
}
