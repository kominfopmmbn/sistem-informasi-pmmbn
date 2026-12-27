<!-- STATISTIK NASIONAL -->
<section class="stats-section py-5" id="national-stats">
    <div class="container py-4 text-center">
        <h2 class="fw-bold mb-3" data-aos="fade-down">Statistik Nasional</h2>
        <p class="mb-5 opacity-75 mx-auto" style="max-width: 700px;" data-aos="fade-down" data-aos-delay="100">
            Data statistik penyebaran dan perkembangan organisasi di seluruh Indonesia.
        </p>

        <div class="row g-4 justify-content-center">
            <div class="col-6 col-md-4" data-aos="flip-up" data-aos-delay="200">
                <p class="h1 display-4 fw-bold mb-0 stat-number" data-counter-target="{{ $provinceCount }}">{{ number_format($provinceCount, 0, ',', '.') }}</p>
                <p class="mt-2 text-uppercase small">Provinsi</p>
            </div>
            <div class="col-6 col-md-4" data-aos="flip-up" data-aos-delay="300">
                <p class="h1 display-4 fw-bold mb-0 stat-number" data-counter-target="{{ $cityCount }}">{{ number_format($cityCount, 0, ',', '.') }}</p>
                <p class="mt-2 text-uppercase small">Kabupaten/Kota</p>
            </div>
            <div class="col-6 col-md-4" data-aos="flip-up" data-aos-delay="400">
                <p class="h1 display-4 fw-bold mb-0 stat-number" data-counter-target="{{ $memberCount }}">{{ number_format($memberCount, 0, ',', '.') }}</p>
                <p class="mt-2 text-uppercase small">Anggota Aktif</p>
            </div>
        </div>

        <div class="mt-4 pt-2" data-aos="fade-up" data-aos-delay="500">
            <a class="stats-pill-btn" href="{{ url('/statistik') }}">
                Lihat Dashboard Lengkap
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14M13 6l6 6-6 6"/>
                </svg>
            </a>
        </div>
    </div>
</section>

@push('styles')
<style>
    .stats-pill-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #ffffff;
        color: var(--brand-color);
        font-weight: 700;
        font-size: 0.9rem;
        padding: 12px 26px;
        border-radius: 999px;
        text-decoration: none;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.16);
        transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    }
    .stats-pill-btn:hover {
        color: var(--brand-dark);
        background: #fff7f5;
        transform: translateY(-2px);
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.22);
    }
</style>
@endpush