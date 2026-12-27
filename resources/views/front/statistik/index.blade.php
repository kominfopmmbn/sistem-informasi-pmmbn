@extends('front.layouts.app')

@section('title', 'Dashboard Statistik Nasional')
@section('meta_description', 'Statistik nasional sebaran anggota PMMBN per provinsi dan kabupaten/kota di seluruh Indonesia.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets-front-pages/css/statistik.css') }}">
@endpush

@section('content')
<div class="stat-page">
    <header class="pagehead">
        <div class="wrap">
            <nav class="crumbs no-print" aria-label="Navigasi halaman">
                <a href="{{ url('/') }}">← Kembali ke Beranda</a>
            </nav>
            <div class="pagehead-row">
                <div>
                    <h1>Dashboard Statistik Nasional</h1>
                    <p>Rincian sebaran wilayah, kampus, dan anggota aktif di seluruh Indonesia.</p>
                </div>
                
            </div>
        </div>
    </header>

    <main class="wrap main">
        <div class="kpis">
            <div class="kpi"><div class="v" id="k-wilayah">0</div><div class="k">Wilayah</div></div>
            <div class="kpi"><div class="v" id="k-prov">0</div><div class="k">Provinsi</div></div>
            <div class="kpi"><div class="v" id="k-kab">0</div><div class="k">Kabupaten/Kota</div></div>
            <div class="kpi"><div class="v" id="k-kampus">0</div><div class="k">Kampus</div></div>
            <div class="kpi"><div class="v" id="k-anggota">0</div><div class="k">Anggota aktif</div></div>
        </div>

        <div class="tabs" role="tablist" aria-label="Rincian data">
            <button type="button" class="tab" role="tab" id="tab-wilayah" data-tab="wilayah">Wilayah</button>
            <button type="button" class="tab" role="tab" id="tab-kampus" data-tab="kampus">Kampus</button>
            <button type="button" class="tab" role="tab" id="tab-anggota" data-tab="anggota">Anggota</button>
        </div>

        <div class="panel" id="panel" role="tabpanel"></div>

        <p class="note">
            Data yang ditampilkan bersifat agregat. Satu provinsi dapat memiliki lebih dari satu wilayah kepengurusan. Daerah yang belum memiliki pimpinan wilayah (PW) tetap ditampilkan di tabel, tetapi tidak dihitung sebagai wilayah.
        </p>
    </main>
</div>
@endsection

@push('scripts')
    <script>
        window.STAT_DATA = @json($statsData);
        window.STAT_CONFIG = {
            detailUrl: @json(route('statistik.detail'))
        };
    </script>
   <script src="{{ asset('assets-front-pages/js/statistik.js') }}"></script>
@endpush