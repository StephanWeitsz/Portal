<?php

namespace Packages\Core\Services;

abstract class BaseService
{
    protected function result(mixed $data = null, string $message = '', bool $success = true): ServiceResult
    {
        return new ServiceResult($success, $message, $data);
    }
}