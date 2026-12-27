<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCollegeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $provinceCode = $this->input('province_code');

        return [
            'name' => ['required', 'string', 'max:255', 'unique:colleges,name'],
            'province_code' => ['required', 'string', 'size:2', 'exists:provinces,code'],
            'city_code' => [
                'required',
                'string',
                'size:4',
                filled($provinceCode)
                    ? Rule::exists('cities', 'code')->where('province_code', (string) $provinceCode)
                    : Rule::exists('cities', 'code')->where(static fn ($query) => $query->whereRaw('1 = 0')),
            ],
            'regional_leader_id' => ['required', 'integer', 'exists:regional_leaders,id,deleted_at,NULL'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'long' => ['required', 'numeric', 'between:-180,180'],
        ];
    }
}
