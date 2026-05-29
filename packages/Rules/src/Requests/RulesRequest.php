<?php

namespace Packages\Rules\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RulesRequest extends FormRequest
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