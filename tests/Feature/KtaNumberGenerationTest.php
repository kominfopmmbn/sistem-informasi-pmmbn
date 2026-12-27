<?php

namespace Tests\Feature;

use App\Models\College;
use App\Models\Kta;
use App\Models\Member;
use App\Models\RegionalLeader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KtaNumberGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_number_uses_regional_leader_code_as_prefix(): void
    {
        $regionalLeader = RegionalLeader::query()->create(['code' => '01', 'name' => 'PW Satu']);
        $member = Member::query()->create([
            'full_name' => 'Anggota Satu',
            'college_id' => $this->makeCollege($regionalLeader)->id,
        ]);

        $kta = $member->kta()->create(['member_id' => $member->id]);

        $this->assertSame('01' . date('y') . '0001', $kta->number);
    }

    public function test_number_falls_back_to_00_when_college_regional_leader_is_soft_deleted(): void
    {
        $regionalLeader = RegionalLeader::query()->create(['code' => '01', 'name' => 'PW Satu']);
        $member = Member::query()->create([
            'full_name' => 'Anggota Satu',
            'college_id' => $this->makeCollege($regionalLeader)->id,
        ]);
        $regionalLeader->delete();

        $kta = $member->kta()->create(['member_id' => $member->id]);

        $this->assertSame('00' . date('y') . '0001', $kta->number);
    }

    public function test_number_falls_back_to_00_when_member_has_no_regional_leader(): void
    {
        $member = Member::query()->create(['full_name' => 'Tanpa Wilayah']);

        $kta = $member->kta()->create(['member_id' => $member->id]);

        $this->assertSame('00' . date('y') . '0001', $kta->number);
    }

    private function makeCollege(RegionalLeader $regionalLeader): College
    {
        return College::query()->create([
            'name' => 'Kampus Tes',
            'province_code' => '35',
            'city_code' => '3578',
            'lat' => 0,
            'long' => 0,
            'regional_leader_id' => $regionalLeader->id,
        ]);
    }

    public function test_automatic_number_skips_manual_numbers(): void
    {
        $taken = '00'.date('y').'0001';
        Member::query()->create(['full_name' => 'Khusus'])->kta()->create(['is_manual' => true, 'number' => $taken]);

        $kta = Member::query()->create(['full_name' => 'Biasa'])->kta()->create();
        $next = Member::query()->create(['full_name' => 'Berikutnya'])->kta()->create();

        $this->assertSame('00'.date('y').'0002', $kta->number);
        $this->assertSame('00'.date('y').'0003', $next->number);
    }
}
