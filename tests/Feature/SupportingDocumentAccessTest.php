<?php

namespace Tests\Feature;

use App\Enums\MemberActivationStatus;
use App\Models\Member;
use App\Models\MemberActivation;
use App\Models\User;
use App\Support\UploadedMedia;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class SupportingDocumentAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    private function attach(HasMedia $model, string $name = 'KTP Budi.pdf'): Media
    {
        return UploadedMedia::attach($model, UploadedFile::fake()->createWithContent($name, "%PDF-1.4\nrahasia"), Member::SUPPORTING_DOCUMENTS_COLLECTION);
    }

    private function actingWith(string ...$permissions): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo($permissions);
        $this->actingAs($user);
    }

    private function rejectedActivation(string $email = 'a@example.test'): MemberActivation
    {
        $activation = MemberActivation::query()->create(['nim' => $email, 'full_name' => 'Pemohon', 'email' => $email, 'date_of_birth' => '2000-01-01']);
        $activation->memberActivationStatusLogs()->create(['status_id' => MemberActivationStatus::REJECTED->value]);

        return $activation;
    }

    public function test_document_is_stored_privately_with_server_generated_name(): void
    {
        $media = $this->attach(Member::query()->create(['full_name' => 'Budi']));

        $this->assertSame('local', $media->disk);
        $this->assertMatchesRegularExpression('/^ktp-budi-[a-z0-9]{16}\.pdf$/', $media->file_name);
        $this->assertSame('KTP Budi.pdf', UploadedMedia::displayName($media));
        Storage::disk('local')->assertExists($media->getPathRelativeToRoot());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_member_document_requires_login_and_permission(): void
    {
        $member = Member::query()->create(['full_name' => 'Budi']);
        $url = route('admin.members.supporting-media.show', ['member' => $member, 'media' => $this->attach($member)]);

        $this->get($url)->assertRedirect(route('admin.auth.login'));

        $this->actingWith('articles.view');
        $this->get($url)->assertForbidden();

        $this->actingWith('members.view');
        $response = $this->get($url)->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('rahasia', $response->streamedContent());
        $this->get(route('admin.members.show', $member))->assertOk()->assertSee('KTP Budi.pdf')->assertSee($url);
    }

    public function test_document_of_another_record_is_not_served(): void
    {
        $owner = Member::query()->create(['full_name' => 'Pemilik']);
        $other = Member::query()->create(['full_name' => 'Lain']);
        $media = $this->attach($owner);

        $this->actingWith('members.view', 'member-activations.view');
        $this->get(route('admin.members.supporting-media.show', ['member' => $other, 'media' => $media]))->assertNotFound();
        $this->get(route('admin.member-activations.supporting-media.show', [
            'member_activation' => $this->rejectedActivation(), 'media' => $media,
        ]))->assertNotFound();
    }

    public function test_non_previewable_document_is_downloaded(): void
    {
        $member = Member::query()->create(['full_name' => 'Budi']);
        $media = $this->attach($member, 'catatan.txt');
        $this->actingWith('members.view');

        $response = $this->get(route('admin.members.supporting-media.show', ['member' => $member, 'media' => $media]))->assertOk();
        $this->assertStringStartsWith('attachment', $response->headers->get('Content-Disposition'));
    }

    public function test_applicant_opens_document_only_with_valid_signature(): void
    {
        $activation = $this->rejectedActivation();
        $params = ['member_activation' => $activation, 'media' => $this->attach($activation)];
        $route = 'about.member-activation.supporting-media.show';
        $signed = URL::temporarySignedRoute($route, now()->addMinutes(30), $params);

        $this->get(route($route, $params))->assertForbidden();
        $this->get($signed)->assertOk();
        $form = ['member_activation_id' => encrypt($activation->id)];
        $this->get(route('about.member-activation.index', $form))->assertForbidden();
        $this->get(URL::temporarySignedRoute('about.member-activation.index', now()->addDay(), $form))
            ->assertOk()->assertSee('KTP Budi.pdf')->assertSee('signature=');

        $activation->memberActivationStatusLogs()->create(['status_id' => MemberActivationStatus::PENDING->value]);
        $this->get($signed)->assertNotFound();

        $this->travel(31)->minutes();
        $this->get($signed)->assertForbidden();
    }

    public function test_applicant_deletes_own_document_only_with_valid_signature(): void
    {
        $activation = $this->rejectedActivation();
        $media = $this->attach($activation);
        $foreign = $this->attach($this->rejectedActivation('b@example.test'));
        $route = 'about.member-activation.supporting-media.destroy';
        $signed = fn ($m) => URL::temporarySignedRoute($route, now()->addMinutes(30), ['member_activation' => $activation, 'media' => $m]);

        $this->delete(route($route, ['member_activation' => $activation, 'media' => $media]))->assertForbidden();
        $this->delete($signed($foreign))->assertNotFound();
        $this->delete($signed($media))->assertRedirect();

        $this->assertModelMissing($media);
        $this->assertModelExists($foreign);
    }

    /** @return array<string, array{string}> */
    public static function dangerousNames(): array
    {
        return ['htaccess' => ['.htaccess'], 'html' => ['x.html'], 'shtml' => ['x.shtml'], 'php ganda' => ['x.pdf.php'], 'tanpa ekstensi' => ['berkas']];
    }

    #[DataProvider('dangerousNames')]
    public function test_upload_rejects_dangerous_file_names(string $name): void
    {
        // Isinya teks biasa sehingga lolos aturan `mimes` (txt); yang menolak adalah ekstensi nama berkas.
        $file = UploadedFile::fake()->createWithContent($name, 'teks biasa');

        $this->assertTrue(Validator::make(['f' => $file], ['f' => Member::supportingDocumentItemRules()])->fails());
    }
}
