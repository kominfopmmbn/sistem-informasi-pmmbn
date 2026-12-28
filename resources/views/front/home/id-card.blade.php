<!-- ID CARD -->
<section class="py-5">
    <div class="container">
        <div class="bg-white rounded-4 shadow-sm p-4 p-lg-5 border">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-4 mb-lg-0">
                    <h2 class="fw-bold text-brand mb-3">Identitas Resmi Anggota</h2>
                    <p class="text-muted mb-4">Setiap anggota resmi akan mendapatkan Kartu Tanda Anggota (KTA) sebagai
                        identitas dan bentuk komitmen dalam menjalankan visi dan misi organisasi.</p>
                    <a href="{{ route('about.member-activation.index') }}" class="btn btn-brand">Aktivasi Sekarang</a>
                </div>
                <div class="col-lg-6 text-center">
                    <img loading="lazy" src="{{ asset('assets-front-pages/img/kta.png') }}"
                        alt="Kartu Tanda Anggota"
                        class="img-fluid"
                        style="width: 100%; filter: drop-shadow(0 8px 16px rgba(0,0,0,0.25));">
                </div>
            </div>
        </div>
    </div>
</section>
