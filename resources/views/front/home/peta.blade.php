{{-- ============================================ --}}
{{-- SECTION: Sebaran Wilayah (Blade Template)   --}}
{{-- ============================================ --}}

<section class="py-5 sebaran-section" style="background:#f8fafc;">
    <div class="container">

        {{-- BARIS 1: Judul kiri + deskripsi kanan --}}
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start mb-4 gap-3">
            <h4 class="fw-bold mb-0" style="font-size:clamp(2rem, 4vw, 2.75rem); min-width:200px;">Sebaran Wilayah</h4>
            <p class="mb-0 text-muted" style="max-width:420px; font-size:0.875rem; line-height:1.7;">
                Organisasi ini tumbuh sebagai pergerakan mahasiswa yang menjunjung nilai
                moderasi beragama dan bela negara. Hingga saat ini, keanggotaan kami telah
                tersebar di berbagai daerah di Indonesia.
            </p>
        </div>

        {{-- BARIS 2: 3 Stat Card (clickable) --}}
        <div class="row g-3 mb-4">

            {{-- Card 1: Wilayah --}}
            <div class="col-12 col-md-4">
                <a href="{{ url('/statistik?tab=wilayah') }}" class="sebaran-card h-100">
                    <div class="sebaran-card-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 22s7-6.3 7-12a7 7 0 1 0-14 0c0 5.7 7 12 7 12z"/>
                            <circle cx="12" cy="10" r="2.5"/>
                        </svg>
                    </div>
                    <div class="d-flex flex-column flex-grow-1">
                        <div class="sebaran-card-title">{{ number_format($provinceCount, 0, ',', '.') }} Wilayah</div>
                        <div class="sebaran-card-desc">Sebaran kepengurusan dan anggota di berbagai daerah di Indonesia.</div>
                        <div class="sebaran-card-go">Lihat rincian →</div>
                    </div>
                </a>
            </div>

            {{-- Card 2: Jaringan Kampus --}}
            <div class="col-12 col-md-4">
                <a href="{{ url('/statistik?tab=kampus') }}" class="sebaran-card h-100">
                    <div class="sebaran-card-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 3 2 8l10 5 10-5-10-5z"/>
                            <path d="M2 13l10 5 10-5M2 17.5 12 22l10-4.5"/>
                        </svg>
                    </div>
                    <div class="d-flex flex-column flex-grow-1">
                        <div class="sebaran-card-title">{{ number_format($collegeCount, 0, ',', '.') }} Kampus</div>
                        <div class="sebaran-card-desc">Anggota berasal dari berbagai perguruan tinggi negeri dan swasta.</div>
                        <div class="sebaran-card-go">Lihat rincian →</div>
                    </div>
                </a>
            </div>

            {{-- Card 3: Anggota Aktif --}}
            <div class="col-12 col-md-4">
                <a href="{{ url('/statistik?tab=anggota') }}" class="sebaran-card h-100">
                    <div class="sebaran-card-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12 2l3 6.5 7 .9-5.1 4.9 1.3 7L12 17.8 5.8 21.3l1.3-7L2 9.4l7-.9L12 2z"/>
                        </svg>
                    </div>
                    <div class="d-flex flex-column flex-grow-1">
                        <div class="sebaran-card-title">
                            @isset($memberCount)
                                {{ number_format($memberCount, 0, ',', '.') }} Anggota Aktif
                            @else
                                Ribuan Anggota Aktif
                            @endisset
                        </div>
                        <div class="sebaran-card-desc">Mahasiswa yang terlibat dalam gerakan, kaderisasi, dan aksi sosial.</div>
                        <div class="sebaran-card-go">Lihat rincian →</div>
                    </div>
                </a>
            </div>

        </div>

        {{-- BARIS 3: PETA + tombol reset --}}
        <div class="sebaran-mapbox shadow-sm">
            <div id="map" class="sebaran-map" role="region" aria-label="Peta sebaran wilayah"></div>
            <button type="button" class="sebaran-map-reset" id="map-reset">Tampilkan seluruh Indonesia</button>
        </div>

        {{-- BARIS 4: Strip ringkasan wilayah terpilih --}}
        <div class="sebaran-strip" id="sebaran-strip" aria-live="polite"></div>

        <p class="sebaran-note">
            Klik marker pada peta untuk zoom ke wilayah dan melihat ringkasannya. Rincian lengkap ada di halaman detail dan dashboard.
        </p>

    </div>
