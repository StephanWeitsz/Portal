<?php

namespace Packages\Posts\Services;

use Packages\Posts\Models\CommunityPost;
use Illuminate\Http\UploadedFile;

class CommunityImageUploadService
{
    public function storeImages(CommunityPost $post, array $images, string $disk = 'public'): void
    {
        foreach ($images as $index => $image) {
            if (! $image instanceof UploadedFile) {
                continue;
            }

            $path = $image->store('community/posts/'.$post->getKey(), $disk);

            $post->images()->create([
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
