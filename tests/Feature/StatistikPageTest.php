<?php

namespace Tests\Feature;

use App\Models\College;
use App\Models\Member;
use App\Models\RegionalLeader;
use App\Support\MemberStatistics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravolt\Indonesia\Models\City;
use Laravolt\Indonesia\Models\Province;
use Laravolt\Indonesia\Seeds\CitiesSeeder;
use Laravolt\Indonesia\Seeds\ProvincesSeeder;
use Tests\TestCase;

class StatistikPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProvincesSeeder::class);
        $this->seed(CitiesSeeder::class);
    }

    private function makeCollege(Province $province, string $name, ?RegionalLeader $leader = null): College
    {
        $city = City::query()->where('province_code', $province->code)->orderBy('id')->firstOrFail();

        return College::query()->create([
            'name' => $name,
            'province_code' => $province->code,
            'city_code' => $city->code,
            'lat' => -6.3612,
            'long' => 106.8268,
            'regional_leader_id' => $leader?->id,
        ]);
    }

    private function makeLeader(string $name): RegionalLeader
    {
        return RegionalLeader::query()->create(['code' => Str::slug($name), 'name' => $name]);
    }

    private function wilayah(array $data, Province $province): array
    {
        return collect($data['wilayah'])->firstWhere('slug', Str::slug(Str::title($province->name)));
    }

    public function test_index_renders_real_stats(): void
    {
        $province = Province::query()->orderBy('id')->firstOrFail();
        $college = $this->makeCollege(province: $province, name: 'Universitas A');

        Member::query()->create(['full_name' => 'M1', 'college_id' => $college->id]);
        Member::query()->create(['full_name' => 'M2', 'college_id' => $college->id]);
        Member::query()->create(['full_name' => 'Tanpa Kampus']);
        Member::query()->create(['full_name' => 'Dihapus', 'college_id' => $college->id])->delete();

        $response = $this->get(route('statistik.index'));
        $response->assertOk();
        $d = $response->viewData('statsData');

        $this->assertSame(['n' => 'Universitas A', 'a' => 2], $d['wilayah'][0]['kampus'][0]);
        $this->assertSame(1, $d['kabkota']);
        $this->assertSame([[date('Y'), 2]], $d['angkatan']);
    }

    public function test_province_with_two_leaders_has_zones_and_leaderless_bucket(): void
    {
        $province = Province::query()->orderBy('id')->firstOrFail();
        $this->makeCollege(province: $province, name: 'K', leader: $this->makeLeader(name: 'PW Alpha'));
        $this->makeCollege(province: $province, name: 'L', leader: $this->makeLeader(name: 'PW Beta'));
        $this->makeCollege(province: $province, name: 'M');

        $w = $this->wilayah(data: MemberStatistics::build(), province: $province);

        $this->assertSame(['PW Alpha', 'PW Beta', 'Belum ada PW'], $w['zonaList']);
        $zona = collect($w['kampus'])->pluck('zona', 'n')->all();
        $this->assertSame(['K' => 'PW Alpha', 'L' => 'PW Beta', 'M' => 'Belum ada PW'], $zona);
    }

    public function test_province_with_single_leader_has_no_zones(): void
    {
        $province = Province::query()->orderBy('id')->skip(1)->firstOrFail();
        $alpha = $this->makeLeader(name: 'PW Alpha');
        $this->makeCollege(province: $province, name: 'K1', leader: $alpha);
        $this->makeCollege(province: $province, name: 'K2', leader: $alpha);

        $w = $this->wilayah(data: MemberStatistics::build(), province: $province);

        $this->assertArrayNotHasKey('zonaList', $w);
        foreach ($w['kampus'] as $k) {
            $this->assertArrayNotHasKey('zona', $k);
        }
    }

    public function test_soft_deleted_leader_counts_as_no_leader(): void
    {
        $province = Province::query()->orderBy('id')->firstOrFail();
        $beta = $this->makeLeader(name: 'PW Beta');
        $this->makeCollege(province: $province, name: 'K', leader: $this->makeLeader(name: 'PW Alpha'));
        $this->makeCollege(province: $province, name: 'L', leader: $beta);
        $beta->delete();

        $w = $this->wilayah(data: MemberStatistics::build(), province: $province);

        $this->assertArrayNotHasKey('zonaList', $w);
    }

    public function test_wilayah_count_only_includes_existing_leaders(): void
    {
        [$first, $second, $third] = Province::query()->orderBy('id')->take(3)->get()->all();
        $alpha = $this->makeLeader(name: 'PW Alpha');
        $this->makeCollege(province: $first, name: 'K', leader: $alpha);
        $this->makeCollege(province: $first, name: 'L', leader: $this->makeLeader(name: 'PW Beta'));
        $this->makeCollege(province: $first, name: 'M');
        $this->makeCollege(province: $second, name: 'N', leader: $alpha);
        $this->makeCollege(province: $third, name: 'O');

        $data = MemberStatistics::build();

        // PW Alpha memegang dua provinsi, tetapi tetap satu wilayah.
        $this->assertSame(2, $data['jumlahWilayah']);
        $this->assertSame(2, $this->wilayah(data: $data, province: $first)['jumlahWilayah']);
        $this->assertSame(1, $this->wilayah(data: $data, province: $second)['jumlahWilayah']);
        $this->assertSame(0, $this->wilayah(data: $data, province: $third)['jumlahWilayah']);
    }

    public function test_detail_renders_with_selected_slug(): void
    {
        $response = $this->get(route('statistik.detail', ['w' => 'jawa-timur']));

        $response->assertOk();
        $response->assertViewHas('selectedSlug', 'jawa-timur');
        $response->assertViewHas('statsData');
    }

    public function test_stats_refresh_when_member_changes_college(): void
    {
        $province = Province::query()->orderBy('id')->firstOrFail();
        $a = $this->makeCollege(province: $province, name: 'Kampus A');
        $b = $this->makeCollege(province: $province, name: 'Kampus B');
        $member = Member::query()->create(['full_name' => 'M1', 'college_id' => $a->id]);

        $before = $this->get(route('statistik.index'))->viewData('statsData');
        $this->assertSame([1, 0], array_column($before['wilayah'][0]['kampus'], 'a'));

        $member->update(['college_id' => $b->id]);

        $after = $this->get(route('statistik.index'))->viewData('statsData');
        $this->assertSame([0, 1], array_column($after['wilayah'][0]['kampus'], 'a'));
    }

    public function test_slug_matches_title_cased_province_name(): void
    {
        $province = Province::query()->orderBy('id')->firstOrFail();
        $this->makeCollege(province: $province, name: 'Kampus A');

        $d = $this->get(route('statistik.index'))->viewData('statsData');

        $this->assertSame(Str::slug(Str::title($province->name)), $d['wilayah'][0]['slug']);
    }

    public function test_angkatan_ignores_members_of_deleted_college(): void
    {
        $province = Province::query()->orderBy('id')->firstOrFail();
        $college = $this->makeCollege(province: $province, name: 'Kampus A');
        Member::query()->create(['full_name' => 'M1', 'college_id' => $college->id]);
        $college->delete();

        $this->assertSame([], MemberStatistics::build()['angkatan']);
    }
}
