<?php

namespace Tests\Feature\Admin;

use App\Enums\Gender;
use App\Enums\MemberActivationStatus;
use App\Models\College;
use App\Models\District;
use App\Models\Member;
use App\Models\MemberActivation;
use App\Models\RegionalLeader;
use App\Models\User;
use App\Models\Village;
use App\Support\UploadedMedia;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravolt\Indonesia\Models\City;
use Laravolt\Indonesia\Models\Province;
use Laravolt\Indonesia\Seeds\CitiesSeeder;
use Laravolt\Indonesia\Seeds\ProvincesSeeder;
use Tests\TestCase;

class MemberActivationAdminTest extends TestCase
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

    /** Kecamatan + desa minimal (kode pos di kolom `meta` JSON) untuk memenuhi `exists:villages,code`. */
    private function sampleVillage(City $city): Village
    {
        $district = District::query()->firstOrCreate(
            ['code' => $city->code.'001'],
            ['city_code' => $city->code, 'name' => 'KECAMATAN TES'],
        );

        return Village::query()->firstOrCreate(
            ['code' => $district->code.'001'],
            [
                'district_code' => $district->code,
                'name' => 'DESA TES',
                'meta' => ['lat' => '-6.2', 'long' => '106.8', 'pos' => '40123'],
            ],
        );
    }

    /**
     * Atribut MemberActivation yang LENGKAP (semua kolom wajib selain dokumen pendukung terisi),
     * sehingga lolos validasi kelengkapan pada aksi "Terima". `accept()` butuh data ini lengkap.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function completeActivationAttributes(array $overrides = []): array
    {
        $province = Province::query()->orderBy('id')->firstOrFail();
        $city = City::query()
            ->where('province_code', $province->code)
            ->orderBy('id')
            ->firstOrFail();
        $village = $this->sampleVillage($city);

        $regionalLeader = RegionalLeader::query()->create([
            'code' => 'PW-01',
            'name' => 'Pimpinan Wilayah Tes',
        ]);

        $college = College::query()->create([
            'name' => 'Universitas Aktivasi Tes',
            'province_code' => $province->code,
            'city_code' => $city->code,
            'lat' => -6.3612,
            'long' => 106.8268,
            'regional_leader_id' => $regionalLeader->id,
        ]);

        return array_merge([
            'nim' => 'NIM-ACT-1',
            'full_name' => 'Calon Anggota',
            'email' => 'calon@example.test',
            'place_of_birth_code' => $city->code,
            'date_of_birth' => '1999-05-03',
            'gender_id' => Gender::MALE->value,
            'phone_number' => '081234567890',
            'address' => 'Jl. Kenanga No. 3, Surabaya',
            'village_code' => $village->code,
            'college_id' => $college->id,
        ], $overrides);
    }

    /** Data form Terima/Tolak seperti dikirim halaman tinjau; membuat log PENDING bila belum ada. */
    private function reviewed(MemberActivation $activation, array $extra = []): array
    {
        $log = $activation->currentStatus()->first()
            ?? $activation->memberActivationStatusLogs()->create(['status_id' => MemberActivationStatus::PENDING->value]);

        return ['status_log_id' => $log->id, ...$extra];
    }

    private function actingAsAdministrator(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Administrator');
        $this->actingAs($user);
    }

    public function test_review_is_refused_when_applicant_resubmitted(): void
    {
        Notification::fake();
        $this->actingAsAdministrator();
        $activation = MemberActivation::query()->create($this->completeActivationAttributes());
        $stale = $this->reviewed($activation, ['notes' => 'x']);
        $activation->memberActivationStatusLogs()->create(['status_id' => MemberActivationStatus::PENDING->value]);

        foreach (['accept', 'reject'] as $action) {
            $this->patch(route("admin.member-activations.$action", $activation), $stale)
                ->assertRedirect(route('admin.member-activations.edit', $activation))
                ->assertSessionHas('error');
        }

        $this->assertSame(0, Member::query()->count());
        $this->assertTrue($activation->currentStatus()->first()->isPending());
        Notification::assertNothingSent();
    }

    public function test_processed_activation_cannot_be_accepted_again(): void
    {
        Notification::fake();
        $this->actingAsAdministrator();
        $activation = MemberActivation::query()->create($this->completeActivationAttributes());
        $this->patch(route('admin.member-activations.accept', $activation), $this->reviewed($activation))->assertSessionHas('success');

        $this->patch(route('admin.member-activations.accept', $activation), $this->reviewed($activation))->assertSessionHas('error');
        $this->assertSame(1, Member::query()->count());
    }

    public function test_reject_records_status_for_reviewed_submission(): void
    {
        Notification::fake();
        $this->actingAsAdministrator();
        $activation = MemberActivation::query()->create($this->completeActivationAttributes());

        $this->patch(route('admin.member-activations.reject', $activation), $this->reviewed($activation, ['notes' => 'Kurang lengkap']))
            ->assertRedirect(route('admin.member-activations.index'));
        $this->assertTrue($activation->currentStatus()->first()->isRejected());
    }

    public function test_accept_refuses_nim_of_existing_member_and_keeps_documents(): void
    {
        Notification::fake();
        $this->actingAsAdministrator();
        $activation = MemberActivation::query()->create($this->completeActivationAttributes());
        Member::query()->create(['nim' => 'NIM-ACT-1', 'full_name' => 'Pemilik'])->delete();
        $media = UploadedMedia::attach($activation, UploadedFile::fake()->createWithContent('a.pdf', '%PDF-1.4'), Member::SUPPORTING_DOCUMENTS_COLLECTION);

        $this->patch(route('admin.member-activations.accept', $activation), $this->reviewed($activation))->assertSessionHasErrors('nim');

        $this->assertTrue($media->fresh()->model->is($activation));
        Storage::disk('local')->assertExists($media->getPathRelativeToRoot());
    }

    public function test_index_survives_accepted_activation_without_member(): void
    {
        Notification::fake();
        $this->actingAsAdministrator();
        $activation = MemberActivation::query()->create($this->completeActivationAttributes());
        $this->patch(route('admin.member-activations.accept', $activation), $this->reviewed($activation));
        $this->get(route('admin.member-activations.index'))->assertOk()->assertSee('title="Lihat Anggota"', false);

        Member::query()->firstOrFail()->delete();
        $this->get(route('admin.member-activations.index'))->assertOk()->assertSee('Calon Anggota')->assertDontSee('title="Lihat Anggota"', false);
    }

    public function test_edit_page_warns_about_same_nim_in_other_activation(): void
    {
        $this->actingAsAdministrator();
        $activation = MemberActivation::query()->create($this->completeActivationAttributes());
        $url = route('admin.member-activations.edit', $activation);
        $this->get($url)->assertOk()->assertDontSee('NIM ini juga dipakai');

        MemberActivation::query()->create(['nim' => 'NIM-ACT-1', 'full_name' => 'Pesaing', 'email' => 'pesaing@example.test', 'date_of_birth' => '2000-01-01']);
        $this->get($url)->assertOk()->assertSee('NIM ini juga dipakai')->assertSee('pesaing@example.test');
    }

    public function test_suggestion_search_beyond_matches_requires_members_view(): void
    {
        $activation = MemberActivation::query()->create($this->completeActivationAttributes());
        Member::query()->create(['nim' => 'NIM-ACT-1', 'full_name' => 'Cocok']);
        Member::query()->create(['nim' => 'NIM-LAIN', 'full_name' => 'Rahasia', 'address' => 'Alamat rahasia']);
        $url = route('admin.member-activations.suggestion-member', [
            'member_activation' => $activation, 'draw' => 1, 'start' => 0, 'length' => 10,
            'columns' => [['data' => 'full_name', 'name' => 'full_name', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']]],
            'search' => ['value' => 'a', 'regex' => 'false'],
        ]);
        $plain = str_replace('search%5Bvalue%5D=a', 'search%5Bvalue%5D=', $url);

        $reviewer = User::factory()->create();
        $reviewer->givePermissionTo('member-activations.update');
        $this->actingAs($reviewer);
        $this->get($url)->assertOk()->assertJsonMissing(['full_name' => 'Rahasia']);
        $this->get($plain)->assertOk()->assertJsonFragment(['full_name' => 'Cocok']);

        $reviewer->givePermissionTo('members.view');
        $this->get($url)->assertOk()->assertJsonFragment(['full_name' => 'Rahasia'])->assertDontSee('Alamat rahasia');
    }

    public function test_review_actions_follow_activation_permissions(): void
    {
        Notification::fake();
        $attributes = $this->completeActivationAttributes();
        $pending = MemberActivation::query()->create($attributes);
        $this->reviewed($pending);
        $accepted = MemberActivation::query()->create([...$attributes, 'nim' => 'NIM-ACC-1', 'email' => 'acc@example.test']);
        $this->actingAsAdministrator();
        $this->patch(route('admin.member-activations.accept', $accepted), $this->reviewed($accepted))->assertSessionHasNoErrors();

        $editUrl = route('admin.member-activations.edit', ['member_activation' => $pending]);
        $destroyUrl = route('admin.member-activations.destroy', ['member_activation' => $pending]);
        $saveButton = '<button type="submit" class="btn btn-primary">Simpan</button>';

        $viewer = User::factory()->create();
        $viewer->givePermissionTo('member-activations.view');
        $this->actingAs($viewer);
        $this->get(route('admin.member-activations.index'))->assertOk()
            ->assertDontSee($editUrl, false)
            ->assertDontSee($destroyUrl, false)
            ->assertDontSee('title="Lihat Anggota"', false);

        $reviewer = User::factory()->create();
        $reviewer->givePermissionTo(['member-activations.view', 'member-activations.update', 'member-activations.delete']);
        $this->actingAs($reviewer);
        $this->get(route('admin.member-activations.index'))->assertOk()
            ->assertSee($editUrl, false)
            ->assertSee($destroyUrl, false)
            ->assertDontSee('title="Lihat Anggota"', false);
        $this->get($editUrl)->assertOk()
            ->assertSee($saveButton, false)
            ->assertSee('class="btn btn-label-secondary">Batal</a>', false);

        $reviewer->givePermissionTo('members.update');
        $this->get(route('admin.member-activations.index'))->assertOk()->assertSee('title="Lihat Anggota"', false);
    }

    public function test_edit_page_renders_for_admin(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('Administrator');
        $this->actingAs($user);

        $province = Province::query()->orderBy('id')->firstOrFail();
        $city = City::query()
            ->where('province_code', $province->code)
            ->orderBy('id')
            ->firstOrFail();

        $college = College::query()->create([
            'name' => 'Universitas Aktivasi Tes',
            'province_code' => $province->code,
            'city_code' => $city->code,
            'lat' => -6.3612,
            'long' => 106.8268,
        ]);

        $activation = MemberActivation::withoutEvents(
            fn () => MemberActivation::query()->create([
                'email' => 'member-activation-test@example.test',
                'college_id' => $college->id,
            ])
        );

        $this->get(route('admin.member-activations.edit', ['member_activation' => $activation]))
            ->assertOk()
            ->assertSee('Universitas Aktivasi Tes', false);
    }

    public function test_update_activation_without_college_is_allowed(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('Administrator');
        $this->actingAs($user);

        $activation = MemberActivation::withoutEvents(
            fn () => MemberActivation::query()->create(['email' => 'tanpa-kampus@example.test'])
        );

        $this->put(route('admin.member-activations.update', ['member_activation' => $activation]), [
            'full_name' => 'Calon Tanpa Kampus',
        ])
            ->assertSessionDoesntHaveErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('member_activations', [
            'id' => $activation->id,
            'full_name' => 'Calon Tanpa Kampus',
        ]);
    }

    public function test_edit_page_shows_status_verification_history(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['name' => 'Admin Verifikator']);
        $user->assignRole('Administrator');
        $this->actingAs($user);

        $activation = MemberActivation::withoutEvents(
            fn () => MemberActivation::query()->create([
                'full_name' => 'Pemohon Riwayat',
                'email' => 'riwayat@example.test',
            ])
        );

        // Log pertama tanpa pelaku (mensimulasikan pengajuan publik) → tampil "Sistem".
        // Userstamps dimatikan agar created_by tetap null, meniru alur store publik.
        $firstLog = $activation->memberActivationStatusLogs()->make([
            'status_id' => MemberActivationStatus::PENDING->value,
        ]);
        $firstLog->stopUserstamping();
        $firstLog->save();
        // Log kedua: ditolak oleh admin, dengan catatan.
        $activation->memberActivationStatusLogs()->create([
            'status_id' => MemberActivationStatus::REJECTED->value,
            'notes' => 'Dokumen tidak terbaca',
            'created_by' => $user->id,
        ]);

        $this->get(route('admin.member-activations.edit', ['member_activation' => $activation]))
            ->assertOk()
            ->assertSee('Riwayat Status Verifikasi', false)
            ->assertSee(MemberActivationStatus::PENDING->label(), false)
            ->assertSee(MemberActivationStatus::REJECTED->label(), false)
            ->assertSee('Dokumen tidak terbaca', false)
            ->assertSee('Admin Verifikator', false)
            ->assertSee('Sistem', false);
    }

    public function test_accept_copies_address_to_new_member(): void
    {
        Notification::fake();

        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('Administrator');
        $this->actingAs($user);

        $activation = MemberActivation::withoutEvents(
            fn () => MemberActivation::query()->create(
                $this->completeActivationAttributes([
                    'email' => 'calon@example.test',
                    'address' => 'Jl. Kenanga No. 3, Surabaya',
                ])
            )
        );

        $this->patch(route('admin.member-activations.accept', $activation), $this->reviewed($activation))
            ->assertRedirect(route('admin.member-activations.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('members', [
            'member_activation_id' => $activation->id,
            'email' => 'calon@example.test',
            'address' => 'Jl. Kenanga No. 3, Surabaya',
        ]);

        $member = Member::query()->where('member_activation_id', $activation->id)->firstOrFail();
        $this->assertStringStartsWith('PW-01', $member->kta->number);
    }

    public function test_accept_invalidates_member_count_cache(): void
    {
        Notification::fake();

        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('Administrator');
        $this->actingAs($user);

        $activation = MemberActivation::withoutEvents(
            fn () => MemberActivation::query()->create($this->completeActivationAttributes())
        );

        Cache::put(Member::HOME_MEMBER_COUNT_CACHE_KEY, 999, now()->addDay());

        $this->patch(route('admin.member-activations.accept', $activation), $this->reviewed($activation))
            ->assertRedirect(route('admin.member-activations.index'));

        // Cache count basi harus ter-forget setelah anggota baru dibuat (post-commit di accept()).
        $this->assertTrue(Cache::missing(Member::HOME_MEMBER_COUNT_CACHE_KEY));
    }

    public function test_accept_copies_village_code_to_new_member(): void
    {
        Notification::fake();

        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('Administrator');
        $this->actingAs($user);

        $activation = MemberActivation::withoutEvents(
            fn () => MemberActivation::query()->create(
                $this->completeActivationAttributes([
                    'full_name' => 'Calon Desa',
                    'email' => 'calon-desa@example.test',
                ])
            )
        );

        $this->patch(route('admin.member-activations.accept', $activation), $this->reviewed($activation))
            ->assertRedirect(route('admin.member-activations.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('members', [
            'member_activation_id' => $activation->id,
            'email' => 'calon-desa@example.test',
            'village_code' => $activation->village_code,
        ]);
    }

    public function test_accept_blocked_when_college_has_no_regional_leader(): void
    {
        Notification::fake();

        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('Administrator');
        $this->actingAs($user);

        $activation = MemberActivation::withoutEvents(
            fn () => MemberActivation::query()->create($this->completeActivationAttributes())
        );
        $activation->college->update(['regional_leader_id' => null]);

        $this->patch(route('admin.member-activations.accept', $activation), $this->reviewed($activation))
            ->assertSessionHasErrors(['college_id']);

        $this->assertSame(
            'Perguruan tinggi belum punya Pimpinan wilayah — atur di data perguruan tinggi.',
            session('errors')->first('college_id')
        );
        $this->assertDatabaseMissing('members', [
            'member_activation_id' => $activation->id,
        ]);
    }

    public function test_accept_blocked_when_college_regional_leader_soft_deleted(): void
    {
        Notification::fake();

        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('Administrator');
        $this->actingAs($user);

        $activation = MemberActivation::withoutEvents(
            fn () => MemberActivation::query()->create($this->completeActivationAttributes())
        );
        $activation->college->regionalLeader->delete();

        $this->patch(route('admin.member-activations.accept', $activation), $this->reviewed($activation))
            ->assertSessionHasErrors(['college_id']);

        $this->assertDatabaseMissing('members', [
            'member_activation_id' => $activation->id,
        ]);
    }

    public function test_accept_blocked_when_only_college_other(): void
    {
        Notification::fake();

        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('Administrator');
        $this->actingAs($user);

        // Pendaftar memilih "Lainnya": college_id null, hanya college_other terisi.
        // "Terima" tetap mewajibkan college_id → harus diblokir sampai admin memilih kampus terdaftar.
        $activation = MemberActivation::withoutEvents(
            fn () => MemberActivation::query()->create(
                $this->completeActivationAttributes([
                    'college_id' => null,
                    'college_other' => 'Universitas Manual',
                ])
            )
        );

        $this->patch(route('admin.member-activations.accept', $activation), $this->reviewed($activation))
            ->assertSessionHasErrors(['college_id']);

        $this->assertDatabaseMissing('members', [
            'member_activation_id' => $activation->id,
        ]);
    }

    public function test_index_filters_by_current_status(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('Administrator');
        $this->actingAs($user);

        // A: status terakhir PENDING.
        $pending = MemberActivation::withoutEvents(
            fn () => MemberActivation::query()->create([
                'full_name' => 'Pemohon Pending Satu',
                'email' => 'pending-satu@example.test',
            ])
        );
        $pending->memberActivationStatusLogs()->create([
            'status_id' => MemberActivationStatus::PENDING->value,
        ]);

        // B: pernah PENDING lalu DITOLAK → status terakhir REJECTED.
        $rejected = MemberActivation::withoutEvents(
            fn () => MemberActivation::query()->create([
                'full_name' => 'Pemohon Tolak Dua',
                'email' => 'tolak-dua@example.test',
            ])
        );
        $rejected->memberActivationStatusLogs()->create([
            'status_id' => MemberActivationStatus::PENDING->value,
        ]);
        $rejected->memberActivationStatusLogs()->create([
            'status_id' => MemberActivationStatus::REJECTED->value,
        ]);

        // Filter PENDING: hanya A (B punya riwayat PENDING tapi status terakhirnya REJECTED).
        $this->get(route('admin.member-activations.index', ['status' => MemberActivationStatus::PENDING->value]))
            ->assertOk()
            ->assertSee('Pemohon Pending Satu', false)
            ->assertDontSee('Pemohon Tolak Dua', false);

        // Filter REJECTED: hanya B.
        $this->get(route('admin.member-activations.index', ['status' => MemberActivationStatus::REJECTED->value]))
            ->assertOk()
            ->assertSee('Pemohon Tolak Dua', false)
            ->assertDontSee('Pemohon Pending Satu', false);
    }

    public function test_destroy_only_deletes_selected_activation(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('Administrator');
        $this->actingAs($user);

        $target = MemberActivation::query()->create(['nim' => 'A', 'full_name' => 'Dihapus', 'email' => 'a@example.test']);
        $other = MemberActivation::query()->create(['nim' => 'B', 'full_name' => 'Tetap Ada', 'email' => 'b@example.test']);

        $this->delete(route('admin.member-activations.destroy', $target))
            ->assertRedirect(route('admin.member-activations.index'));

        $this->assertSoftDeleted($target);
        $this->assertNotSoftDeleted($other);
    }

    public function test_accept_moves_documents_and_removes_replaced_files(): void
    {
        Notification::fake();
        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('Administrator');
        $this->actingAs($user);

        $activation = MemberActivation::query()->create($this->completeActivationAttributes());
        $member = Member::query()->create(['full_name' => 'Anggota Lama']);
        $attach = fn ($model, string $name) => UploadedMedia::attach(
            $model,
            UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n".$name),
            Member::SUPPORTING_DOCUMENTS_COLLECTION,
        );
        $oldPath = $attach($member, 'lama.pdf')->getPathRelativeToRoot();
        $attach($activation, 'Baru Asli.pdf');

        $this->patch(route('admin.member-activations.accept', $activation), $this->reviewed($activation, ['member_id' => $member->id]))
            ->assertSessionHas('success');

        $media = $member->fresh()->getMedia(Member::SUPPORTING_DOCUMENTS_COLLECTION);
        $this->assertCount(1, $media);
        $this->assertSame('Baru Asli.pdf', UploadedMedia::displayName($media->first()));
        $this->assertSame('local', $media->first()->disk);
        Storage::disk('local')->assertExists($media->first()->getPathRelativeToRoot());
        Storage::disk('local')->assertMissing($oldPath);
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }
}
