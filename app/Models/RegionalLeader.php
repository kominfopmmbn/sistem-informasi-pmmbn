<?php

namespace App\Models;

use App\Support\MemberStatistics;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Mattiverse\Userstamps\Traits\Userstamps;

#[Fillable(['code', 'name'])]
class RegionalLeader extends Model
{
    use SoftDeletes, Userstamps;

    protected static function booted(): void
    {
        $forget = fn () => Cache::forget(MemberStatistics::CACHE_KEY);
        static::saved($forget);
        static::deleted($forget);
        static::restored($forget);
    }

    public function colleges(): HasMany
    {
        return $this->hasMany(College::class);
    }
}
