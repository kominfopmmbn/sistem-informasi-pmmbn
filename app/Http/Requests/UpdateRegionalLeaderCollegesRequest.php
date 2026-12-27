<?php

namespace App\Http\Requests;

use App\Models\College;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Perubahan kampus sebuah PW dikirim sebagai satu field JSON `changes`, bukan satu field per kampus,
 * supaya pilihan yang banyak tidak terpotong diam-diam oleh `max_input_vars`:
 * `{"attach": {"<id kampus>": <id PW yang dilihat admin, 0 bila kosong>}, "detach": [<id kampus>]}`
 */
class UpdateRegionalLeaderCollegesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $changes = self::decode($this->input('changes'));

        $this->merge(['attach' => $changes['attach'], 'detach' => $changes['detach']]);
    }

    public function rules(): array
    {
        return [
            'attach' => ['array'],
            'attach.*' => ['integer', 'min:0'],
            'detach' => ['array'],
            'detach.*' => ['integer', 'min:1'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $attachIds = array_keys($this->input('attach'));
                $detachIds = array_map(intval(...), $this->input('detach'));
                $ids = array_unique([...$attachIds, ...$detachIds]);

                if (array_filter($attachIds, is_string(...)) !== []) {
                    $validator->errors()->add('changes', 'Pilihan kampus tidak valid. Muat ulang halaman, lalu coba lagi.');
                } elseif ($ids === []) {
                    $validator->errors()->add('changes', 'Belum ada perubahan kampus yang dipilih.');
                } elseif (array_intersect($attachIds, $detachIds) !== []) {
                    $validator->errors()->add('changes', 'Satu kampus tidak bisa ditambahkan dan dilepas sekaligus.');
                } elseif (collect($ids)->chunk(500)->sum(fn ($chunk) => College::query()->whereKey($chunk->all())->count()) !== count($ids)) {
                    $validator->errors()->add('changes', 'Ada kampus yang sudah tidak terdaftar. Daftar sudah diperbarui; periksa lagi, lalu simpan.');
                }
            },
        ];
    }

    /** @return array{attach: array<int|string, mixed>, detach: array<int, mixed>} */
    public static function decode(mixed $json): array
    {
        $changes = is_string($json) ? json_decode($json, true) : null;
        $list = fn (string $key): array => is_array($changes) && is_array($changes[$key] ?? null) ? $changes[$key] : [];

        return ['attach' => $list('attach'), 'detach' => $list('detach')];
    }

    /** @return array<int, int> id kampus => id PW yang dilihat admin (0 = belum ada) */
    public function attachments(): array
    {
        return array_map(intval(...), $this->validated('attach', []));
    }

    /** @return array<int, int> */
    public function detachments(): array
    {
        return array_map(intval(...), $this->validated('detach', []));
    }
}
