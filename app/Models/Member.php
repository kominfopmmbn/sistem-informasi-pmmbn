<?php

namespace App\Models;

use App\Enums\Gender;
use App\Support\MemberStatistics;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Mattiverse\Userstamps\Traits\Userstamps;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

#[Fillable([
    'nim',
    'full_name',
    'email',
    'place_of_birth_code',
    'date_of_birth',
    'gender_id',
    'phone_number',
    'address',
    'village_code',
    'college_id',
    'is_created_from_member_activation',
    'member_activation_id',
])]
class Member extends Model implements HasMedia
{
    use InteractsWithMedia;
    use SoftDeletes;
    use Userstamps;

    /**
     * Cache jumlah anggota di halaman home. Di-invalidate oleh `booted()` di bawah + forget
     * post-commit di MemberActivationController@accept. Tulisan yang mem-bypass Eloquent
     * (seeder, SQL mentah, bulk update/delete) TIDAK memicu invalidasi — jalankan
     * `php artisan cache:clear` setelahnya (TTL 1 hari = backstop).
     */
    public const string HOME_MEMBER_COUNT_CACHE_KEY = 'home.member_count';

    /** Koleksi lampiran multi-file di admin anggota. */
    public const SUPPORTING_DOCUMENTS_COLLECTION = 'supporting_documents';

    /** Maksimal berkas dalam satu submit. */
    public const SUPPORTING_DOCUMENTS_MAX_PER_SUBMIT = 10;

    /** Maksimal total lampiran per anggota (termasuk yang sudah ada). */
    public const SUPPORTING_DOCUMENTS_MAX_TOTAL = 20;

    public static function supportingDocumentMimeList(): string
    {
        return 'pdf,doc,docx,xls,xlsx,ppt,pptx,txt,zip,jpg,jpeg,png,gif,webp';
    }

    /** Nilai `accepted-files` Dropzone: ekstensi dengan titik, dipisahkan koma (turunan dari `supportingDocumentMimeList()`). */
    public static function supportingDocumentDropzoneAcceptedFiles(): string
    {
        return collect(explode(',', self::supportingDocumentMimeList()))
            ->map(fn (string $ext) => '.'.trim($ext))
            ->implode(',');
    }

    /** Gabungan ekstensi + MIME untuk atribut `accept` pada input file (turunan dari `supportingDocumentMimeList()`). */
    public static function supportingDocumentFileInputAccept(): string
    {
        $mimes = collect(explode(',', self::supportingDocumentMimeList()))
            ->map(fn (string $ext) => self::mimeTypeForSupportingDocumentExtension(trim($ext)))
            ->filter()
            ->unique()
            ->values()
            ->implode(',');

        return self::supportingDocumentDropzoneAcceptedFiles().','.$mimes;
    }

    private static function mimeTypeForSupportingDocumentExtension(string $ext): ?string
    {
        return match ($ext) {
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'txt' => 'text/plain',
            'zip' => 'application/zip',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => null,
        };
    }

    /** Aturan validasi per item `supporting_documents.*` (selain nullable di level array). */
    public static function supportingDocumentItemRules(): array
    {
        $maxKb = (int) floor(config('media-library.max_file_size') / 1024);

        return [
            'file',
            'max:'.$maxKb,
            'mimes:'.self::supportingDocumentMimeList(),
            'extensions:'.self::supportingDocumentMimeList(),
        ];
    }

    protected static function booted(): void
    {
        // Cache home hanya menyimpan angka count(), jadi cukup invalidasi saat jumlah baris berubah.
        $forget = fn () => Cache::forget(self::HOME_MEMBER_COUNT_CACHE_KEY);
        static::created($forget);   // count +1
        static::deleted($forget);   // count -1 (soft delete; fire juga saat forceDelete baris aktif)
        static::restored($forget);  // count +1 lagi

        // Statistik per kampus/angkatan berubah juga saat college_id diubah, jadi forget pada saved.
        $forgetStats = fn () => Cache::forget(MemberStatistics::CACHE_KEY);
        static::saved($forgetStats);
        static::deleted($forgetStats);
        static::restored($forgetStats);
    }

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'gender_id' => Gender::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function registerMediaCollections(): void
    {
        // Data pribadi: disk privat, hanya dibuka lewat route yang mengecek hak akses.
        $this->addMediaCollection(self::SUPPORTING_DOCUMENTS_COLLECTION)
            ->useDisk(config('media-library.private_disk_name'));
    }

    public function placeOfBirthCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'place_of_birth_code', 'code');
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'village_code', 'code');
    }

    public function college(): BelongsTo
    {
        return $this->belongsTo(College::class);
    }

    public function kta(): HasOne
    {
        return $this->hasOne(Kta::class);
    }
}