</section>

{{-- ============================================ --}}
{{-- STYLES                                       --}}
{{-- ============================================ --}}
@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
    crossorigin=""/>
<style>
    /* Stat Card clickable */
    .sebaran-card {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 16px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: inherit;
        text-decoration: none;
        transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
    }
    .sebaran-card:hover {
        color: inherit;
        border-color: var(--brand-color);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
        transform: translateY(-2px);
    }
    .sebaran-card-icon {
        flex-shrink: 0;
        color: var(--brand-color);
        margin-top: 2px;
    }
    .sebaran-card-title {
        font-weight: 700;
        font-size: 0.92rem;
        color: #0f172a;
        margin-bottom: 4px;
    }
    .sebaran-card-desc {
        color: #64748b;
        font-size: 0.8rem;
        line-height: 1.5;
        margin-bottom: 10px;
    }
    .sebaran-card-go {
        margin-top: auto;
        font-size: 0.8rem;
        font-weight: 700;
        color: var(--brand-color);
    }

    /* Map container & reset button */
    .sebaran-mapbox {
        position: relative;
        border-radius: 14px;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        background: #e2e8f0;
    }
    .sebaran-map {
        height: 500px;
        width: 100%;
    }
    .sebaran-map-reset {
        position: absolute;
        top: 12px;
        right: 12px;
        z-index: 450;
        background: #ffffff;
        color: #0f172a;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 8px 14px;
        font-size: 0.8rem;
        font-weight: 600;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.12);
        cursor: pointer;
        transition: background 0.15s ease, color 0.15s ease;
    }
    .sebaran-map-reset:hover {
        background: #f8fafc;
        color: var(--brand-color);
    }

    /* Pill provinsi */
    .pin-wrap {
        background: transparent;
        border: 0;
    }
    .province-pill {
        position: relative;
        transform: translate(-50%, -50%);
        background: var(--brand-color);
        color: #ffffff;
        border: 2.5px solid #ffffff;
        border-radius: 50px;
        padding: 5px 12px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
        box-shadow: 0 3px 12px rgba(15, 23, 42, 0.3);
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-family: inherit;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .province-pill:hover {
        transform: translate(-50%, -50%) scale(1.05);
    }
    .province-pill.sel {
        box-shadow: 0 0 0 3px var(--brand-gold), 0 6px 18px rgba(139, 21, 21, 0.45);
        transform: translate(-50%, -50%) scale(1.06);
    }
    .province-count {
        background: var(--brand-gold);
        color: #78350f;
        border-radius: 20px;
        padding: 1px 7px;
        font-size: 11px;
        font-weight: 800;
    }
    /* Layar sempit: tampilkan ikon + angka agar tidak menumpuk */
    .map-compact .province-pill {
        padding: 4px 8px;
        gap: 4px;
    }
    .map-compact .province-pill .province-name {
        display: none;
    }

    /* Strip wilayah terpilih */
    .sebaran-strip {
        margin-top: 14px;
        padding: 16px 20px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        min-height: 76px;
    }
    .sebaran-strip-hint {
        color: #64748b;
        font-size: 0.875rem;
    }
    .sebaran-strip-eyebrow {
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #64748b;
        margin-bottom: 2px;
    }
    .sebaran-strip-name {
        font-size: 1.15rem;
        font-weight: 800;
        color: #0f172a;
    }
    .sebaran-strip-stats {
        display: flex;
        align-items: center;
        gap: 24px;
        flex-wrap: wrap;
    }
    .sebaran-strip-stats strong {
        display: block;
        font-size: 1.15rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }
    .sebaran-strip-stats span {
        font-size: 0.75rem;
        color: #64748b;
    }
    .sebaran-strip-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: var(--brand-color);
        color: #ffffff;
        padding: 10px 18px;
        border-radius: 8px;
        font-size: 0.85rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        transition: background 0.15s ease;
    }
    .sebaran-strip-btn:hover {
        background: var(--brand-dark);
        color: #ffffff;
    }
    .sebaran-note {
        margin-top: 10px;
        margin-bottom: 0;
        font-size: 0.78rem;
        color: #64748b;
    }

    /* Popup styling (hanya pada peta sebaran) */
    .sebaran-map .leaflet-popup-content-wrapper {
        border-radius: 12px !important;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15) !important;
        padding: 0 !important;
        overflow: hidden;
    }
    .sebaran-map .leaflet-popup-content {
        margin: 0 !important;
        width: 250px !important;
    }
    .popup-head {
        background: #0f172a;
        color: #ffffff;
        padding: 10px 14px;
        font-weight: 700;
        font-size: 13px;
        display: flex;
        align-items: center;
        gap: 7px;
    }
    .popup-body {
        padding: 10px 14px;
        font-size: 12.5px;
        color: #475569;
    }
    .popup-body .row-info {
        display: flex;
        gap: 7px;
        margin-bottom: 4px;
        color: #0f172a;
        align-items: flex-start;
    }

    @media (max-width: 576px) {
        .sebaran-map { height: 420px; }
        .sebaran-strip-btn { width: 100%; justify-content: center; }
    }
