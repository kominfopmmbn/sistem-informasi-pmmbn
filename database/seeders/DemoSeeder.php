<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Data contoh untuk pengembangan lokal. Jangan dijalankan di production. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ArticleSeeder::class,
            DocumentSeeder::class,
            ProgramSeeder::class,
        ]);
        User::factory(30)->create();
    }
}
