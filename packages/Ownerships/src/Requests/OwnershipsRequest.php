<?php

namespace Packages\Ownerships\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OwnershipsRequest extends FormRequest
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