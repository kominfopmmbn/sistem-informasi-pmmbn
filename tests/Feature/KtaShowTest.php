<?php

namespace Tests\Feature;

use App\Models\College;
use App\Models\Member;
use App\Models\RegionalLeader;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class KtaShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_view_renders_member_name_number_and_regional_leader(): void
    {
        $regionalLeader = RegionalLeader::query()->create(['code' => '35', 'name' => 'Jawa Timur']);
        $college = College::query()->create([
            'name' => 'Kampus Tes',
            'province_code' => '35',
            'city_code' => '3578',
            'lat' => 0,
            'long' => 0,
            'regional_leader_id' => $regionalLeader->id,
        ]);
        $member = Member::query()->create([
            'full_name' => 'Derida Achmad Bil Haq',
            'college_id' => $college->id,
        ]);
        $kta = $member->kta()->create(['member_id' => $member->id]);

        $response = $this->get(route('kta.show', ['ktaToken' => $kta->public_token]).'?type=view');

        $response->assertOk();
        $response->assertSee('Derida Achmad Bil Haq');
        $response->assertSee('Jawa Timur');
        $response->assertSee($kta->number);
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_view_omits_region_line_when_member_has_no_regional_leader_or_village(): void
    {
        $member = Member::query()->create(['full_name' => 'Tanpa Wilayah']);
        $kta = $member->kta()->create(['member_id' => $member->id]);

        $response = $this->get(route('kta.show', ['ktaToken' => $kta->public_token]).'?type=view');

        $response->assertOk();
        $response->assertSee('Tanpa Wilayah');
        $response->assertDontSee('<div class="member-region">', false);
    }

    public function test_web_view_normalizes_line_height_for_browser(): void
    {
        $member = Member::query()->create(['full_name' => 'Tampilan Web']);
        $kta = $member->kta()->create(['member_id' => $member->id]);

        $this->get(route('kta.show', ['ktaToken' => $kta->public_token]).'?type=view')
            ->assertOk()
            ->assertViewHas('isWebView', true)
            ->assertSee('.member-name, .member-region { line-height: 1.1; }', false);
    }

    public function test_unknown_token_returns_404(): void
    {
        $this->get(route('kta.show', ['ktaToken' => 'tidak-ada']))->assertNotFound();
    }

    public function test_sequential_number_does_not_open_card(): void
    {
        $member = Member::query()->create(['full_name' => 'Tidak Bisa Ditebak']);
        $kta = $member->kta()->create(['member_id' => $member->id]);

        $this->get('/kta/'.$kta->number.'?type=view')->assertNotFound();
    }

    public function test_token_is_random_and_survives_number_change(): void
    {
        $member = Member::query()->create(['full_name' => 'Token Tetap']);
        $kta = $member->kta()->create(['member_id' => $member->id]);
        $token = $kta->public_token;

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{20}$/', $token);

        $member->kta()->updateOrCreate([], ['number' => 'KHUSUS-9', 'is_manual' => true]);
        $this->assertSame($token, $kta->fresh()->public_token);
    }

    public function test_card_can_be_downloaded_as_pdf(): void
    {
        config(['laravel-pdf.driver' => 'dompdf']);
        $member = Member::query()->create(['full_name' => 'Unduh PDF']);
        $kta = $member->kta()->create(['member_id' => $member->id]);

        $response = $this->get(route('kta.show', ['ktaToken' => $kta->public_token]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_card_of_deleted_member_returns_404(): void
    {
        $member = Member::query()->create(['full_name' => 'Dihapus']);
        $kta = $member->kta()->create();
        $member->delete();

        $this->get(route('kta.show', $kta->public_token))->assertNotFound();
        $this->get(route('kta.show', $kta->public_token).'?type=view')->assertNotFound();
    }

    public function test_pdf_is_rendered_once_until_member_data_changes(): void
    {
        config(['laravel-pdf.driver' => 'dompdf']);
        $member = Member::query()->create(['full_name' => 'Nama Lama']);
        $url = route('kta.show', $member->kta()->create()->public_token);
        $written = 0;
        Event::listen(KeyWritten::class, function (KeyWritten $event) use (&$written): void {
            $written += str_starts_with($event->key, 'laravel-pdf') ? 1 : 0;
        });

        $first = $this->get($url)->assertOk()->getContent();
        $this->assertSame($first, $this->get($url)->assertOk()->getContent());
        $this->assertSame(1, $written);

        $member->update(['full_name' => 'Nama Baru']);
        $this->get($url)->assertOk();
        $this->assertSame(2, $written);
    }
}
