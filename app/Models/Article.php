<?php

namespace App\Models;

use App\Casts\SanitizedHtml;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Mattiverse\Userstamps\Traits\Userstamps;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

#[Fillable([
    'category_id',
    'title',
    'slug',
    'subtitle',
    'author',
    'content',
    'published_at',
    'is_draft',
    'archived_at',
    'archived_by',
])]
class Article extends Model implements HasMedia
{
    use InteractsWithMedia;
    use SoftDeletes;
    use Userstamps;

    /** Koleksi single-file untuk sampul artikel (landing & detail). */
    public const COVER_COLLECTION = 'cover';

    protected function casts(): array
    {
        return [
            'content' => SanitizedHtml::class,
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
            'is_draft' => 'boolean',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COVER_COLLECTION)
            ->singleFile()
            ->useFallbackUrl(asset('assets-front-pages/img/placeholder-article.jpg'));
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_draft', false)
            ->where('published_at', '<=', now())
            ->whereNull('archived_at');
    }

    public function scopeOpini(Builder $query): Builder
    {
        return $query->where('category_id', Category::OPINI);
    }

    public function scopeBerita(Builder $query): Builder
    {
        return $query->where('category_id', Category::BERITA);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function archivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }
}
