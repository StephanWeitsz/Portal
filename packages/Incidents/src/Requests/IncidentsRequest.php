<?php

namespace Packages\Incidents\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IncidentsRequest extends FormRequest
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