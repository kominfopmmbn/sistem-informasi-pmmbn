<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
        User::factory()->create(['email' => 'admin@example.test', 'password' => Hash::make('rahasia-benar')]);
    }

    public function test_valid_credentials_log_in(): void
    {
        $this->post(route('admin.auth.loginPost'), ['email' => 'admin@example.test', 'password' => 'rahasia-benar'])
            ->assertRedirect(route('admin.dashboard.index'));
        $this->assertAuthenticated();
    }

    public function test_login_page_renders_without_template_leftovers(): void
    {
        $this->get(route('admin.auth.login'))->assertOk()
            ->assertSee('Masuk ke panel admin')
            ->assertDontSee('auth-register-cover.html')
            ->assertDontSee('auth-forgot-password-cover.html');
    }

    public function test_wrong_password_keeps_email_but_not_password(): void
    {
        $this->post(route('admin.auth.loginPost'), ['email' => 'admin@example.test', 'password' => 'salah'])
            ->assertRedirect(route('admin.auth.login'))
            ->assertSessionHas('error', 'Email atau password salah.')
            ->assertSessionHasInput('email', 'admin@example.test')
            ->assertSessionMissing('_old_input.password');
        $this->assertGuest();
    }

    public function test_empty_form_shows_indonesian_messages(): void
    {
        $this->post(route('admin.auth.loginPost'), [])
            ->assertSessionHasErrors(['email' => 'Email wajib diisi.', 'password' => 'Password wajib diisi.']);
    }

    public function test_repeated_failures_are_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.auth.loginPost'), ['email' => 'admin@example.test', 'password' => 'salah']);
        }

        // Password benar pun ditolak selama masa tunggu.
        $this->post(route('admin.auth.loginPost'), ['email' => 'admin@example.test', 'password' => 'rahasia-benar'])
            ->assertRedirect(route('admin.auth.login'))
            ->assertSessionHas('error', 'Terlalu banyak percobaan masuk. Coba lagi dalam satu menit.');
        $this->assertGuest();
    }
}
