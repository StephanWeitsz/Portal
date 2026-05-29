<?php

namespace Packages\Households\Requests;

use Illuminate\Foundation\Http\FormRequest;

class HouseholdsRequest extends FormRequest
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