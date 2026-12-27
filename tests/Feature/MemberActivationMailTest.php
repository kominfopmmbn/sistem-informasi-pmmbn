<?php

namespace Tests\Feature;

use App\Enums\MemberActivationStatus;
use App\Models\MemberActivation;
use App\Notifications\MemberActivationAccepted;
use App\Notifications\MemberActivationRejected;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberActivationMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_applicant_name_is_not_rendered_as_link(): void
    {
        $data = ['id' => 1, 'email' => 'a@example.test', 'full_name' => '[Klik di sini](https://jahat.test)', 'notes' => 'x', 'kta_token' => 'abc'];

        foreach ([MemberActivationRejected::class, MemberActivationAccepted::class] as $class) {
            $html = (string) (new $class($data))->toMail(new \stdClass)->render();
            $this->assertStringContainsString('Klik di sini', $html);
            $this->assertStringNotContainsString('href="https://jahat.test', $html);
        }
    }

    public function test_reactivation_link_works_until_it_expires(): void
    {
        $activation = MemberActivation::query()->create(['full_name' => 'Budi', 'email' => 'a@example.test', 'date_of_birth' => '2000-01-01']);
        $activation->memberActivationStatusLogs()->create(['status_id' => MemberActivationStatus::REJECTED->value]);
        $mail = (new MemberActivationRejected(['id' => $activation->id, 'email' => 'a@example.test', 'full_name' => 'Budi', 'notes' => 'x']))->toMail($activation);

        // Pakai tautan dari HTML email yang sebenarnya, bukan dari objeknya.
        preg_match('/href="([^"]*member_activation_id[^"]*)"/', (string) $mail->render(), $match);
        $link = html_entity_decode($match[1]);

        $this->get($link)->assertOk()->assertSee('Budi');
        $this->travel(MemberActivationRejected::LINK_TTL_DAYS + 1)->days();
        $this->get($link)->assertForbidden();
    }
}
