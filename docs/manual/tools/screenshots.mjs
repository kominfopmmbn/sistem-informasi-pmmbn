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

const PHONE = { viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true };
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
        await cta.scrollIntoViewIfNeeded();
        await page.evaluate(() => window.scrollBy(0, -200));
        await snap('01-beranda-aktivasi');
    }

    await page.goto(`${BASE}/about/member-activation`);
    const form = page.locator('#member-form');

    if (dir) {
        await form.scrollIntoViewIfNeeded();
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
        await snap('06-data-diri-terisi', form);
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
    await snap('08-data-akademik-terisi', form);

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

const mode = process.argv[2] ?? 'all';
const browser = await chromium.launch({ channel: 'chrome' });
try {
    if (mode === 'pendaftaran' || mode === 'all') {
        await pendaftaran(browser);
    }
} finally {
    await browser.close();
}
