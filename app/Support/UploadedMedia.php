<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UploadedMedia
{
    /** Tipe yang aman dibuka langsung di browser; selain ini diunduh. */
    private const array INLINE_TYPES = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
    ];

    /** Simpan dengan nama file buatan server; nama asli dari pengunggah hanya dipakai untuk tampilan. */
    public static function attach(HasMedia $model, UploadedFile $file, string $collection): Media
    {
        $original = $file->getClientOriginalName();
        $extension = Str::lower($file->getClientOriginalExtension());
        $base = Str::limit(Str::slug(pathinfo($original, PATHINFO_FILENAME)), 60, '') ?: 'berkas';

        return $model->addMedia($file)
            ->usingName(Str::limit($original, 250, ''))
            ->usingFileName($base.'-'.Str::lower(Str::random(16)).'.'.$extension)
            ->toMediaCollection($collection);
    }

    /** Nama asli berkas; media lama menyimpan `name` tanpa ekstensi. */
    public static function displayName(Media $media): string
    {
        return Str::endsWith(Str::lower($media->name), '.'.Str::lower($media->extension))
            ? $media->name
            : $media->file_name;
    }

    /** Kirim berkas dari disk privat. Hak akses wajib sudah dicek pemanggil. */
    public static function response(Media $media): StreamedResponse
    {
        $disk = Storage::disk($media->disk);
        $path = $media->getPathRelativeToRoot();
        abort_unless($disk->exists($path), 404);

        $inlineType = self::INLINE_TYPES[Str::lower($media->extension)] ?? null;

        return $disk->response($path, self::displayName($media), [
            'Content-Type' => $inlineType ?? 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'private, no-store',
        ], $inlineType !== null ? 'inline' : 'attachment');
    }
}
