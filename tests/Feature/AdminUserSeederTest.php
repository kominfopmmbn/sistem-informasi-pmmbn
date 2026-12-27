<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['admin.seed' => ['name' => 'Admin', 'email' => 'admin@example.test', 'password' => null]]);
    }

    public function test_creates_administrator_from_config_and_keeps_existing_account(): void
    {
        config(['admin.seed.password' => 'password-panjang-1']);
        $this->seed(AdminUserSeeder::class);
        config(['admin.seed.password' => 'password-panjang-2']);
        $this->seed(AdminUserSeeder::class);

        $admin = User::query()->sole();
        $this->assertTrue($admin->hasRole('Administrator'));
        $this->assertTrue(Hash::check('password-panjang-1', $admin->password));
    }

    public function test_production_requires_password(): void
    {
        $this->app['env'] = 'production';
        $this->expectException(RuntimeException::class);

        // Dipanggil langsung: perintah db:seed meminta konfirmasi di production.
        (new AdminUserSeeder)->run();
    }

    public function test_short_password_is_rejected(): void
    {
        config(['admin.seed.password' => 'admin123']);
        $this->expectException(RuntimeException::class);

        (new AdminUserSeeder)->run();
    }
}
