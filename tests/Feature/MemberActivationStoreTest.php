<?php

namespace Tests\Feature;

use App\Enums\Gender;
use App\Enums\MemberActivationStatus;
use App\Models\College;
use App\Models\District;
use App\Models\Member;
use App\Models\MemberActivation;
use App\Models\MemberActivationEmailOtpVerification;
use App\Models\Village;
use App\Support\UploadedMedia;
use App\Support\VerifiedActivationEmail;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravolt\Indonesia\Models\City;
use Laravolt\Indonesia\Models\Province;
use Laravolt\Indonesia\Seeds\CitiesSeeder;
use Laravolt\Indonesia\Seeds\ProvincesSeeder;
use Tests\TestCase;

class MemberActivationStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->seed(ProvincesSeeder::class);
        $this->seed(CitiesSeeder::class);
    }

    private function sampleCity(): City
    {
        $province = Province::query()->orderBy('id')->firstOrFail();

        return City::query()
            ->where('province_code', $province->code)
            ->orderBy('id')
            ->firstOrFail();
    }

    /** Seolah pengunjung di sesi ini sudah lolos OTP untuk email tersebut. */
    private function verifyEmail(string $email): void
    {
        $this->withSession([VerifiedActivationEmail::SESSION_KEY => $email]);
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

    /** Payload publik yang valid; province_code sengaja tidak disertakan. */
    private function validPayload(City $city, array $overrides = []): array
    {
        $college = College::query()->create([
            'name' => 'Universitas Pendaftaran Tes',
            'province_code' => $city->province_code,
            'city_code' => $city->code,
            'lat' => -6.3612,
            'long' => 106.8268,
        ]);

        return array_merge([
            'nim' => 'NIM-PUB-1',
            'full_name' => 'Pendaftar Publik',
            'email' => 'pendaftar@example.test',
            'place_of_birth_code' => $city->code,
            'date_of_birth' => '2000-01-01',
            'gender_id' => Gender::MALE->value,
            'phone_number' => '081234567890',
            'address' => 'Jl. Mawar No. 1, Jakarta',
            'village_code' => $this->sampleVillage($city)->code,
            'college_id' => $college->id,
        ], $overrides);
    }

    public function test_store_creates_pending_activation_without_province(): void
    {
        $city = $this->sampleCity();
        $this->verifyEmail('pendaftar@example.test');

        $payload = $this->validPayload($city);

        $this->post(route('about.member-activation.store'), $payload)
            ->assertRedirect(route('about.member-activation.index'))
            ->assertSessionHas('success');

        $activation = MemberActivation::query()
            ->where('email', 'pendaftar@example.test')
            ->firstOrFail();

        $this->assertSame($city->code, $activation->place_of_birth_code);
        $this->assertSame('Jl. Mawar No. 1, Jakarta', $activation->address);
        $this->assertSame($payload['village_code'], $activation->village_code);
        $this->assertDatabaseHas('member_activation_status_logs', [
            'member_activation_id' => $activation->id,
            'status_id' => MemberActivationStatus::PENDING->value,
            'created_by' => null,
            'updated_by' => null,
        ]);
    }

    public function test_store_requires_address(): void
    {
        $city = $this->sampleCity();
        $this->verifyEmail('pendaftar@example.test');

        $payload = $this->validPayload($city);
        unset($payload['address']);

        $this->post(route('about.member-activation.store'), $payload)
            ->assertSessionHasErrors(['address']);
    }

    public function test_store_requires_place_of_birth_code(): void
    {
        $city = $this->sampleCity();
        $this->verifyEmail('pendaftar@example.test');

        $payload = $this->validPayload($city);
        unset($payload['place_of_birth_code']);

        $this->post(route('about.member-activation.store'), $payload)
            ->assertSessionHasErrors(['place_of_birth_code']);
    }

    public function test_store_requires_village_code(): void
    {
        $city = $this->sampleCity();
        $this->verifyEmail('pendaftar@example.test');

        $payload = $this->validPayload($city);
        unset($payload['village_code']);

        $this->post(route('about.member-activation.store'), $payload)
            ->assertSessionHasErrors(['village_code']);
    }

    public function test_store_rejects_unknown_village_code(): void
    {
        $city = $this->sampleCity();
        $this->verifyEmail('pendaftar@example.test');

        $payload = $this->validPayload($city, ['village_code' => '9999999999']);

        $this->post(route('about.member-activation.store'), $payload)
            ->assertSessionHasErrors(['village_code']);
    }

    public function test_store_requires_verified_email(): void
    {
        $city = $this->sampleCity();

        // Tanpa memverifikasi email terlebih dahulu.
        $this->post(route('about.member-activation.store'), $this->validPayload($city))
            ->assertSessionHasErrors(['email']);
    }

    public function test_store_accepts_other_college_with_free_text(): void
    {
        $city = $this->sampleCity();
        $this->verifyEmail('pendaftar@example.test');

        // Pendaftar memilih "Lainnya" (sentinel) dan mengisi nama perguruan tinggi manual.
        $payload = $this->validPayload($city, [
            'college_id' => 'other',
            'college_other' => 'Universitas Tak Terdaftar',
        ]);

        $this->post(route('about.member-activation.store'), $payload)
            ->assertRedirect(route('about.member-activation.index'))
            ->assertSessionHas('success');

        $activation = MemberActivation::query()
            ->where('email', 'pendaftar@example.test')
            ->firstOrFail();

        $this->assertNull($activation->college_id);
        $this->assertSame('Universitas Tak Terdaftar', $activation->college_other);
    }

    public function test_store_requires_college_other_when_other_selected(): void
    {
        $city = $this->sampleCity();
        $this->verifyEmail('pendaftar@example.test');

        // "Lainnya" dipilih tanpa mengisi nama perguruan tinggi → wajib diisi.
        $payload = $this->validPayload($city, ['college_id' => 'other']);

        $this->post(route('about.member-activation.store'), $payload)
            ->assertSessionHasErrors(['college_other']);
    }

    public function test_unverified_claim_in_another_activation_does_not_block_nim(): void
    {
        MemberActivation::query()->create(['nim' => 'NIM-DUP', 'full_name' => 'Pendaftar Lain', 'email' => 'lain@example.test']);
        $this->verifyEmail('pendaftar@example.test');

        $this->post(route('about.member-activation.store'), $this->validPayload($this->sampleCity(), ['nim' => 'NIM-DUP']))
            ->assertSessionHasNoErrors();
        $this->assertSame(2, MemberActivation::query()->where('nim', 'NIM-DUP')->count());
    }

    public function test_unverified_visitor_cannot_probe_registered_nim_or_email(): void
    {
        Member::query()->create(['nim' => 'NIM-MEMBER', 'full_name' => 'Anggota', 'email' => 'pendaftar@example.test']);

        $this->post(route('about.member-activation.store'), $this->validPayload($this->sampleCity(), ['nim' => 'NIM-MEMBER']))
            ->assertSessionHasErrors(['email' => 'Email belum diverifikasi. Silakan lakukan verifikasi email terlebih dahulu.'])
            ->assertSessionDoesntHaveErrors(['nim']);
    }

    public function test_deleted_activation_can_be_submitted_again_without_old_documents(): void
    {
        $old = MemberActivation::query()->create(['full_name' => 'Lama', 'email' => 'pendaftar@example.test']);
        UploadedMedia::attach($old, UploadedFile::fake()->createWithContent('a.pdf', '%PDF-1.4'), Member::SUPPORTING_DOCUMENTS_COLLECTION);
        $old->delete();
        $this->verifyEmail('pendaftar@example.test');

        $this->post(route('about.member-activation.store'), $this->validPayload($this->sampleCity()))->assertSessionHasNoErrors();

        $activation = MemberActivation::query()->sole();
        $this->assertTrue($activation->is($old));
        $this->assertCount(0, $activation->getMedia(Member::SUPPORTING_DOCUMENTS_COLLECTION));
        $this->assertTrue($activation->currentStatus->isPending());
    }

    public function test_document_limit_counts_files_already_stored(): void
    {
        $activation = MemberActivation::query()->create(['full_name' => 'Lama', 'email' => 'pendaftar@example.test']);
        $file = fn () => UploadedFile::fake()->createWithContent('a.pdf', "%PDF-1.4\nisi");
        for ($i = 0; $i < Member::SUPPORTING_DOCUMENTS_MAX_TOTAL; $i++) {
            UploadedMedia::attach($activation, $file(), Member::SUPPORTING_DOCUMENTS_COLLECTION);
        }
        $this->verifyEmail('pendaftar@example.test');

        $this->post(route('about.member-activation.store'), $this->validPayload($this->sampleCity(), ['supporting_documents' => [$file()]]))
            ->assertSessionHasErrors('supporting_documents');
    }

    public function test_store_rejects_nim_already_used_by_a_member(): void
    {
        $city = $this->sampleCity();

        Member::query()->create([
            'nim' => 'NIM-MEMBER',
            'full_name' => 'Anggota Terdaftar',
            'email' => 'anggota@example.test',
        ]);

        $this->verifyEmail('pendaftar@example.test');
        $payload = $this->validPayload($city, ['nim' => 'NIM-MEMBER']);

        $this->post(route('about.member-activation.store'), $payload)
            ->assertSessionHasErrors(['nim']);
    }

    public function test_store_rejects_email_already_used_by_a_member(): void
    {
        $city = $this->sampleCity();

        Member::query()->create([
            'nim' => 'NIM-ANGGOTA',
            'full_name' => 'Anggota Terdaftar',
            'email' => 'sudah@member.test',
        ]);

        // Email milik anggota diverifikasi OTP, tetapi tetap ditolak karena sudah jadi anggota.
        $this->verifyEmail('sudah@member.test');
        $payload = $this->validPayload($city, ['email' => 'sudah@member.test']);

        $this->post(route('about.member-activation.store'), $payload)
            ->assertSessionHasErrors(['email']);
    }

    public function test_store_allows_resubmit_with_same_email_updating_own_record(): void
    {
        $city = $this->sampleCity();

        // Pendaftaran pending milik email ini sudah ada (NIM sama dengan payload).
        MemberActivation::withoutEvents(fn () => MemberActivation::query()->create([
            'nim' => 'NIM-PUB-1',
            'full_name' => 'Nama Lama',
            'email' => 'budi@example.test',
        ]));

        $this->verifyEmail('budi@example.test');
        $payload = $this->validPayload($city, [
            'email' => 'budi@example.test',
            'full_name' => 'Nama Baru',
        ]);

        $this->post(route('about.member-activation.store'), $payload)
            ->assertRedirect(route('about.member-activation.index'))
            ->assertSessionHas('success');

        // Tetap satu baris untuk email tersebut, dan datanya diperbarui.
        $this->assertSame(
            1,
            MemberActivation::query()->where('email', 'budi@example.test')->count(),
        );
        $activation = MemberActivation::query()
            ->where('email', 'budi@example.test')
            ->firstOrFail();
        $this->assertSame('Nama Baru', $activation->full_name);
    }

    public function test_store_rejects_email_verified_by_someone_else(): void
    {
        $city = $this->sampleCity();
        MemberActivation::withoutEvents(fn () => MemberActivation::query()->create([
            'nim' => 'NIM-KORBAN',
            'full_name' => 'Nama Korban',
            'email' => 'korban@example.test',
        ]));
        MemberActivationEmailOtpVerification::query()->create([
            'email' => 'korban@example.test',
            'otp' => '123456',
            'verified_at' => now(),
        ]);

        // Penyerang hanya memverifikasi emailnya sendiri.
        $this->verifyEmail('penyerang@example.test');
        $this->post(route('about.member-activation.store'), $this->validPayload($city, ['email' => 'korban@example.test']))
            ->assertSessionHasErrors(['email']);

        $this->assertDatabaseHas('member_activations', ['email' => 'korban@example.test', 'full_name' => 'Nama Korban']);
    }

    public function test_verification_is_consumed_after_successful_store(): void
    {
        $city = $this->sampleCity();
        $this->verifyEmail('pendaftar@example.test');

        $this->post(route('about.member-activation.store'), $this->validPayload($city))
            ->assertSessionHas('success')
            ->assertSessionMissing(VerifiedActivationEmail::SESSION_KEY);
    }
}
