<?php

namespace Packages\Occupancy\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OccupancyRequest extends FormRequest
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