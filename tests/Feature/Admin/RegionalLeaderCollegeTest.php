<?php

namespace Tests\Feature\Admin;

use App\Models\College;
use App\Models\RegionalLeader;
use App\Models\User;
use App\Support\MemberStatistics;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegionalLeaderCollegeTest extends TestCase
{
    use RefreshDatabase;

    private RegionalLeader $madura;

    private RegionalLeader $jatim;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);

        $this->madura = RegionalLeader::query()->create(['code' => 'PW-MDR', 'name' => 'PW Madura']);
        $this->jatim = RegionalLeader::query()->create(['code' => 'PW-JTM', 'name' => 'PW Jawa Timur']);
    }

    /** @param list<string> $permissions */
    private function actingWith(array $permissions = ['regional-leaders.update', 'colleges.update']): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $user->givePermissionTo($permissions);
        $this->actingAs($user);
    }

    private function college(string $name, ?RegionalLeader $leader = null): College
    {
        return College::query()->create([
            'name' => $name,
            'province_code' => '35',
            'city_code' => '3578',
            'lat' => 0,
            'long' => 0,
            'regional_leader_id' => $leader?->id,
        ]);
    }

    /**
     * @param  array<int|string, mixed>  $attach
     * @param  list<int>  $detach
     */
    private function save(array $attach = [], array $detach = []): TestResponse
    {
        return $this->from(route('admin.regional-leaders.colleges.edit', $this->madura))
            ->put(route('admin.regional-leaders.colleges.update', $this->madura), [
                'changes' => json_encode(['attach' => (object) $attach, 'detach' => $detach]),
            ]);
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.regional-leaders.colleges.edit', $this->madura))->assertRedirect(route('admin.auth.login'));
        $this->save()->assertRedirect(route('admin.auth.login'));
    }

    #[DataProvider('singlePermissions')]
    public function test_both_permissions_are_required(string $permission): void
    {
        $college = $this->college('Kampus A');
        $this->actingWith([$permission, 'regional-leaders.view']);

        $this->get(route('admin.regional-leaders.colleges.edit', $this->madura))->assertForbidden();
        $this->save(attach: [$college->id => 0])->assertForbidden();
        $this->get(route('admin.regional-leaders.index'))->assertOk()->assertDontSee('Kelola kampus');

        $this->assertNull($college->refresh()->regional_leader_id);
    }

    /** @return array<string, array{string}> */
    public static function singlePermissions(): array
    {
        return ['hanya PW' => ['regional-leaders.update'], 'hanya kampus' => ['colleges.update']];
    }

    public function test_index_shows_college_count_and_manage_link(): void
    {
        $this->college('Kampus A', $this->madura);
        $this->actingWith(['regional-leaders.view', 'regional-leaders.update', 'colleges.update']);

        $this->get(route('admin.regional-leaders.index'))->assertOk()
            ->assertSee('1 kampus')
            ->assertSee(route('admin.regional-leaders.colleges.edit', $this->madura), false);
    }

    public function test_edit_renders_colleges(): void
    {
        $this->college('Kampus A', $this->madura);
        $this->actingWith();

        $this->get(route('admin.regional-leaders.colleges.edit', $this->madura))->assertOk()
            ->assertSee('Kampus di PW Madura')->assertSee('Kampus A');
    }

    public function test_edit_lists_own_colleges_first_then_alphabetically(): void
    {
        $this->college('Kampus C');
        $this->college('Kampus A', $this->jatim);
        $this->college('Kampus D', $this->madura);
        $this->college('Kampus B', $this->madura);
        $this->actingWith();

        $names = $this->get(route('admin.regional-leaders.colleges.edit', $this->madura))->viewData('colleges')->pluck('name');

        $this->assertSame(['Kampus B', 'Kampus D', 'Kampus A', 'Kampus C'], $names->all());
    }

    public function test_update_adds_moves_and_removes_colleges(): void
    {
        $free = $this->college('Belum Ada');
        $other = $this->college('Milik Jatim', $this->jatim);
        $own = $this->college('Milik Madura', $this->madura);
        $untouched = $this->college('Tetap Jatim', $this->jatim);
        $this->actingWith();

        $this->save(attach: [$free->id => 0, $other->id => $this->jatim->id], detach: [$own->id])
            ->assertRedirect(route('admin.regional-leaders.colleges.edit', $this->madura))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame($this->madura->id, $free->refresh()->regional_leader_id);
        $this->assertSame($this->madura->id, $other->refresh()->regional_leader_id);
        $this->assertNull($own->refresh()->regional_leader_id);
        $this->assertSame($this->jatim->id, $untouched->refresh()->regional_leader_id);
    }

    public function test_update_is_refused_when_college_changed_since_page_was_opened(): void
    {
        $free = $this->college('Kampus Bebas');
        $changed = $this->college('Kampus Rebutan', $this->jatim);
        $own = $this->college('Milik Madura', $this->madura);
        $this->actingWith();

        // Admin melihat "Kampus Rebutan" belum punya PW, padahal sudah masuk PW Jawa Timur.
        $this->save(attach: [$free->id => 0, $changed->id => 0], detach: [$own->id])
            ->assertRedirect(route('admin.regional-leaders.colleges.edit', $this->madura))
            ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Kampus Rebutan (sekarang PW Jawa Timur)'));

        $this->assertNull($free->refresh()->regional_leader_id);
        $this->assertSame($this->jatim->id, $changed->refresh()->regional_leader_id);
        $this->assertSame($this->madura->id, $own->refresh()->regional_leader_id);

        // Pilihan admin tetap terpasang saat halaman dibuka lagi.
        $checked = $this->get(route('admin.regional-leaders.colleges.edit', $this->madura))
            ->viewData('colleges')->pluck('is_checked', 'name');
        $this->assertTrue($checked['Kampus Bebas']);
        $this->assertTrue($checked['Kampus Rebutan']);
        $this->assertFalse($checked['Milik Madura']);
    }

    public function test_detach_leaves_college_that_moved_to_another_leader(): void
    {
        $college = $this->college('Sudah Pindah', $this->jatim);
        $this->actingWith();

        $this->save(detach: [$college->id])->assertSessionHas('success');

        $this->assertSame($this->jatim->id, $college->refresh()->regional_leader_id);
    }

    public function test_college_of_deleted_leader_can_be_added(): void
    {
        $college = $this->college('PW Terhapus', $this->jatim);
        $this->jatim->delete();
        $this->actingWith();

        $this->save(attach: [$college->id => $this->jatim->id])->assertSessionHas('success');

        $this->assertSame($this->madura->id, $college->refresh()->regional_leader_id);
    }

    public function test_invalid_changes_are_rejected(): void
    {
        $college = $this->college('Kampus A');
        $this->actingWith();

        $this->save()->assertSessionHasErrors('changes');
        $this->save(attach: [999999 => 0])->assertSessionHasErrors('changes');
        $this->save(attach: [$college->id.'abc' => 0])->assertSessionHasErrors('changes');
        $this->save(attach: [$college->id => 0], detach: [$college->id])->assertSessionHasErrors('changes');
        $this->put(route('admin.regional-leaders.colleges.update', $this->madura), ['changes' => 'bukan json'])
            ->assertSessionHasErrors('changes');

        $this->assertNull($college->refresh()->regional_leader_id);
    }

    public function test_update_refreshes_statistics_cache(): void
    {
        $college = $this->college('Kampus A');
        $this->actingWith();
        $this->assertSame(0, MemberStatistics::data()['wilayah'][0]['jumlahWilayah']);

        $this->save(attach: [$college->id => 0]);

        $this->assertSame(1, MemberStatistics::data()['wilayah'][0]['jumlahWilayah']);
    }
}
