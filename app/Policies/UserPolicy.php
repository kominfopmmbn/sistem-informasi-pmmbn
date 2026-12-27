<?php

namespace App\Policies;

use App\Models\User;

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
}
