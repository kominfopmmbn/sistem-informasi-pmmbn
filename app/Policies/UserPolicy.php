<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Permission;

class UserPolicy
{
    /**
     * Mengubah/menghapus akun. Administrator sudah lolos lewat Gate::before;
     * selain itu, akun Administrator tidak boleh disentuh. Izin users.* tetap dicek di route.
     */
    public function manage(User $actor, User $target): bool
    {
        return ! $target->hasRole('Administrator');
    }

    /**
     * Mengganti email/password berarti bisa masuk sebagai akun itu, jadi semua izin target
     * harus juga dimiliki pelaku. Akun sendiri selalu lolos.
     */
    public function changeCredentials(User $actor, User $target): bool
    {
        return $this->manage($actor, $target)
            && $target->getAllPermissions()->every(fn (Permission $permission) => $actor->can($permission->name));
    }
}
