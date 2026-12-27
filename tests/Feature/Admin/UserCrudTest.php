<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    private function actingAsUser(): User
    {
        $this->administratorRole();

        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('Administrator');
        $this->actingAs($user);

        return $user;
    }

    private function administratorRole(): Role
    {
        return Role::firstOrCreate(
            ['name' => 'Administrator', 'guard_name' => 'web'],
        );
    }

    public function test_guest_is_redirected_from_users_index_to_admin_login(): void
    {
        $this->get(route('admin.users.index'))
            ->assertRedirect(route('admin.auth.login'));
    }

    public function test_guest_cannot_post_to_store_users(): void
    {
        $this->post(route('admin.users.store'), [])
            ->assertRedirect(route('admin.auth.login'));
    }

    public function test_index_forbidden_without_users_view_permission(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_index_shows_users_and_respects_query_filter_q(): void
    {
        $this->actingAsUser();
        User::factory()->create([
            'name' => 'Alpha Unique Name',
            'email' => 'alpha-unique@example.com',
        ]);
        User::factory()->create([
            'name' => 'Other Person',
            'email' => 'other@example.com',
        ]);

        $this->get(route('admin.users.index'))->assertOk()
            ->assertViewHas('users', fn ($paginator) => $paginator->total() === 3);

        $r = $this->get(route('admin.users.index', ['q' => 'alpha-unique']))->assertOk();
        $this->assertSame(1, $r->viewData('users')->total());
        $this->assertStringContainsString('alpha-unique@example.com', $r->getContent());
    }

    public function test_create_renders(): void
    {
        $this->actingAsUser();

        $this->get(route('admin.users.create'))->assertOk();
    }

    public function test_store_persists_user_assigns_role_and_flashes_success(): void
    {
        $this->actingAsUser();
        $role = $this->administratorRole();

        $this->post(route('admin.users.store'), [
            'name' => 'Pengguna Baru',
            'email' => 'baru@example.com',
            'password' => 'password-baru-8',
            'password_confirmation' => 'password-baru-8',
            'role_id' => (string) $role->id,
        ])->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'Pengguna berhasil ditambahkan.');

        $this->assertDatabaseHas('users', [
            'name' => 'Pengguna Baru',
            'email' => 'baru@example.com',
        ]);

        $user = User::query()->where('email', 'baru@example.com')->firstOrFail();
        $this->assertTrue($user->fresh()->hasRole('Administrator'));
    }

    public function test_store_validates_invalid_payload(): void
    {
        $this->actingAsUser();

        $this->post(route('admin.users.store'), [
            'name' => 'X',
            'email' => 'not-an-email',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->post(route('admin.users.store'), [
            'name' => 'Y',
            'email' => 'valid@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors(['password']);
    }

    public function test_edit_renders(): void
    {
        $this->actingAsUser();
        $target = User::factory()->create();

        $this->get(route('admin.users.edit', $target))->assertOk();
    }

    public function test_update_changes_attributes_and_role_and_flashes_success(): void
    {
        $this->actingAsUser();
        $role = $this->administratorRole();
        $target = User::factory()->create([
            'name' => 'Lama',
            'email' => 'lama@example.com',
        ]);

        $this->put(route('admin.users.update', $target), [
            'name' => 'Baru',
            'email' => 'baru-email@example.com',
            'role_id' => (string) $role->id,
        ])->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'Pengguna berhasil diperbarui.');

        $target->refresh();
        $this->assertSame('Baru', $target->name);
        $this->assertSame('baru-email@example.com', $target->email);
        $this->assertTrue($target->hasRole('Administrator'));
    }

    public function test_update_leaves_password_unchanged_when_blank(): void
    {
        $this->actingAsUser();
        $role = $this->administratorRole();
        $target = User::factory()->create([
            'password' => Hash::make('unchanged-secret'),
        ]);

        $this->put(route('admin.users.update', $target), [
            'name' => 'Nama Diubah',
            'email' => $target->email,
            'password' => '',
            'password_confirmation' => '',
            'role_id' => (string) $role->id,
        ])->assertRedirect(route('admin.users.index'));

        $this->assertTrue(Hash::check('unchanged-secret', $target->fresh()->password));
    }

    public function test_destroy_deletes_other_user(): void
    {
        $this->actingAsUser();
        $victim = User::factory()->create();

        $this->delete(route('admin.users.destroy', $victim))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'Pengguna berhasil dihapus.');

        $this->assertDatabaseMissing('users', ['id' => $victim->id]);
    }

    public function test_destroy_prevents_deleting_authenticated_user(): void
    {
        $actor = $this->actingAsUser();

        $this->delete(route('admin.users.destroy', $actor))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');

        $this->assertDatabaseHas('users', ['id' => $actor->id]);
    }

    /** Pengguna non-Administrator dengan izin tertentu lewat peran "Staf". */
    private function actingAsStaff(string ...$permissions): User
    {
        $role = Role::create(['name' => 'Staf', 'guard_name' => 'web']);
        $role->givePermissionTo($permissions);
        $user = User::factory()->create();
        $user->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    public function test_staff_cannot_create_administrator(): void
    {
        $this->actingAsStaff('users.create');

        $this->post(route('admin.users.store'), [
            'name' => 'Admin Gelap',
            'email' => 'gelap@example.com',
            'password' => 'password-baru-8',
            'password_confirmation' => 'password-baru-8',
            'role_id' => (string) $this->administratorRole()->id,
        ])->assertSessionHasErrors('role_id');

        $this->assertDatabaseMissing('users', ['email' => 'gelap@example.com']);
    }

    public function test_staff_cannot_promote_self(): void
    {
        $staff = $this->actingAsStaff('users.update');
        $stronger = Role::create(['name' => 'Lebih Kuat', 'guard_name' => 'web']);
        $stronger->givePermissionTo('roles.update');

        foreach ([$this->administratorRole(), $stronger] as $role) {
            $this->put(route('admin.users.update', $staff), [
                'name' => $staff->name,
                'email' => $staff->email,
                'role_id' => (string) $role->id,
            ])->assertSessionHasErrors('role_id');
        }

        $this->assertSame(['Staf'], $staff->fresh()->getRoleNames()->all());
    }

    public function test_staff_cannot_touch_administrator_account(): void
    {
        $this->actingAsStaff('users.view', 'users.update', 'users.delete');
        $admin = User::factory()->create(['password' => Hash::make('rahasia-admin')]);
        $admin->assignRole('Administrator');

        $this->get(route('admin.users.edit', $admin))->assertForbidden();
        $this->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'password' => 'password-baru-8',
            'password_confirmation' => 'password-baru-8',
        ])->assertForbidden();
        $this->delete(route('admin.users.destroy', $admin))->assertForbidden();

        $this->assertTrue(Hash::check('rahasia-admin', $admin->fresh()->password));
        $this->assertTrue($admin->fresh()->hasRole('Administrator'));
        $this->get(route('admin.users.index'))->assertOk()
            ->assertDontSee(route('admin.users.edit', $admin));
    }

    public function test_staff_can_update_regular_user_and_keep_their_role(): void
    {
        $this->actingAsStaff('users.update');
        $editor = Role::create(['name' => 'Editor', 'guard_name' => 'web']);
        $editor->givePermissionTo('articles.update');
        $target = User::factory()->create();
        $target->assignRole($editor);

        $this->get(route('admin.users.edit', $target))->assertOk()
            ->assertSee('Editor')->assertDontSee('Administrator</option>', false);
        $this->put(route('admin.users.update', $target), [
            'name' => 'Nama Editor',
            'email' => $target->email,
            'role_id' => (string) $editor->id,
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.users.index'));

        $this->assertSame('Nama Editor', $target->fresh()->name);
        $this->assertTrue($target->fresh()->hasRole('Editor'));
    }

    public function test_password_change_ends_sessions_and_remember_me_of_that_user(): void
    {
        $victim = User::factory()->create(['password' => 'password-lama']);
        $victim->assignRole('Administrator');
        $login = $this->post(route('admin.auth.login'), ['email' => $victim->email, 'password' => 'password-lama', 'remember' => '1']);
        $this->get(route('admin.users.index'))->assertOk();
        $session = session()->all();
        $token = $victim->fresh()->remember_token;

        $this->actingAsUser();
        $this->flushSession();
        $this->put(route('admin.users.update', $victim), [
            'name' => $victim->name, 'email' => $victim->email, 'role_id' => $this->administratorRole()->id,
            'password' => 'password-baru-123', 'password_confirmation' => 'password-baru-123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.users.index'));
        $this->assertNotSame($token, $victim->fresh()->remember_token);

        // Kembali sebagai peramban korban dengan sesi lamanya.
        auth()->forgetGuards();
        $this->flushSession();
        $this->withSession($session)->get(route('admin.users.index'))->assertRedirect(route('admin.auth.login'));
    }

    public function test_changing_own_password_keeps_current_session(): void
    {
        $user = User::factory()->create(['password' => 'password-lama']);
        $user->assignRole('Administrator');
        $this->post(route('admin.auth.login'), ['email' => $user->email, 'password' => 'password-lama']);

        $this->put(route('admin.users.update', $user), [
            'name' => $user->name, 'email' => $user->email, 'role_id' => $this->administratorRole()->id,
            'password' => 'password-baru-123', 'password_confirmation' => 'password-baru-123',
        ])->assertSessionHasNoErrors();

        auth()->forgetGuards();
        $this->get(route('admin.users.index'))->assertOk();
    }

    public function test_dashboard_rejects_session_from_before_password_change(): void
    {
        $user = User::factory()->create(['password' => 'password-lama']);
        $this->post(route('admin.auth.login'), ['email' => $user->email, 'password' => 'password-lama']);
        $this->get(route('admin.dashboard.index'))->assertOk();

        $user->fresh()->update(['password' => 'password-baru-123']);
        auth()->forgetGuards();

        $this->get(route('admin.dashboard.index'))->assertRedirect(route('admin.auth.login'));
    }

    public function test_every_admin_page_behind_login_checks_session_password(): void
    {
        foreach (app('router')->getRoutes() as $route) {
            $middleware = $route->gatherMiddleware();
            if (in_array('auth', $middleware, true) && $route->getName() !== 'admin.auth.logout') {
                $this->assertContains('auth.session', $middleware, (string) $route->getName());
            }
        }
    }

    public function test_staff_cannot_change_credentials_of_user_with_more_permissions(): void
    {
        $staff = $this->actingAsStaff('users.update');
        $target = User::factory()->create(['password' => 'password-lama']);
        $target->givePermissionTo('members.delete');
        $data = ['name' => 'Nama Baru', 'email' => $target->email];
        $password = ['password' => 'password-baru-8', 'password_confirmation' => 'password-baru-8'];

        $this->get(route('admin.users.edit', $target))->assertOk()->assertDontSee('name="password"', false);
        $this->put(route('admin.users.update', $target), $data + $password)->assertSessionHasErrors('password');
        $this->put(route('admin.users.update', $target), ['email' => 'rebut@example.com'] + $data)->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password-lama', $target->fresh()->password));

        $this->put(route('admin.users.update', $target), $data)->assertSessionHasNoErrors();
        $this->assertSame('Nama Baru', $target->fresh()->name);

        // Hak setara: boleh.
        $staff->givePermissionTo('members.delete');
        $this->put(route('admin.users.update', $target), $data + $password)->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('password-baru-8', $target->fresh()->password));
    }
}
