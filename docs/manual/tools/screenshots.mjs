// Mengambil screenshot manual book dari instance demo (lihat demo.sh).
// Pemakaian (dari docs/manual/tools): node screenshots.mjs pendaftaran|admin|all
// Prasyarat: `demo.sh reset` sudah dijalankan dan `demo.sh serve` sedang berjalan.
import { chromium } from 'playwright';
import { mkdirSync, readFileSync, existsSync, mkdtempSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const BASE = 'http://127.0.0.1:8123';
const MANUAL = join(dirname(fileURLToPath(import.meta.url)), '..');
const LOG = join(MANUAL, '.demo/storage/logs/laravel.log');
const ADMIN = { email: 'admin@contoh.test', password: 'ManualDemo2026!' };

const PHONE = { viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'id-ID' };
const DESKTOP = { viewport: { width: 1366, height: 768 }, deviceScaleFactor: 1 };

// Semua data fiktif. Andi sengaja memakai NIM yang sama dengan Budi untuk menampilkan peringatan NIM ganda.
const APPLICANTS = [
    { name: 'Budi Contoh', gender: 'Laki-laki', nim: 'DEMO0001', email: 'budi@contoh.test', phone: '081200000001', college: 'Universitas Airlangga' },
    { name: 'Siti Contoh', gender: 'Perempuan', nim: 'DEMO0002', email: 'siti@contoh.test', phone: '081200000002', collegeOther: 'Politeknik Contoh Surabaya' },
    { name: 'Andi Contoh', gender: 'Laki-laki', nim: 'DEMO0001', email: 'andi@contoh.test', phone: '081200000003', college: 'Institut Teknologi Sepuluh Nopember' },
];

function imageDir(name) {
    const dir = join(MANUAL, 'images', name);
    mkdirSync(dir, { recursive: true });
    return dir;
}

async function shot(target, dir, name, options = {}) {
    await target.screenshot({ path: join(dir, `${name}.png`), animations: 'disabled', ...options });
    console.log(`  ${name}.png`);
}

/** Gulir sampai elemen tepat di bawah navbar sticky (scrollIntoView menaruhnya di balik navbar). */
async function scrollBelowNavbar(page, locator) {
    await locator.evaluate((el) => {
        const navbar = document.querySelector('.main-navbar')?.offsetHeight ?? 0;
        window.scrollTo(0, el.getBoundingClientRect().top + window.scrollY - navbar - 16);
    });
}

/** Potong satu bagian halaman selebar layar penuh (jarak tepi tetap terlihat, skala sama dengan screenshot lain). */
async function sectionShot(page, locator, dir, name) {
    const top = await locator.evaluate((el) => el.getBoundingClientRect().top + window.scrollY);
    const { height } = await locator.boundingBox();
    const width = page.viewportSize().width;
    await shot(page, dir, name, { fullPage: true, clip: { x: 0, y: Math.max(0, top - 16), width, height: height + 32 }, style: '.main-navbar { visibility: hidden; }' });
}

/** Buka Select2 milik <select id>, ketik query, dan pilih opsi yang memuat `text` (tanpa pilih bila pick=false). */
async function select2(page, id, query, text, pick = true) {
    await page.locator(`#${id} + .select2`).click();
    const search = page.locator('.select2-container--open .select2-search__field');
    if (query !== null) {
        await search.fill(query);
    }
    const option = page.locator('.select2-results__option', { hasText: text }).first();
    await option.waitFor();
    if (pick) {
        await option.click();
    }
}

/** Kode OTP terbaru yang ditulis ke log setelah posisi `offset` (MAIL_MAILER=log). */
function latestOtp(offset) {
    const log = existsSync(LOG) ? readFileSync(LOG, 'utf8').slice(offset) : '';
    const codes = [...log.matchAll(/kode OTP berikut:\s*(?:<\/p>\s*<p[^>]*>)?\s*(\d{6})/g)].map((m) => m[1]);
    if (codes.length === 0) {
        throw new Error(`OTP tidak ditemukan di ${LOG}. Pastikan MAIL_MAILER=log dan QUEUE_CONNECTION=sync.`);
    }
    return codes.at(-1);
}

const logSize = () => (existsSync(LOG) ? readFileSync(LOG, 'utf8').length : 0);

/** PDF dokumen pendukung fiktif, dibuat saat dijalankan (tanpa berkas biner di repo). */
async function fakeDocument(browser, applicant) {
    const page = await browser.newPage();
    await page.setContent(`<h1>Kartu Tanda Mahasiswa</h1><p>${applicant.name} — NIM ${applicant.nim}</p><p><b>DOKUMEN CONTOH (FIKTIF)</b></p>`);
    const file = join(mkdtempSync(join(tmpdir(), 'manual-')), `ktm-${applicant.nim.toLowerCase()}.pdf`);
    await page.pdf({ path: file, format: 'A6' });
    await page.close();
    return file;
}

/** Mengisi dan mengirim formulir aktivasi. `dir` null = tanpa screenshot. */
async function register(browser, applicant, dir) {
    const context = await browser.newContext(PHONE);
    const page = await context.newPage();
    const snap = (name, target = page, options = {}) => (dir ? shot(target, dir, name, options) : null);

    if (dir) {
        await page.goto(`${BASE}/`);
        const cta = page.getByRole('link', { name: 'Aktivasi Sekarang' });
        await scrollBelowNavbar(page, cta.locator('xpath=ancestor::section'));
        await page.waitForLoadState('networkidle');
        await page.waitForTimeout(500);
        await snap('01-beranda-aktivasi');
    }

    await page.goto(`${BASE}/about/member-activation`);
    const form = page.locator('#member-form');

    if (dir) {
        await scrollBelowNavbar(page, form);
        await snap('02-form-data-diri');
        await page.click('#btn-step-next');
        await page.waitForTimeout(600);
        await snap('03-wajib-diisi');
    }

    await page.fill('#member_full_name', applicant.name);
    await select2(page, 'member_gender_id', null, applicant.gender);
    if (dir) {
        await select2(page, 'member_place_of_birth_code', 'surabaya', 'KOTA SURABAYA', false);
        await snap('04-pilih-tempat-lahir');
        await page.locator('.select2-results__option', { hasText: 'KOTA SURABAYA' }).first().click();
    } else {
        await select2(page, 'member_place_of_birth_code', 'surabaya', 'KOTA SURABAYA');
    }
    await page.fill('#member_date_of_birth', '2004-05-17');
    await page.fill('#member_email', applicant.email);
    await page.fill('#member_phone_number', applicant.phone);
    await page.fill('#member_address', 'Jl. Contoh No. 1 (alamat fiktif)');
    if (dir) {
        await select2(page, 'member_village_code', 'ketintang', 'KETINTANG', false);
        await snap('05-pilih-desa');
        await page.locator('.select2-results__option', { hasText: 'KETINTANG' }).first().click();
        await sectionShot(page, form, dir, '06-data-diri-terisi');
    } else {
        await select2(page, 'member_village_code', 'ketintang', 'KETINTANG');
    }

    await page.click('#btn-step-next');
    await page.fill('#member_nim', applicant.nim);
    if (applicant.collegeOther) {
        await select2(page, 'member_college_id', null, 'Lainnya');
        await page.fill('#member_college_other', applicant.collegeOther);
    } else if (dir) {
        await select2(page, 'member_college_id', 'airlangga', applicant.college, false);
        await snap('07-pilih-kampus');
        await page.locator('.select2-results__option', { hasText: applicant.college }).first().click();
    } else {
        await select2(page, 'member_college_id', null, applicant.college);
    }

    // Dropzone melepas input file-nya dari DOM; pakai file chooser yang muncul saat area diklik.
    const document = await fakeDocument(browser, applicant);
    const [chooser] = await Promise.all([page.waitForEvent('filechooser'), page.click('#member-supporting-dropzone')]);
    await chooser.setFiles(document);
    await page.waitForTimeout(500);
    if (dir) await sectionShot(page, form, dir, '08-data-akademik-terisi');

    const offset = logSize();
    await page.click('#btn-register');
    const modal = page.locator('#member-activation-verification-email-modal');
    await modal.waitFor({ state: 'visible' });
    await page.fill('#otp', latestOtp(offset));
    await snap('09-kode-otp');

    await page.click('#btn-verify');
    await page.locator('.member-success-card').waitFor();
    await page.locator('.member-success-card').scrollIntoViewIfNeeded();
    await snap('10-pendaftaran-berhasil');

    await context.close();
}

async function pendaftaran(browser) {
    const dir = imageDir('pendaftaran');
    console.log('Pendaftaran:');
    await register(browser, APPLICANTS[0], dir);
    for (const applicant of APPLICANTS.slice(1)) {
        await register(browser, applicant, null);
        console.log(`  (pengajuan ${applicant.name} terkirim)`);
    }
}

/** Gambar PNG fiktif (untuk banner), dibuat saat dijalankan. */
async function fakeImage(browser, label) {
    const page = await browser.newPage({ viewport: { width: 1200, height: 600 } });
    await page.setContent(`<body style="margin:0;display:flex;align-items:center;justify-content:center;height:100vh;background:#6b0f0f;color:#fff;font:bold 64px sans-serif">${label}</body>`);
    const file = join(mkdtempSync(join(tmpdir(), 'manual-')), 'banner-contoh.png');
    await page.screenshot({ path: file });
    await page.close();
    return file;
}

/** Klik link "Edit" pada baris tabel yang memuat `text`. */
async function openRow(page, text, title = 'Edit') {
    await page.locator('tr', { hasText: text }).first().locator(`a[title="${title}"]`).click();
    await page.waitForLoadState('networkidle');
}

async function admin(browser) {
    const dir = imageDir('admin');
    const context = await browser.newContext(DESKTOP);
    const page = await context.newPage();
    page.on('dialog', (dialog) => dialog.accept()); // konfirmasi "Terima/Tolak/Hapus ...?"
    const snap = (name, options = {}) => shot(page, dir, name, options);
    const visit = async (path) => {
        await page.goto(`${BASE}/admin/${path}`);
        await page.waitForLoadState('networkidle');
    };
    console.log('Admin:');

    // Login & dashboard
    await page.goto(`${BASE}/admin/login`);
    await page.fill('input[name="email"]', ADMIN.email);
    await page.fill('input[name="password"]', ADMIN.password);
    await snap('01-login');
    await page.click('button[type="submit"]');
    await page.waitForURL(`${BASE}/admin`);
    await page.waitForLoadState('networkidle');
    await snap('02-dashboard');

    // Pimpinan Wilayah + kampusnya (syarat menerima aktivasi)
    await visit('regional-leaders/create');
    await page.fill('#regional_leader_name', 'PW Jawa Timur');
    await page.fill('#regional_leader_code', 'JATIM');
    await snap('20-pw-form');
    await page.click('.content-wrapper button[type="submit"]');
    await page.waitForLoadState('networkidle');
    await snap('21-pw-daftar');
    await visit('regional-leaders');
    await page.locator('tr', { hasText: 'PW Jawa Timur' }).first().locator('a[href$="/colleges"]').click();
    await page.waitForLoadState('networkidle');
    for (const college of ['Universitas Airlangga', 'Institut Teknologi Sepuluh Nopember']) {
        await page.locator('tr.is-college', { hasText: college }).locator('input[data-college]').check();
    }
    await snap('22-pw-kelola-kampus');
    await page.click('#pw-colleges-save');
    // Modal konfirmasi hanya muncul pada kasus tertentu (mis. kampus pindah dari PW lain).
    const confirm = page.locator('#pw-colleges-confirm');
    if (await confirm.waitFor({ state: 'visible', timeout: 2000 }).then(() => true, () => false)) {
        await page.click('#pw-colleges-confirm-save');
    }
    await page.waitForLoadState('networkidle');
    await snap('23-pw-kampus-tersimpan');

    // Aktivasi anggota: terima Budi, tolak Siti, Andi tetap menunggu (NIM sama dengan Budi)
    await visit('member-activations');
    await snap('03-aktivasi-daftar');
    await openRow(page, 'Budi Contoh');
    await snap('04-aktivasi-detail', { fullPage: true });
    await page.locator('.datatables-basic').scrollIntoViewIfNeeded();
    await page.waitForTimeout(800);
    await snap('05-aktivasi-saran-anggota');
    await page.click('button:has-text("Terima")');
    await page.waitForLoadState('networkidle');
    await snap('06-aktivasi-diterima');

    await visit('member-activations');
    await openRow(page, 'Siti Contoh');
    await page.click('button[data-bs-target="#rejectModal"]');
    await page.locator('#rejectModal').waitFor({ state: 'visible' });
    await page.fill('#rejectModal textarea[name="notes"]', 'Perguruan tinggi belum terdaftar, mohon pilih kampus dari daftar (contoh).');
    await page.waitForTimeout(400);
    await snap('07-aktivasi-tolak');
    await page.click('#rejectModal button[type="submit"]');
    await page.waitForLoadState('networkidle');

    await visit('member-activations');
    await openRow(page, 'Andi Contoh');
    await snap('08-aktivasi-nim-ganda');
    await page.click('button:has-text("Terima")');
    await page.waitForLoadState('networkidle');
    await snap('09-aktivasi-gagal-nim-dipakai');
    await visit('member-activations');
    await snap('10-aktivasi-daftar-status');

    // Anggota & KTA
    await visit('members');
    await snap('11-anggota-daftar');
    await openRow(page, 'Budi Contoh', 'Detail');
    await page.waitForTimeout(1000);
    await snap('12-anggota-detail', { fullPage: true });
    const ktaHref = await page.locator('a[href*="/kta/"]').first().getAttribute('href');
    await visit('members');
    await openRow(page, 'Budi Contoh');
    await snap('13-anggota-ubah', { fullPage: true });
    await page.locator('#member_kta_number').scrollIntoViewIfNeeded();
    await page.evaluate(() => window.scrollBy(0, 150));
    await snap('14-anggota-kta-terkunci');

    await page.goto(`${ktaHref}?type=view`);
    await shot(page.locator('.card').first(), dir, '15-kta');
    const phone = await browser.newContext(PHONE);
    const phonePage = await phone.newPage();
    await phonePage.goto(`${ktaHref}?type=view`);
    await shot(phonePage.locator('.card').first(), imageDir('pendaftaran'), '11-kta');
    await phone.close();

    // Konten
    await visit('articles');
    await snap('30-artikel-daftar');
    await visit('articles/create');
    await snap('31-artikel-form', { fullPage: true });
    await visit('documents');
    await snap('32-dokumen-daftar');
    await visit('documents/create');
    await page.fill('#document_title', 'Contoh Dokumen');
    await page.setInputFiles('#document_file', await fakeDocument(browser, APPLICANTS[0]));
    await snap('33-dokumen-form');
    await page.click('.content-wrapper button[type="submit"]');
    await page.waitForLoadState('networkidle');
    await snap('34-dokumen-tersimpan');
    await visit('colleges');
    await snap('35-kampus-daftar');
    await visit('colleges/create');
    await snap('36-kampus-form', { fullPage: true });
    await visit('programs');
    await snap('37-program-daftar');
    await visit('programs/create');
    await snap('38-program-form', { fullPage: true });
    await visit('banners/create');
    await page.fill('#title', 'Pendaftaran Anggota Dibuka');
    await page.setInputFiles('#banner_image', await fakeImage(browser, 'BANNER CONTOH'));
    await snap('39-banner-form', { fullPage: true });
    await page.click('.content-wrapper button[type="submit"]');
    await page.waitForLoadState('networkidle');
    await visit('banners');
    await snap('40-banner-daftar');

    // Pengguna & hak akses
    await visit('users');
    await snap('50-user-daftar');
    await visit('users/create');
    await snap('51-user-form');
    await visit('roles');
    await snap('52-role-daftar');
    await visit('roles/create');
    await snap('53-role-form', { fullPage: true });

    // Data wilayah
    await visit('provinces');
    await snap('60-wilayah-provinsi');

    await context.close();
}

const mode = process.argv[2] ?? 'all';
if (!['pendaftaran', 'admin', 'all'].includes(mode)) {
    console.error(`Mode tidak dikenal: ${mode}. Pakai pendaftaran, admin, atau all.`);
    process.exit(1);
}
const browser = await chromium.launch({ channel: 'chrome' });
try {
    if (mode === 'pendaftaran' || mode === 'all') {
        await pendaftaran(browser);
    }
    if (mode === 'admin' || mode === 'all') {
        await admin(browser);
    }
} finally {
    await browser.close();
}
