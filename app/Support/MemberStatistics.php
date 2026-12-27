<?php

namespace App\Support;

use App\Models\College;
use App\Models\Member;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class MemberStatistics
{
    /** Naikkan versinya bila bentuk data berubah, agar cache lama tidak terpakai setelah deploy. */
    public const string CACHE_KEY = 'statistik.data.v2';

    public const string ZONE_WITHOUT_LEADER = 'Belum ada PW';

    public static function data(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addDay(), fn () => self::build());
    }

    public static function build(): array
    {
        $colleges = College::query()
            ->with(['province', 'regionalLeader'])
            ->withCount('members')
            ->get();

        $wilayah = $colleges
            ->groupBy(fn (College $c) => Str::title($c->province?->name ?? 'Lainnya'))
            ->sortKeys()
            ->map(fn ($group, string $nama) => self::wilayah(nama: $nama, colleges: $group))
            ->values()
            ->all();

        $angkatan = Member::query()
            ->whereHas('college')
            ->pluck('created_at')
            ->countBy(fn ($createdAt) => $createdAt->format('Y'))
            ->sortKeys()
            ->map(fn (int $total, $year) => [(string) $year, $total])
            ->values()
            ->all();

        return [
            'kabkota' => $colleges->pluck('city_code')->filter()->unique()->count(),
            // Wilayah = daerah kepengurusan satu PW, jadi yang belum punya PW tidak dihitung.
            'jumlahWilayah' => self::countLeaders($colleges),
            'angkatan' => $angkatan,
            'wilayah' => $wilayah,
        ];
    }

    private static function countLeaders(Collection $colleges): int
    {
        return $colleges->pluck('regionalLeader.id')->filter()->unique()->count();
    }

    private static function wilayah(string $nama, Collection $colleges): array
    {
        $leaders = $colleges->pluck('regionalLeader.name')->filter()->unique()->sort()->values();
        $zoned = $leaders->count() >= 2;

        $kampus = $colleges->sortBy('name')->map(function (College $c) use ($zoned) {
            $row = ['n' => $c->name, 'a' => $c->members_count];
            if ($zoned) {
                $row['zona'] = $c->regionalLeader?->name ?? self::ZONE_WITHOUT_LEADER;
            }

            return $row;
        })->values();

        $result = [
            'slug' => Str::slug($nama),
            'nama' => $nama,
            'jumlahWilayah' => self::countLeaders($colleges),
        ];

        if ($zoned) {
            $hasLeaderless = $kampus->contains('zona', self::ZONE_WITHOUT_LEADER);
            $result['zonaList'] = $leaders->when($hasLeaderless, fn ($l) => $l->push(self::ZONE_WITHOUT_LEADER))->all();
        }

        $result['kampus'] = $kampus->all();

        return $result;
    }
}
