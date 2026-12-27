<?php

namespace App\Support;

use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;

/**
 * Bukti bahwa pengunjung di sesi ini menguasai sebuah email (lolos OTP).
 * Sengaja disimpan di sesi, bukan di tabel OTP: baris tabel berlaku untuk siapa pun yang tahu emailnya.
 */
class VerifiedActivationEmail
{
    public const string SESSION_KEY = 'member_activation.verified_email';

    public static function normalize(mixed $email): string
    {
        return is_string($email) ? Str::lower(trim($email)) : '';
    }

    public static function remember(Session $session, string $email): void
    {
        $session->put(self::SESSION_KEY, self::normalize($email));
    }

    public static function matches(Session $session, mixed $email): bool
    {
        $verified = $session->get(self::SESSION_KEY);

        return is_string($verified) && $verified !== '' && $verified === self::normalize($email);
    }

    public static function forget(Session $session): void
    {
        $session->forget(self::SESSION_KEY);
    }

    /**
     * Hanya ASCII tanpa spasi/karakter kontrol: collation MySQL menyamakan "ádmin@" dengan "admin@",
     * sehingga alamat mirip bisa menimpa pendaftaran orang lain.
     *
     * @return list<string>
     */
    public static function formatRules(): array
    {
        return ['string', 'max:255', 'ascii', 'not_regex:/[\x00-\x20\x7F]/', 'email:rfc'];
    }
}
