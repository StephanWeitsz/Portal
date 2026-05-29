<?php

namespace Packages\Queries\Requests;

use Illuminate\Foundation\Http\FormRequest;

class QueriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }
}