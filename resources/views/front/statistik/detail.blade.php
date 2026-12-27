@extends('front.layouts.app')

@section('title', 'Detail Provinsi')
@section('meta_description', 'Detail statistik anggota PMMBN per provinsi.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets-front-pages/css/statistik.css') }}">
@endpush

@section('content')
<div class="stat-page">
    <header class="pagehead">
        <div class="wrap">
            <nav class="crumbs no-print" aria-label="Navigasi halaman">
                <a href="{{ url('/') }}">Beranda</a><span aria-hidden="true">›</span>
                <a href="{{ route('statistik.index') }}">Dashboard Statistik</a><span aria-hidden="true">›</span>
                <span id="crumb">Provinsi</span>
            </nav>
            <h1 id="judul">Provinsi</h1>
            <p>Ringkasan kampus dan anggota aktif di provinsi ini.</p>
        </div>
    </header>

    <main class="wrap main">
        <div class="kpis" id="kpis"></div>
        <div id="zones"></div>

        <div class="jump no-print">
            <label for="pilih">Lihat provinsi lain:</label>
            <select id="pilih"></select>
        </div>
        <div class="back no-print">
            <a class="stat-btn stat-btn-outline" href="{{ route('statistik.index') }}">← Kembali ke Dashboard</a>
        </div>
    </main>
</div>
@endsection

@push('scripts')
    <script>
        window.STAT_DATA = @json($statsData);
        window.DETAIL_CONFIG = {
            detailUrl: @json(route('statistik.detail')),
            selectedSlug: @json($selectedSlug)
        };
    </script>
   <script src="{{ asset('assets-front-pages/js/detail.js') }}"></script>
@endpush