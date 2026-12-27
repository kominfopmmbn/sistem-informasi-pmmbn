<?php

namespace App\Http\Requests;

use App\Support\PrivilegeGuard;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Spatie\Permission\Models\Role;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('role_id') === '' || $this->input('role_id') === null) {
            $this->merge(['role_id' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role_id' => [
                'nullable',
                'integer',
                'exists:roles,id',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $role = Role::query()->find($value);
                    if ($role !== null && ! PrivilegeGuard::canAssignRole($this->user(), $role)) {
                        $fail('Anda tidak dapat memberikan peran dengan hak yang lebih tinggi dari hak Anda.');
                    }
                },
            ],
        ];
    }
}
