<?php

namespace Packages\Posts\Services;

use App\Services\BaseService;
use Packages\Posts\Contracts\PostsServiceContract;

class PostsService extends BaseService implements PostsServiceContract
{
    public function moduleName(): string
    {
        return 'Posts';
    }
}