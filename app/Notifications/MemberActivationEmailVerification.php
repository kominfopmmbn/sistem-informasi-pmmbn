<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\MemberActivationEmailOtpVerification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MemberActivationEmailVerification extends Notification implements ShouldQueue
{
    use Queueable;

    private readonly array $data;

    /**
     * Create a new notification instance.
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->from(config('mail.from.address'), config('mail.from.name'))
            ->replyTo($this->data['email'])
            ->subject('OTP Verifikasi Email')
            ->line('Silakan verifikasi email Anda dengan menggunakan kode OTP berikut:')
            ->line($this->data['otp'])
            ->line('Kode berlaku '.MemberActivationEmailOtpVerification::OTP_TTL_MINUTES.' menit. Jangan berikan kode ini kepada siapa pun.')
            ->line('Jika Anda tidak meminta verifikasi email, silakan abaikan pesan ini.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'data' => $this->data,
        ];
    }
}
