<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class StatistikController extends Controller
{
   public function index()
{
    $statsData = $this->getStatsData();

    return view('front.statistik.index', compact('statsData'));
}

public function detail(Request $request)
{
    $statsData = $this->getStatsData();
    $selectedSlug = $request->query('w');

    return view('front.statistik.detail', compact('statsData', 'selectedSlug'));
}

    /**
     * Format output mengikuti struktur data.js agar view & JS langsung berjalan.
     * Ganti isi method ini dengan query Eloquent dari tabel `colleges` & anggota.
     * Field opsional: `zonaList` (array string) dan `zona` per kampus.
     */
    private function getStatsData(): array
    {
        return [
            'kabkota' => 12,
            'angkatan' => [
                ['2021', 260],
                ['2022', 340],
                ['2023', 410],
                ['2024', 460],
                ['2025', 530],
            ],
            'wilayah' => [
                [
                    'slug' => 'sumatera-utara',
                    'nama' => 'Sumatera Utara',
                    'kampus' => [
                        ['n' => 'Kampus A', 'a' => 140],
                        ['n' => 'Kampus B', 'a' => 100],
                    ],
                ],
                [
                    'slug' => 'jawa-timur',
                    'nama' => 'Jawa Timur',
                    'zonaList' => ['Zona 1', 'Zona 2'],
                    'kampus' => [
                        ['n' => 'Kampus K', 'a' => 200, 'zona' => 'Zona 1'],
                        ['n' => 'Kampus L', 'a' => 150, 'zona' => 'Zona 2'],
                    ],
                ],
                // ...lanjutkan query/data provinsi lain di sini
            ],
        ];
    }
}