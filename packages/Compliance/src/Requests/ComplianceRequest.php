<?php

namespace Packages\Compliance\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ComplianceRequest extends FormRequest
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