<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateRegionalLeaderCollegesRequest;
use App\Models\College;
use App\Models\RegionalLeader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Memilih kampus mana saja yang masuk ke satu pimpinan wilayah (PW). */
class RegionalLeaderCollegeController extends Controller
{
    public function edit(RegionalLeader $regionalLeader): View
    {
        // Pilihan yang belum tersimpan dipasang lagi setelah penyimpanan ditolak.
        $pending = UpdateRegionalLeaderCollegesRequest::decode(old('changes'));
        $detached = array_flip(array_filter($pending['detach'], is_int(...)));

        $colleges = College::query()
            ->with(['province', 'city', 'regionalLeader'])
            ->orderBy('name')
            ->get()
            ->each(function (College $college) use ($regionalLeader, $pending, $detached): void {
                $isOwn = $college->regional_leader_id === $regionalLeader->id;
                $college->setAttribute('is_own', $isOwn);
                $college->setAttribute('is_checked', $isOwn
                    ? ! isset($detached[$college->id])
                    : array_key_exists($college->id, $pending['attach']));
                $college->setAttribute('province_label', $college->province ? Str::title($college->province->name) : '—');
            })
            // Kampus di PW ini tampil paling atas; urutan abjad dari query tetap terjaga.
            ->sortByDesc('is_own')
            ->values();

        $provinces = $colleges->pluck('province_label')->unique()->sort()->values();

        return view('admin.regional-leaders.colleges', compact('regionalLeader', 'colleges', 'provinces'));
    }

    public function update(UpdateRegionalLeaderCollegesRequest $request, RegionalLeader $regionalLeader): RedirectResponse
    {
        $attach = $request->attachments();
        $detach = $request->detachments();

        /** @var Collection<int, College> $conflicts */
        $conflicts = DB::transaction(function () use ($attach, $detach, $regionalLeader): Collection {
            $targets = collect(array_keys($attach))->chunk(500)->flatMap(
                fn (Collection $ids) => College::query()->whereKey($ids->all())->orderBy('id')->lockForUpdate()->get(),
            );

            // PW kampus berubah sejak halaman dibuka: jangan timpa keputusan admin lain.
            $conflicts = $targets->filter(fn (College $college) => $college->regional_leader_id !== $regionalLeader->id
                && (int) $college->regional_leader_id !== $attach[$college->id])->values();

            if ($conflicts->isNotEmpty()) {
                return $conflicts;
            }

            foreach (array_chunk(array_keys($attach), 500) as $ids) {
                College::query()->whereKey($ids)->update(['regional_leader_id' => $regionalLeader->id]);
            }

            // Hanya melepas yang masih di PW ini; yang sudah dipindahkan admin lain dibiarkan.
            foreach (array_chunk($detach, 500) as $ids) {
                College::query()->whereKey($ids)
                    ->where('regional_leader_id', $regionalLeader->id)
                    ->update(['regional_leader_id' => null]);
            }

            return $conflicts;
        });

        $redirect = redirect()->route('admin.regional-leaders.colleges.edit', $regionalLeader);

        if ($conflicts->isNotEmpty()) {
            return $redirect
                ->withInput(['changes' => $request->input('changes')])
                ->with('error', $this->conflictMessage($conflicts));
        }

        // Bulk update tidak memicu event model, jadi cache dihapus manual setelah transaksi selesai.
        College::forgetCaches();

        return $redirect->with('success', 'Kampus di '.$regionalLeader->name.' berhasil diperbarui.');
    }

    /** @param Collection<int, College> $conflicts */
    private function conflictMessage(Collection $conflicts): string
    {
        $names = $conflicts->take(5)
            ->map(fn (College $college) => $college->name.' (sekarang '.($college->regionalLeader?->name ?? 'belum ada PW').')')
            ->implode(', ');
        $more = $conflicts->count() > 5 ? ', dan '.($conflicts->count() - 5).' kampus lain' : '';

        return "Perubahan belum disimpan. PW kampus berikut baru saja diubah admin lain: {$names}{$more}. "
            .'Pilihan Anda tetap ada; periksa lagi, lalu simpan.';
    }
}
