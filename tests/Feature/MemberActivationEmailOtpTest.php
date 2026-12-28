<?php

namespace Tests\Feature;

use App\Models\MemberActivationEmailOtpVerification;
use App\Notifications\MemberActivationEmailVerification;
use App\Support\VerifiedActivationEmail;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class MemberActivationEmailOtpTest extends TestCase
{
    use RefreshDatabase;

    private const string EMAIL = 'pendaftar@example.test';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
        Notification::fake();
    }

    /** Minta OTP lewat endpoint publik lalu ambil kodenya dari notifikasi. */
    private function requestOtp(): string
    {
        $this->postJson(route('about.member-activation.send-verification-email'), ['email' => self::EMAIL])->assertOk();

        $otp = '';
        $verification = MemberActivationEmailOtpVerification::query()->where('email', self::EMAIL)->firstOrFail();
        Notification::assertSentTo($verification, MemberActivationEmailVerification::class,
            function (MemberActivationEmailVerification $n, array $channels, object $notifiable) use (&$otp): bool {
                $otp = $n->toArray($notifiable)['data']['otp'];

                return true;
            });

        return $otp;
    }

    private function submitOtp(string $otp): TestResponse
    {
        return $this->postJson(route('about.member-activation.verify-email'), ['email' => self::EMAIL, 'otp' => $otp]);
    }

    private function wrong(string $otp): string
    {
        return $otp === '100000' ? '100001' : '100000';
    }

    public function test_correct_otp_marks_session_verified_and_works_once(): void
    {
        $otp = $this->requestOtp();
        $this->assertDatabaseMissing('member_activation_email_otp_verifications', ['otp' => $otp]);

        $this->submitOtp($otp)->assertOk()->assertSessionHas(VerifiedActivationEmail::SESSION_KEY, self::EMAIL);
        $this->submitOtp($otp)->assertBadRequest();
    }

    public function test_wrong_otp_does_not_verify_session(): void
    {
        $this->submitOtp($this->wrong($this->requestOtp()))
            ->assertBadRequest()
            ->assertSessionMissing(VerifiedActivationEmail::SESSION_KEY);
    }

    public function test_otp_is_locked_after_max_attempts(): void
    {
        $otp = $this->requestOtp();
        for ($i = 0; $i < MemberActivationEmailOtpVerification::MAX_ATTEMPTS; $i++) {
            $this->submitOtp($this->wrong($otp))->assertBadRequest();
        }

        $this->submitOtp($otp)->assertBadRequest();
    }

    public function test_otp_expires(): void
    {
        $otp = $this->requestOtp();
        $this->travel(MemberActivationEmailOtpVerification::OTP_TTL_MINUTES + 1)->minutes();

        $this->submitOtp($otp)->assertBadRequest();
    }

    public function test_sending_is_limited_per_email(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->requestOtp();
        }

        $this->postJson(route('about.member-activation.send-verification-email'), ['email' => strtoupper(self::EMAIL)])
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'Terlalu banyak permintaan OTP. Silakan coba lagi nanti.');
    }

    public function test_lookalike_and_control_character_emails_are_rejected(): void
    {
        foreach (['péndaftar@example.test', "a@example.test\r\nRCPT TO:<b@example.test>"] as $email) {
            $this->postJson(route('about.member-activation.send-verification-email'), ['email' => $email])
                ->assertUnprocessable();
        }
        Notification::assertNothingSent();
    }

    public function test_form_page_renders_and_knows_verified_email(): void
    {
        $this->get(route('about.member-activation.index'))->assertOk()->assertSee('let isVerfiedEmail = false;', false);

        $this->withSession([
            VerifiedActivationEmail::SESSION_KEY => self::EMAIL,
            '_old_input' => ['email' => self::EMAIL],
        ])->get(route('about.member-activation.index'))->assertOk()->assertSee('let isVerfiedEmail = true;', false);
    }

    public function test_new_registration_form_has_no_saved_documents_notice(): void
    {
        // Pendaftar baru belum punya dokumen tersimpan; pesan "belum ada" hanya membingungkan saat berkas baru dipilih.
        $this->get(route('about.member-activation.index'))->assertOk()->assertDontSee('Belum ada dokumen pendukung');
    }
}
