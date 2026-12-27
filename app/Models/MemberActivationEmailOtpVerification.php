<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

#[Fillable(['email', 'otp', 'otp_expires_at', 'attempts', 'verified_at'])]
class MemberActivationEmailOtpVerification extends Model
{
    use Notifiable;

    public const int OTP_TTL_MINUTES = 10;

    public const int MAX_ATTEMPTS = 5;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'otp' => 'hashed',
            'otp_expires_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    /** Buat OTP baru (menggantikan yang lama) dan kembalikan kode aslinya; di DB hanya tersimpan hash. */
    public static function issue(string $email): array
    {
        $otp = (string) random_int(100000, 999999);

        $verification = self::query()->updateOrCreate(['email' => $email], [
            'otp' => $otp,
            'otp_expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
            'attempts' => 0,
            'verified_at' => null,
        ]);

        return [$verification, $otp];
    }

    /** Cocokkan OTP. Hanya bisa berhasil sekali, sebelum kedaluwarsa, dalam batas percobaan. */
    public static function attempt(string $email, string $otp): bool
    {
        $verification = self::query()->where('email', $email)->first();
        if ($verification === null) {
            return false;
        }

        // Jatah percobaan diambil lebih dulu secara atomik agar tebakan paralel tidak lolos dari batas.
        $claimed = self::query()
            ->whereKey($verification->getKey())
            ->where('otp_expires_at', '>', now())
            ->where('attempts', '<', self::MAX_ATTEMPTS)
            ->increment('attempts');

        if ($claimed === 0 || ! Hash::check($otp, $verification->otp)) {
            return false;
        }

        // Kondisi hash memastikan OTP yang sama tidak dipakai dua kali atau setelah diganti.
        return self::query()
            ->whereKey($verification->getKey())
            ->where('otp', $verification->otp)
            ->whereNotNull('otp_expires_at')
            ->update(['otp_expires_at' => null, 'verified_at' => now()]) === 1;
    }

    public function memberActivation(): BelongsTo
    {
        return $this->belongsTo(MemberActivation::class);
    }
}
