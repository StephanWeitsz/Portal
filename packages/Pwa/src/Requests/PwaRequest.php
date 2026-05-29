<?php

namespace Packages\Pwa\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PwaRequest extends FormRequest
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