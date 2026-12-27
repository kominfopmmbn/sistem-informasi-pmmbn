<?php

namespace App\Support;

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/** Mencegah pengguna memberikan hak yang tidak ia miliki sendiri (eskalasi hak akses). */
class PrivilegeGuard
{
    /** Peran boleh diberikan bila semua izinnya juga dimiliki pemberi; peran Administrator hanya oleh Administrator. */
    public static function canAssignRole(User $actor, Role $role): bool
    {
        if ($actor->hasRole('Administrator')) {
            return true;
        }

        return $role->name !== 'Administrator'
            && $role->permissions->every(fn (Permission $permission) => $actor->can($permission->name));
    }

    /**
     * @param  array<int, mixed>  $permissionIds
     * @param  array<int, int>  $alreadyGranted  izin yang sudah melekat pada peran, boleh dipertahankan
     */
    public static function canGrantPermissions(User $actor, array $permissionIds, array $alreadyGranted = []): bool
    {
        if ($actor->hasRole('Administrator')) {
            return true;
        }

        return Permission::query()
            ->whereIn('id', array_diff(array_map('intval', $permissionIds), $alreadyGranted))
            ->get()
            ->every(fn (Permission $permission) => $actor->can($permission->name));
    }
}
