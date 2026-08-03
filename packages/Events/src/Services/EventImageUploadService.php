<?php

namespace Packages\Events\Services;

use Illuminate\Http\UploadedFile;
use Packages\Events\Models\CommunityEvent;

class EventImageUploadService
{
    public function storeImages(CommunityEvent $event, array $images, int $uploadedById, string $disk = 'public'): void
    {
        foreach ($images as $index => $image) {
            if (! $image instanceof UploadedFile) {
                continue;
            }

            $path = $image->store('community/events/'.$event->getKey(), $disk);

            $event->images()->create([
                'uploaded_by_id' => $uploadedById,
                'disk' => $disk,
                'path' => $path,
                'original_name' => $image->getClientOriginalName(),
                'mime_type' => $image->getMimeType(),
                'size' => $image->getSize(),
                'sort_order' => $index,
            ]);
        }
    }
}
