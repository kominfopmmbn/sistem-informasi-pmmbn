<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Laravolt\Indonesia\Seeds\CitiesSeeder;
use Laravolt\Indonesia\Seeds\DistrictsSeeder;
use Laravolt\Indonesia\Seeds\ProvincesSeeder;
use Laravolt\Indonesia\Seeds\VillagesSeeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            CategorySeeder::class,
            ProvincesSeeder::class,
            CitiesSeeder::class,
            CollegeSeeder::class,
            DistrictsSeeder::class,
            VillagesSeeder::class,
            TagSeeder::class,
            AdminUserSeeder::class,
        ]);

        // Data contoh hanya untuk pengembangan lokal.
        if (app()->isLocal()) {
            $this->call(DemoSeeder::class);
        }
    }
}
