<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/** Membuat akun Administrator pertama dari config/admin.php. Akun yang sudah ada tidak diubah. */
class AdminUserSeeder extends Seeder
{
    public const int MIN_PASSWORD_LENGTH = 12;

    public function run(): void
    {
        $email = Str::lower((string) config('admin.seed.email'));

        if (User::query()->where('email', $email)->exists()) {
            return;
        }

        $password = (string) config('admin.seed.password');

        if ($password === '') {
            if (app()->isProduction()) {
                throw new RuntimeException('Isi ADMIN_PASSWORD di .env sebelum menjalankan seeder di production.');
            }

            $password = Str::password(20, symbols: false);
            $this->command?->warn("Akun Administrator dibuat: {$email} / {$password}");
        }

        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            throw new RuntimeException('ADMIN_PASSWORD minimal '.self::MIN_PASSWORD_LENGTH.' karakter.');
        }

        User::query()->create([
            'name' => config('admin.seed.name'),
            'email' => $email,
            'password' => $password,
        ])->assignRole('Administrator');
    }
}
