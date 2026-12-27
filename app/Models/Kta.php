<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Mattiverse\Userstamps\Traits\Userstamps;

#[Fillable(['member_id', 'order_number', 'number', 'is_manual'])]
class Kta extends Model
{
    use Userstamps;

    protected $table = 'kta';

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'is_manual' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();
        self::creating(function (self $model) {
            // Kode acak untuk URL/QR publik; tetap sama walau nomor KTA diubah.
            $model->public_token ??= Str::random(20);

            // Nomor manual (anggota khusus) tidak memakai urutan tahunan; order_number 0 tak memengaruhi max.
            if ($model->is_manual) {
                $model->order_number = 0;
                return;
            }
            try {
                $model->order_number = $model->generateOrderNumber($model);
                $model->number = $model->generateNumber($model);
                // Nomor manual bisa kebetulan sama dengan nomor otomatis berikutnya: lewati.
                while (self::query()->where('number', $model->number)->exists()) {
                    $model->order_number++;
                    $model->number = $model->generateNumber($model);
                }
            } catch (\Throwable $e) {
                Log::error('Kta creating failed: ' . $e->getMessage(), [
                    'model' => $model->toArray(),
                    'trace' => $e->getTraceAsString(),
                ]);
                throw $e;
            }
        });
    }

    public function generateNumber(self $model): string
    {
        // PW diambil dari perguruan tinggi anggota; fallback '00' bila kampus belum punya PW.
        $regionalLeaderCode = $model->member?->college?->regionalLeader?->code ?? '00';
        $year = date('y');
        return $regionalLeaderCode . $year . str_pad($model->order_number, 4, '0', STR_PAD_LEFT);
    }

    public function generateOrderNumber(self $model): int
    {
        $year = date('Y');
        $orderNumberByYear = DB::table('kta')->whereYear('created_at', '=', $year)->orderBy('order_number', 'desc')->lockForUpdate()->first();
        return $orderNumberByYear ? $orderNumberByYear->order_number + 1 : 1;
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
