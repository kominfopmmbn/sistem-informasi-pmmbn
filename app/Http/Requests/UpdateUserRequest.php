<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\PrivilegeGuard;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UpdateUserRequest extends FormRequest
{
    /** Akun Administrator hanya boleh diubah oleh Administrator. */
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('user'));
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('password') && $this->string('password')->toString() === '') {
            $this->merge(['password' => null]);
        }
    }

    public function rules(): array
    {
        /** @var User $user */
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->getKey())],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role_id' => [
                'nullable',
                'integer',
                'exists:roles,id',
                function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                    $role = Role::query()->find($value);
                    if ($role !== null && $user->hasRole($role)) {
                        return; // peran tidak berubah
                    }
                    if ($role !== null && ! PrivilegeGuard::canAssignRole($this->user(), $role)) {
                        $fail('Anda tidak dapat memberikan peran dengan hak yang lebih tinggi dari hak Anda.');
                    }
                },
            ],
        ];
    }
}
