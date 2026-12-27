<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class MemberActivationRejected extends Notification implements ShouldQueue
{
    use Queueable;

    public const int LINK_TTL_DAYS = 14;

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
            ->replyTo($this->data['email'], $this->data['full_name'])
            ->subject('Aktivasi Anggota Ditolak')
            ->greeting('Halo ' . $this->data['full_name'] . '!')
            ->line('Aktivasi Anggota Anda telah ditolak.')
            ->line('Alasan: ' . $this->data['notes'])
            ->line('Jika Anda ingin melakukan aktivasi ulang, silakan klik tombol dibawah ini. Tautan berlaku '.self::LINK_TTL_DAYS.' hari.')
            ->action('Aktivasi Ulang', URL::temporarySignedRoute(
                'about.member-activation.index',
                now()->addDays(self::LINK_TTL_DAYS),
                ['member_activation_id' => encrypt($this->data['id'])],
            ));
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
