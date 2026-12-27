<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** `meta` desa: objek JSON; `pos` (kode pos) dipakai label pencarian publik sehingga harus berupa angka. */
class VillageMeta implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $meta = is_string($value) ? json_decode($value) : null;

        // Meta kosong `{}` tampil kembali sebagai `[]` di form edit.
        if ($meta === []) {
            return;
        }

        if (! is_object($meta)) {
            $fail('Meta harus berupa objek JSON, misalnya {"pos": "60111"}.');

            return;
        }

        $postalCode = $meta->pos ?? null;
        if ($postalCode !== null && (! is_scalar($postalCode) || preg_match('/\A\d{0,10}\z/', (string) $postalCode) !== 1)) {
            $fail('Kode pos (pos) pada meta harus berupa angka, maksimal 10 digit.');
        }
    }
}
