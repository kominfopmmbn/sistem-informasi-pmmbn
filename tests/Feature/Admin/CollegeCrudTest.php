<?php

namespace Tests\Feature\Admin;

use App\Models\College;
use App\Models\Member;
use App\Models\RegionalLeader;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravolt\Indonesia\Models\City;
use Laravolt\Indonesia\Models\Province;
use Laravolt\Indonesia\Seeds\CitiesSeeder;
use Laravolt\Indonesia\Seeds\ProvincesSeeder;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CollegeCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(ProvincesSeeder::class);
        $this->seed(CitiesSeeder::class);
    }

    private function actingAsAdministrator(): User
    {
        Role::firstOrCreate(
            ['name' => 'Administrator', 'guard_name' => 'web'],
        );

        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('Administrator');
        $this->actingAs($user);

        return $user;
    }

    /** @return array{province: Province, city: City} */
    private function sampleProvinceAndCity(): array
    {
        $province = Province::query()->orderBy('id')->firstOrFail();
        $city = City::query()
            ->where('province_code', $province->code)
            ->orderBy('id')
            ->firstOrFail();

        return ['province' => $province, 'city' => $city];
    }

    private function makeRegionalLeader(): RegionalLeader
    {
        return RegionalLeader::query()->firstOrCreate(['code' => 'PW01'], ['name' => 'PW Tes']);
    }

    private function makeRegionalLeaderId(): int
    {
        return $this->makeRegionalLeader()->id;
    }

    /** @return array{lat: float, long: float} */
    private function sampleCoordinates(): array
    {
        return ['lat' => -6.3612, 'long' => 106.8268];
    }

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function sampleCollegeAttributes(array $loc, array $overrides = []): array
    {
        return array_merge([
            'province_code' => $loc['province']->code,
            'city_code' => $loc['city']->code,
            ...$this->sampleCoordinates(),
        ], $overrides);
    }

    public function test_guest_is_redirected_from_colleges_index_to_admin_login(): void
    {
        $this->get(route('admin.colleges.index'))
            ->assertRedirect(route('admin.auth.login'));
    }

    public function test_guest_cannot_post_to_store_colleges(): void
    {
        $this->post(route('admin.colleges.store'), [])
            ->assertRedirect(route('admin.auth.login'));
    }

    public function test_index_forbidden_without_colleges_view_permission(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('admin.colleges.index'))->assertForbidden();
    }

    public function test_index_shows_colleges(): void
    {
        $this->actingAsAdministrator();
        $loc = $this->sampleProvinceAndCity();

        College::query()->create($this->sampleCollegeAttributes($loc, [
            'name' => 'Universitas Tes',
        ]));

        $this->get(route('admin.colleges.index'))->assertOk()
            ->assertSee('Universitas Tes', false);
    }

    public function test_index_filters_by_q_province_and_city(): void
    {
        $this->actingAsAdministrator();
        $loc = $this->sampleProvinceAndCity();
        $province = $loc['province'];
        $city = $loc['city'];

        College::query()->create($this->sampleCollegeAttributes($loc, [
            'name' => 'Universitas FilterXYZ',
        ]));

        $otherProvince = Province::query()->where('id', '!=', $province->getKey())->orderBy('id')->firstOrFail();
        $cityOtherInSameProvince = City::query()
            ->where('province_code', $province->code)
            ->where('id', '!=', $city->getKey())
            ->orderBy('id')
            ->first();

        $this->get(route('admin.colleges.index', ['q' => 'FilterXYZ']))
            ->assertOk()
            ->assertSee('Universitas FilterXYZ', false);

        $this->get(route('admin.colleges.index', ['q' => 'tidak-ada-xyz']))
            ->assertOk()
            ->assertDontSee('Universitas FilterXYZ', false);

        $this->get(route('admin.colleges.index', ['province_code' => $otherProvince->code]))
            ->assertOk()
            ->assertDontSee('Universitas FilterXYZ', false);

        $this->get(route('admin.colleges.index', ['province_code' => $province->code]))
            ->assertOk()
            ->assertSee('Universitas FilterXYZ', false);

        if ($cityOtherInSameProvince !== null) {
            $this->get(route('admin.colleges.index', [
                'province_code' => $province->code,
                'city_code' => $cityOtherInSameProvince->code,
            ]))->assertOk()
                ->assertDontSee('Universitas FilterXYZ', false);
        }

        $this->get(route('admin.colleges.index', [
            'province_code' => $province->code,
            'city_code' => $city->code,
        ]))->assertOk()
            ->assertSee('Universitas FilterXYZ', false);
    }

    public function test_create_renders(): void
    {
        $this->actingAsAdministrator();

        $this->get(route('admin.colleges.create'))->assertOk();
    }

    public function test_store_persists_college(): void
    {
        $this->actingAsAdministrator();
        $loc = $this->sampleProvinceAndCity();

        $coords = $this->sampleCoordinates();

        $this->post(route('admin.colleges.store'), [
            'name' => 'Universitas Contoh',
            'province_code' => $loc['province']->code,
            'city_code' => $loc['city']->code,
            'regional_leader_id' => $this->makeRegionalLeaderId(),
            'lat' => $coords['lat'],
            'long' => $coords['long'],
        ])->assertRedirect(route('admin.colleges.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('colleges', [
            'name' => 'Universitas Contoh',
            'province_code' => $loc['province']->code,
            'city_code' => $loc['city']->code,
            'regional_leader_id' => $this->makeRegionalLeaderId(),
            'lat' => $coords['lat'],
            'long' => $coords['long'],
        ]);
    }

    public function test_store_validates_invalid_payload(): void
    {
        $this->actingAsAdministrator();

        $this->post(route('admin.colleges.store'), [
            'name' => '',
            'province_code' => '',
            'city_code' => '',
            'lat' => '',
            'long' => '',
        ])->assertSessionHasErrors(['name', 'province_code', 'city_code', 'lat', 'long']);
    }

    public function test_store_rejects_duplicate_name(): void
    {
        $this->actingAsAdministrator();
        $loc = $this->sampleProvinceAndCity();

        College::query()->create($this->sampleCollegeAttributes($loc, [
            'name' => 'Sudah Ada',
        ]));

        $coords = $this->sampleCoordinates();

        $this->post(route('admin.colleges.store'), [
            'name' => 'Sudah Ada',
            'province_code' => $loc['province']->code,
            'city_code' => $loc['city']->code,
            'regional_leader_id' => $this->makeRegionalLeaderId(),
            'lat' => $coords['lat'],
            'long' => $coords['long'],
        ])->assertSessionHasErrors(['name']);
    }

    public function test_store_rejects_city_not_in_province(): void
    {
        $this->actingAsAdministrator();
        $p1 = Province::query()->orderBy('id')->firstOrFail();
        $p2 = Province::query()->where('id', '!=', $p1->getKey())->orderBy('id')->firstOrFail();
        $cityInP2 = City::query()
            ->where('province_code', $p2->code)
            ->orderBy('id')
            ->firstOrFail();

        $coords = $this->sampleCoordinates();

        $this->post(route('admin.colleges.store'), [
            'name' => 'Salah Provinsi',
            'province_code' => $p1->code,
            'city_code' => $cityInP2->code,
            'regional_leader_id' => $this->makeRegionalLeaderId(),
            'lat' => $coords['lat'],
            'long' => $coords['long'],
        ])->assertSessionHasErrors(['city_code']);
    }

    public function test_edit_renders(): void
    {
        $this->actingAsAdministrator();
        $loc = $this->sampleProvinceAndCity();
        $college = College::query()->create($this->sampleCollegeAttributes($loc, [
            'name' => 'Edit Tes',
        ]));

        $this->get(route('admin.colleges.edit', $college))->assertOk()
            ->assertSee('Edit Tes', false);
    }

    public function test_update_changes_college(): void
    {
        $this->actingAsAdministrator();
        $loc = $this->sampleProvinceAndCity();
        $college = College::query()->create($this->sampleCollegeAttributes($loc, [
            'name' => 'Lama',
        ]));

        $this->put(route('admin.colleges.update', $college), [
            'name' => 'Baru',
            'province_code' => $loc['province']->code,
            'city_code' => $loc['city']->code,
            'regional_leader_id' => $this->makeRegionalLeaderId(),
            'lat' => -7.2804,
            'long' => 112.7965,
        ])->assertRedirect(route('admin.colleges.index'))
            ->assertSessionHas('success');

        $college->refresh();
        $this->assertSame('Baru', $college->name);
        $this->assertSame(-7.2804, $college->lat);
        $this->assertSame(112.7965, $college->long);
    }

    public function test_update_rejects_duplicate_name_from_other_row(): void
    {
        $this->actingAsAdministrator();
        $loc = $this->sampleProvinceAndCity();

        College::query()->create($this->sampleCollegeAttributes($loc, [
            'name' => 'Pertama',
        ]));

        $second = College::query()->create($this->sampleCollegeAttributes($loc, [
            'name' => 'Kedua',
        ]));

        $coords = $this->sampleCoordinates();

        $this->put(route('admin.colleges.update', $second), [
            'name' => 'Pertama',
            'province_code' => $loc['province']->code,
            'city_code' => $loc['city']->code,
            'regional_leader_id' => $this->makeRegionalLeaderId(),
            'lat' => $coords['lat'],
            'long' => $coords['long'],
        ])->assertSessionHasErrors(['name']);
    }

    public function test_destroy_deletes_college(): void
    {
        $this->actingAsAdministrator();
        $loc = $this->sampleProvinceAndCity();
        $college = College::query()->create($this->sampleCollegeAttributes($loc, [
            'name' => 'Hapus Saya',
        ]));

        $this->delete(route('admin.colleges.destroy', $college))
            ->assertRedirect(route('admin.colleges.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('colleges', ['id' => $college->id]);
    }

    public function test_store_persists_regional_leader_id(): void
    {
        $this->actingAsAdministrator();
        $loc = $this->sampleProvinceAndCity();
        $pw = $this->makeRegionalLeader();

        $this->post(route('admin.colleges.store'), $this->sampleCollegeAttributes($loc, [
            'name' => 'Kampus Ber-PW',
            'regional_leader_id' => $pw->id,
        ]))->assertRedirect(route('admin.colleges.index'));

        $this->assertDatabaseHas('colleges', ['name' => 'Kampus Ber-PW', 'regional_leader_id' => $pw->id]);
    }

    public function test_store_requires_regional_leader_id(): void
    {
        $this->actingAsAdministrator();
        $loc = $this->sampleProvinceAndCity();

        $this->post(route('admin.colleges.store'), $this->sampleCollegeAttributes($loc, [
            'name' => 'Tanpa PW',
        ]))->assertSessionHasErrors(['regional_leader_id']);
    }

    public function test_update_rejects_unknown_regional_leader_id(): void
    {
        $this->actingAsAdministrator();
        $loc = $this->sampleProvinceAndCity();
        $college = College::query()->create($this->sampleCollegeAttributes($loc, ['name' => 'Kampus X']));

        $this->put(route('admin.colleges.update', $college), $this->sampleCollegeAttributes($loc, [
            'name' => 'Kampus X',
            'regional_leader_id' => 999999,
        ]))->assertSessionHasErrors(['regional_leader_id']);
    }

    public function test_destroy_refused_when_college_has_members(): void
    {
        $this->actingAsAdministrator();
        $loc = $this->sampleProvinceAndCity();
        $college = College::query()->create($this->sampleCollegeAttributes(loc: $loc, overrides: [
            'name' => 'Masih Dipakai',
        ]));
        Member::query()->create(['full_name' => 'Anggota Kampus', 'college_id' => $college->id]);

        $this->delete(route('admin.colleges.destroy', $college))
            ->assertRedirect(route('admin.colleges.index'))
            ->assertSessionHas('error', 'Perguruan tinggi tidak bisa dihapus karena masih dipakai 1 anggota.');

        $this->assertDatabaseHas('colleges', ['id' => $college->id]);
    }

    public function test_index_filters_colleges_without_regional_leader(): void
    {
        $this->actingAsAdministrator();
        $loc = $this->sampleProvinceAndCity();
        $deletedLeader = RegionalLeader::query()->create(['code' => 'PWDEL', 'name' => 'PW Dihapus']);

        College::query()->create($this->sampleCollegeAttributes(loc: $loc, overrides: [
            'name' => 'Kampus Ber PW',
            'regional_leader_id' => $this->makeRegionalLeaderId(),
        ]));
        College::query()->create($this->sampleCollegeAttributes(loc: $loc, overrides: [
            'name' => 'Kampus Tanpa PW',
        ]));
        College::query()->create($this->sampleCollegeAttributes(loc: $loc, overrides: [
            'name' => 'Kampus PW Terhapus',
            'regional_leader_id' => $deletedLeader->id,
        ]));
        $deletedLeader->delete();

        $this->get(route('admin.colleges.index', ['regional_leader_id' => 'none']))
            ->assertOk()
            ->assertSee('Kampus Tanpa PW')
            ->assertSee('Kampus PW Terhapus')
            ->assertDontSee('Kampus Ber PW');
    }

    public function test_index_filters_by_regional_leader(): void
    {
        $this->actingAsAdministrator();
        $loc = $this->sampleProvinceAndCity();
        $leaderId = $this->makeRegionalLeaderId();

        College::query()->create($this->sampleCollegeAttributes(loc: $loc, overrides: [
            'name' => 'Kampus Ber PW',
            'regional_leader_id' => $leaderId,
        ]));
        College::query()->create($this->sampleCollegeAttributes(loc: $loc, overrides: [
            'name' => 'Kampus Tanpa PW',
        ]));

        $this->get(route('admin.colleges.index', ['regional_leader_id' => $leaderId]))
            ->assertOk()
            ->assertSee('Kampus Ber PW')
            ->assertDontSee('Kampus Tanpa PW');
    }
}