</style>
@endpush

{{-- ============================================ --}}
{{-- SCRIPTS                                      --}}
{{-- ============================================ --}}
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin=""></script>
<script>
(function () {
    // ================================================
    // DATA KAMPUS - dinamis dari HomePageController
    // ================================================
    var rawCampusData = @json($campusData);
    var detailBaseUrl = @json(url('/statistik/detail'));

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function fmt(n) {
        return Number(n || 0).toLocaleString('id-ID');
    }

    function slugify(str) {
        return String(str || '')
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-');
    }

    // Normalisasi struktur agar tetap aman jika field opsional (slug/anggota/zonaList) belum ada di controller
    var wilayahList = Object.keys(rawCampusData || {}).map(function (provinsi) {
        var d = rawCampusData[provinsi] || {};
        var campuses = Array.isArray(d.campuses) ? d.campuses : [];
        var uniqueKota = new Set();
        campuses.forEach(function (k) {
            if (k && k.kota) uniqueKota.add(String(k.kota).trim().toLowerCase());
        });

        var anggota = d.anggota !== undefined ? Number(d.anggota)
                    : (d.member_count !== undefined ? Number(d.member_count) : null);

        var zonaCount = Array.isArray(d.zonaList) ? d.zonaList.length
                      : (d.zona_count !== undefined ? Number(d.zona_count) : null);

        return {
            nama: provinsi,
            slug: d.slug || slugify(provinsi),
            center: Array.isArray(d.center) ? [parseFloat(d.center[0]), parseFloat(d.center[1])] : null,
            campuses: campuses,
            kotaCount: uniqueKota.size,
            anggota: anggota,
            zonaCount: zonaCount
        };
    });

    // ================================================
    // IKON SVG
    // ================================================
    var pinMiniSvg = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s7-6.3 7-12a7 7 0 1 0-14 0c0 5.7 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>';
    var pinRedSvg  = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--brand-color);flex-shrink:0;margin-top:2px" aria-hidden="true"><path d="M12 22s7-6.3 7-12a7 7 0 1 0-14 0c0 5.7 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>';
    var campusSvg  = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0" aria-hidden="true"><path d="M12 3 2 8l10 5 10-5-10-5z"/><path d="M2 13l10 5 10-5M2 17.5 12 22l10-4.5"/></svg>';

    function buatIconPin(warna) {
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="40" viewBox="0 0 28 40">'
                + '<path d="M14 0C6.27 0 0 6.27 0 14c0 9.75 14 26 14 26S28 23.75 28 14C28 6.27 21.73 0 14 0z" fill="' + warna + '"/>'
                + '<circle cx="14" cy="14" r="6" fill="white"/>'
                + '</svg>';
        return L.divIcon({
            html: svg,
            className: '',
            iconSize: [28, 40],
            iconAnchor: [14, 40],
            popupAnchor: [0, -38]
        });
    }

    var iconKampus = buatIconPin('#2563eb');

    function buatIconProvinsi(w) {
        var badge = w.zonaCount !== null ? (w.zonaCount + ' zona') : w.campuses.length;
        var label = w.nama + ', ' + w.campuses.length + ' kampus'
                  + (w.anggota !== null ? ', ' + fmt(w.anggota) + ' anggota aktif' : '');
        var html = '<button type="button" class="province-pill" aria-label="' + esc(label) + '">'
                 + pinMiniSvg
                 + '<span class="province-name">' + esc(w.nama) + '</span>'
                 + '<span class="province-count">' + esc(badge) + '</span>'
                 + '</button>';
        return L.divIcon({
            html: html,
            className: 'pin-wrap',
            iconSize: [0, 0],
            iconAnchor: [0, 0]
        });
    }

    function buatPopupKampus(kampus, provinsi) {
        return '<div class="popup-head">' + campusSvg + '<span>' + esc(kampus.name) + '</span></div>'
             + '<div class="popup-body">'
             + '<div class="row-info">' + pinRedSvg + '<span>' + esc(kampus.kota) + ', ' + esc(provinsi) + '</span></div>'
             + '</div>';
    }

    // ================================================
    // INISIALISASI PETA (OpenStreetMap — tanpa API key)
    // ================================================
    var ZOOM_THRESHOLD = 8; // di bawah = provinsi, >= 8 = kampus
    var mapEl = document.getElementById('map');
    var strip = document.getElementById('sebaran-strip');
    var boundsIndonesia = L.latLngBounds([[-11.5, 94.5], [6.5, 141.5]]);

    var map = L.map('map', {
        scrollWheelZoom: true,
        zoomSnap: 0.25,
        minZoom: 2
    });
    map.fitBounds(boundsIndonesia);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 18
    }).addTo(map);

    var layerProvinsi = L.layerGroup();
    var layerKampus   = L.layerGroup();
    var markersProvinsi = [];
    var selectedIndex = -1;

    // ================================================
    // STRIP RINGKASAN WILAYAH
    // ================================================
    function showHint() {
        strip.innerHTML = '<div class="sebaran-strip-hint">Klik salah satu marker pada peta untuk melihat ringkasan wilayahnya.</div>';
    }

    function showStrip(w) {
        var statsHtml = '<div><strong>' + fmt(w.campuses.length) + '</strong><span>Kampus</span></div>';

        if (w.anggota !== null) {
            statsHtml += '<div><strong>' + fmt(w.anggota) + '</strong><span>Anggota aktif</span></div>';
        } else if (w.kotaCount > 0) {
            statsHtml += '<div><strong>' + fmt(w.kotaCount) + '</strong><span>Kab/Kota</span></div>';
        }

        if (w.zonaCount !== null) {
            statsHtml += '<div><strong>' + fmt(w.zonaCount) + '</strong><span>Zona</span></div>';
        }

        strip.innerHTML =
            '<div>'
                + '<div class="sebaran-strip-eyebrow">Wilayah Terpilih</div>'
                + '<div class="sebaran-strip-name">' + esc(w.nama) + '</div>'
            + '</div>'
            + '<div class="sebaran-strip-stats">' + statsHtml + '</div>'
            + '<a class="sebaran-strip-btn" href="' + esc(detailBaseUrl) + '?w=' + encodeURIComponent(w.slug) + '">Lihat detail →</a>';
    }

    function paintSelected() {
        markersProvinsi.forEach(function (m, idx) {
            if (!m) return;
            var el = m.getElement();
            if (el) {
                var pill = el.querySelector('.province-pill');
                if (pill) pill.classList.toggle('sel', idx === selectedIndex);
            }
            m.setZIndexOffset(idx === selectedIndex ? 1000 : 0);
        });
    }

    function selectWilayah(index, instant) {
        var w = wilayahList[index];
        if (!w) return;
        selectedIndex = index;

        var validCoords = w.campuses
            .map(function (k) { return [parseFloat(k.lat), parseFloat(k.lng)]; })
            .filter(function (c) { return !isNaN(c[0]) && !isNaN(c[1]); });

        if (validCoords.length > 0) {
            var campusBounds = L.latLngBounds(validCoords);
            if (instant) {
                map.fitBounds(campusBounds, { padding: [60, 60], maxZoom: 12, animate: false });
            } else {
                map.flyToBounds(campusBounds, { padding: [60, 60], maxZoom: 12, duration: 1.0 });
            }
        } else if (w.center && !isNaN(w.center[0]) && !isNaN(w.center[1])) {
            if (instant) {
                map.setView(w.center, 8, { animate: false });
            } else {
                map.flyTo(w.center, 8, { duration: 1.0 });
            }
        }

        showStrip(w);
        paintSelected();
    }

    // ================================================
    // BANGUN MARKER PROVINSI & KAMPUS
    // ================================================
    wilayahList.forEach(function (w, idx) {
        // Marker provinsi
        if (w.center && !isNaN(w.center[0]) && !isNaN(w.center[1])) {
            var markerProvinsi = L.marker(w.center, {
                icon: buatIconProvinsi(w),
                keyboard: false
            });
            markerProvinsi.bindTooltip(
                '<b>' + esc(w.nama) + '</b><br>' + w.campuses.length + ' kampus terdaftar',
                { direction: 'top', offset: [0, -18] }
            );
            markerProvinsi.on('click', function () {
                selectWilayah(idx, false);
            });
            layerProvinsi.addLayer(markerProvinsi);
            markersProvinsi[idx] = markerProvinsi;
        } else {
            markersProvinsi[idx] = null;
        }

        // Marker kampus
        w.campuses.forEach(function (kampus) {
            var lat = parseFloat(kampus.lat);
            var lng = parseFloat(kampus.lng);
            if (isNaN(lat) || isNaN(lng)) return;

            var markerKampus = L.marker([lat, lng], { icon: iconKampus });
            markerKampus.bindPopup(buatPopupKampus(kampus, w.nama), { maxWidth: 280 });
            layerKampus.addLayer(markerKampus);
        });
    });

    // ================================================
    // TOGGLE LAYER & MODE COMPACT
    // ================================================
    function updateLayer() {
        var z = map.getZoom();
        if (z >= ZOOM_THRESHOLD) {
            if (map.hasLayer(layerProvinsi)) map.removeLayer(layerProvinsi);
            if (!map.hasLayer(layerKampus)) layerKampus.addTo(map);
        } else {
            if (map.hasLayer(layerKampus)) map.removeLayer(layerKampus);
            if (!map.hasLayer(layerProvinsi)) layerProvinsi.addTo(map);
            paintSelected();
        }
        mapEl.classList.toggle('map-compact', mapEl.clientWidth < 700 && z < ZOOM_THRESHOLD);
    }

    layerProvinsi.addTo(map);
    updateLayer();

    map.on('zoomend', updateLayer);
    window.addEventListener('resize', updateLayer);

    // Tombol reset
    document.getElementById('map-reset').addEventListener('click', function () {
        selectedIndex = -1;
        map.closePopup();
        map.flyToBounds(boundsIndonesia, { duration: 0.9 });
        showHint();
        paintSelected();
    });

    // Pre-select dari query URL, misal: /?w=jawa-timur
    var preSlug = new URLSearchParams(window.location.search).get('w');
    var preIdx = preSlug ? wilayahList.findIndex(function (x) { return x.slug === preSlug; }) : -1;
    if (preIdx >= 0) {
        selectWilayah(preIdx, true);
        updateLayer();
    } else {
        showHint();
    }
})();
</script>
@endpush