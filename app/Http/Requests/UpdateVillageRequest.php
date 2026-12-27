<?php

namespace App\Http\Requests;

use App\Rules\VillageMeta;
use Illuminate\Foundation\Http\FormRequest;

class UpdateVillageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'district_code' => ['required', 'string', 'size:6', 'exists:districts,code'],
            'name' => ['required', 'string', 'max:255'],
            'meta' => ['nullable', 'bail', 'json', new VillageMeta],
        ];
    }

    protected function prepareForValidation(): void
    {
        $meta = $this->input('meta');
        if ($meta === '') {
            $this->merge(['meta' => null]);
        }
    }
}
