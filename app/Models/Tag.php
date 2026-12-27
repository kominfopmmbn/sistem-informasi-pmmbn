<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Mattiverse\Userstamps\Traits\Userstamps;

#[Fillable(['title', 'slug'])]
class Tag extends Model
{
    use SoftDeletes, Userstamps;

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class);
    }

    public static function findOrCreateFromTitle(string $title): self
    {
        $title = trim($title);
        if ($title === '') {
            throw new \InvalidArgumentException('Tag title cannot be empty.');
        }

        $base = Str::slug($title);
        if ($base === '') {
            $base = 'tag';
        }

        // Termasuk tag terhapus: slug-nya masih menempati indeks unik.
        $sameBase = static::withTrashed()
            ->where(fn ($query) => $query->where('slug', $base)->orWhere('slug', 'like', $base.'-%'))
            ->get()
            ->filter(fn (self $tag) => preg_match('/\A'.preg_quote($base, '/').'(-\d+)?\z/', $tag->slug) === 1);

        $existing = $sameBase->first(fn (self $tag) => ! $tag->trashed() && strcasecmp($tag->title, $title) === 0);
        if ($existing !== null) {
            return $existing;
        }

        $usedSlugs = $sameBase->pluck('slug')->flip();
        $slug = $base;
        for ($suffix = 2; $usedSlugs->has($slug); $suffix++) {
            $slug = $base.'-'.$suffix;
        }

        return static::create([
            'title' => $title,
            'slug' => $slug,
        ]);
    }
}
