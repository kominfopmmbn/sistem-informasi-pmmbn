---
title: Panduan Admin
subtitle: Sistem Informasi PMMBN
---

[TOC]

## Gambaran Sistem

Sistem Informasi PMMBN terdiri dari dua bagian:

| Bagian | Pengguna | Isi |
|---|---|---|
| **Situs publik** | Siapa saja, tanpa login | Beranda, profil organisasi, artikel (Berita & Opini), Program Unggulan, unduhan dokumen, statistik anggota per provinsi, formulir pendaftaran anggota, dan halaman KTA. |
| **Panel admin** (`/admin`) | Pengurus yang punya akun | Memeriksa pendaftaran, mengelola anggota dan KTA, mengisi konten situs publik, serta mengatur akun dan hak akses. |

Buku ini menjelaskan panel admin. Bab **Gambaran Sistem** untuk pengurus yang perlu memahami sistem secara garis besar. Bab-bab berikutnya berisi langkah kerja per menu untuk operator. Calon anggota punya buku terpisah: *Panduan Pendaftaran Anggota*.

> Semua nama, NIM, dan email di screenshot buku ini adalah **data fiktif**.

### Alur keanggotaan

1. **Pendaftaran.** Calon anggota mengisi formulir di situs publik dan memverifikasi emailnya dengan kode OTP. Hasilnya masuk sebagai **pengajuan aktivasi** berstatus *Menunggu Verifikasi*.
2. **Pemeriksaan.** Operator membuka pengajuan di menu **Aktivasi Anggota**, memeriksa data dan dokumen pendukung, lalu **Terima** atau **Tolak**.
3. **Diterima.** Sistem membuat data di **Master Anggota** beserta **KTA** bernomor otomatis, lalu mengirim email berisi tautan KTA ke anggota.
4. **Ditolak.** Sistem mengirim email berisi alasan penolakan dan tautan **Aktivasi Ulang** (berlaku 14 hari) agar pendaftar bisa memperbaiki data dan mengirim lagi.

Setiap perubahan status dicatat di **Riwayat Status Verifikasi**: siapa yang memproses dan kapan.

### KTA dan nomornya

- **Nomor otomatis** dibuat saat pengajuan diterima, dengan format **kode PW + 2 digit tahun + nomor urut 4 digit**. Nomor urut berjalan per tahun untuk **semua PW** bersama-sama. Contoh: `JATIM260001` adalah KTA otomatis pertama tahun 2026 (dari semua PW), milik anggota PW berkode `JATIM`; KTA berikutnya dari PW lain bernomor `...260002`. Nomor otomatis **tidak bisa diubah**.
- **Nomor manual** khusus untuk **anggota khusus**, diisi sendiri oleh operator di form anggota.
- Kode QR di KTA membuka KTA asli di situs, sehingga keabsahannya bisa dicek siapa saja. Anggota yang dihapus membuat KTA-nya tidak berlaku lagi.

### Hak akses

- Setiap akun punya satu **Peran** (role). Peran berisi kumpulan **izin**.
- Izin dibuat per menu dengan empat jenis: **view** (melihat), **create** (menambah), **update** (mengubah), **delete** (menghapus). Contoh: `members.view`, `member-activations.update`.
- Menu yang tidak diizinkan tidak tampil di sidebar. Karena itu, operator dengan izin terbatas hanya melihat sebagian menu. Screenshot di buku ini diambil dengan akun Administrator, jadi semua menu terlihat.
- Peran **Administrator** otomatis memiliki **semua izin**.
- Hanya Administrator yang boleh mengubah atau menghapus akun Administrator.
- Tidak ada yang bisa memberikan peran atau izin yang melebihi miliknya sendiri.
- Artikel punya dua izin tambahan: `articles.publish` (boleh **menerbitkan** artikel, serta mengubah/menghapus artikel yang sudah terbit; tanpa izin ini hanya tombol **Simpan Draft** yang tersedia) dan `articles.other` (boleh mengubah/menghapus artikel milik orang lain).

## Masuk dan Dashboard

1. Buka alamat situs ditambah `/admin`, misalnya `https://alamat-situs/admin`.
2. Isi **email** dan **password**, lalu klik **Masuk**.
3. Untuk keluar, klik foto profil di pojok kanan atas, lalu pilih **Log Out**.

![Halaman login](images/admin/01-login.png)

**Dashboard** menampilkan ringkasan: **Total Anggota**, **Aktivasi Pending**, **Perguruan Tinggi**, dan **Artikel Terbit**. Tabel **Aktivasi perlu ditindak** berisi pengajuan yang menunggu diperiksa. Klik ikon mata untuk membukanya (hanya tampil bagi akun dengan izin `member-activations.update`), atau **Lihat semua** untuk ke menu Aktivasi Anggota.

![Dashboard](images/admin/02-dashboard.png)

> Setelah password sebuah akun diganti, semua sesi login lama akun itu otomatis keluar dan harus login ulang.

## Menyiapkan Pimpinan Wilayah dan Kampus

**Lakukan ini sebelum memeriksa pendaftaran.** Pengajuan hanya bisa diterima bila perguruan tinggi pendaftar sudah masuk ke salah satu **Pimpinan Wilayah (PW)**, karena kode PW dipakai di nomor KTA.

### Menambah PW

Izin: `regional-leaders.create`

1. Buka menu **Pimpinan Wilayah**, klik tombol tambah.
2. Isi **Nama** (misalnya *PW Jawa Timur*) dan **Kode** (misalnya *JATIM*). Kode harus unik dan akan menjadi awalan nomor KTA. Mengubah kode di kemudian hari hanya berpengaruh pada KTA baru; nomor KTA yang sudah terbit tidak berubah.
3. Klik **Simpan**.

![Form Pimpinan Wilayah](images/admin/20-pw-form.png)

![Daftar Pimpinan Wilayah](images/admin/21-pw-daftar.png)

### Mengatur kampus milik PW

Izin: `regional-leaders.update` **dan** `colleges.update`

1. Di daftar Pimpinan Wilayah, klik tombol **Kelola kampus** pada baris PW.
2. Centang kampus yang masuk PW ini. Gunakan pencarian **Kampus atau kota**, filter **Provinsi**, atau tombol penyaring **Semua / Di PW ini / Belum ada PW / Di PW lain / Diubah**.
3. Bagian bawah menunjukkan jumlah perubahan yang belum disimpan. **Batalkan** mengembalikan semua centang.
4. Klik **Simpan**. Jika ada kampus yang dipindah dari PW lain atau dikeluarkan dari PW ini, sistem meminta konfirmasi lebih dulu.

Satu kampus hanya bisa berada di satu PW.

![Mencentang kampus untuk PW](images/admin/22-pw-kelola-kampus.png)

![Kampus tersimpan](images/admin/23-pw-kampus-tersimpan.png)

## Memeriksa Pendaftaran (Aktivasi Anggota)

Menu: **Anggota → Aktivasi Anggota**.

| Kebutuhan | Izin |
|---|---|
| Melihat daftar pengajuan | `member-activations.view` |
| Membuka, menerima, dan menolak pengajuan | `member-activations.update` |
| Menghapus pengajuan | `member-activations.delete` |
| Mencari bebas di tabel saran anggota | `members.view` (tanpa izin ini, tabel saran hanya menampilkan anggota dengan NIM atau email yang sama) |
| Membuka data anggota lewat tautan **Master Anggota** | `members.update` |

### Daftar pengajuan

Cari dengan **NIM / nama / email** atau saring berdasarkan **Status**, lalu klik **Terapkan**. Kolom status menunjukkan *Menunggu Verifikasi*, *Terverifikasi*, atau *Ditolak*. Pengajuan yang sudah diterima punya tautan **Master Anggota** menuju data anggotanya.

![Daftar aktivasi anggota](images/admin/03-aktivasi-daftar.png)

### Memeriksa satu pengajuan

Klik ikon **Edit** (pensil) pada baris pengajuan. Halaman ini berisi:

- **Data pendaftar.** Bisa dikoreksi langsung, lalu klik **Simpan**.
- **Dokumen pendukung.** Klik nama berkas untuk membukanya, **Hapus** untuk membuangnya, atau unggah berkas tambahan.
- **Riwayat Status Verifikasi.**
- **Tabel saran anggota.** Berisi anggota lama yang datanya mirip dengan pendaftar.
- Tombol **Terima** dan **Tolak** (hanya tampil selama status masih *Menunggu Verifikasi*).

![Halaman pemeriksaan pengajuan](images/admin/04-aktivasi-detail.png)

### Menerima pengajuan

1. Periksa **tabel saran anggota** di bawah halaman.
   - Bila pendaftar ternyata **anggota lama** yang sudah ada di Master Anggota, pilih anggota tersebut di tabel. Data anggota lama itu akan diperbarui, bukan dibuat dobel.
   - Bila tabel bertuliskan *"Data Member Tidak Ditemukan…"*, berarti pendaftar adalah anggota baru.
2. Klik **Terima**, lalu konfirmasi.
3. Muncul pesan **"Anggota berhasil diaktivasi."** Data anggota dan KTA otomatis dibuat, dan email berisi tautan KTA dikirim ke anggota.

![Tabel saran anggota](images/admin/05-aktivasi-saran-anggota.png)

![Pengajuan berhasil diterima](images/admin/06-aktivasi-diterima.png)

Pengajuan **ditolak sistem** (tidak bisa diterima) bila:

- Ada data wajib yang kosong (semua kolom kecuali dokumen pendukung). Lengkapi lewat form di atas lalu **Simpan**.
- Pendaftar memilih kampus **"Lainnya"** atau kampusnya **belum punya PW**. Pilih kampus yang benar di form, atau atur kampusnya di menu Pimpinan Wilayah.
- **NIM atau email sudah dipakai anggota lain** (termasuk yang sudah dihapus). Pilih anggota itu di tabel saran bila memang orang yang sama, atau perbaiki datanya.
- Pendaftar **mengirim ulang formulir** atau operator lain sudah memprosesnya saat Anda sedang memeriksa. Periksa data terbaru di halaman, lalu proses lagi.

### Peringatan NIM ganda

Jika NIM pengajuan juga dipakai pengajuan lain, muncul kotak kuning **"NIM ini juga dipakai pengajuan lain. Pastikan pemiliknya sebelum menerima"** beserta daftar pengajuan tersebut. Hubungi pendaftar bila perlu sebelum memutuskan.

![Peringatan NIM ganda](images/admin/08-aktivasi-nim-ganda.png)

![Gagal diterima karena NIM sudah dipakai anggota](images/admin/09-aktivasi-gagal-nim-dipakai.png)

### Menolak pengajuan

1. Klik **Tolak**.
2. Tulis **Alasan ditolak** dengan jelas dan singkat (maksimal 255 karakter). Alasan ini dikirim ke email pendaftar.
3. Klik **Tolak**, lalu konfirmasi.

Pendaftar menerima email penolakan berisi tombol **Aktivasi Ulang**. Bila ia mengirim ulang, pengajuan kembali berstatus *Menunggu Verifikasi*.

![Menolak pengajuan](images/admin/07-aktivasi-tolak.png)

![Daftar setelah diproses](images/admin/10-aktivasi-daftar-status.png)

## Master Anggota dan KTA

Menu: **Anggota → Master Anggota**. Izin: `members.view` / `create` / `update` / `delete`.

### Daftar anggota

Cari dengan **NIM / nama / email** atau saring **Status verifikasi**. Anggota berstatus terverifikasi adalah anggota yang sudah punya KTA. Ikon di kolom aksi: buka KTA, **Detail**, **Edit**, **Hapus**.

![Daftar anggota](images/admin/11-anggota-daftar.png)

### Detail anggota

Halaman detail menampilkan pratinjau KTA, nomor KTA dan jenisnya (otomatis/manual), tombol **Buka PDF** untuk mencetak KTA, kontak (email dan tombol **WhatsApp**), kelengkapan data, data diri, pendidikan & organisasi, domisili, dan dokumen pendukung. Bila ada data atau dokumen yang belum lengkap, halaman ini menunjukkannya dengan tautan **Lengkapi data**.

![Detail anggota](images/admin/12-anggota-detail.png)

![Tampilan KTA (tombol Buka PDF membuka versi PDF siap cetak)](images/admin/15-kta.png)

### Menambah atau mengubah anggota

1. Klik tombol tambah (atau **Edit** / **Ubah** untuk anggota yang ada).
2. Isi data diri, data kampus, dan dokumen pendukung.
3. **Anggota khusus:** centang **Anggota khusus (input nomor KTA manual)**, lalu isi **Nomor KTA** sendiri. Anggota khusus langsung terverifikasi.
4. Klik **Simpan**.

Anggota yang ditambah manual **tanpa** mencentang anggota khusus belum punya KTA dan berstatus belum terverifikasi. KTA otomatis hanya dibuat lewat penerimaan pengajuan di menu Aktivasi Anggota.

Anggota yang KTA-nya bernomor otomatis menampilkan **Nomor KTA** dalam keadaan terkunci, dan pilihan anggota khusus tidak tersedia.

![Form ubah anggota](images/admin/13-anggota-ubah.png)

![Nomor KTA otomatis terkunci](images/admin/14-anggota-kta-terkunci.png)

> **Dokumen pendukung berisi data pribadi.** Dokumen hanya bisa dibuka dari panel admin oleh akun yang berizin. Jangan mengunduh lalu menyebarkannya.

### Menghapus anggota

Klik **Hapus** di daftar anggota, lalu konfirmasi. KTA anggota itu langsung tidak berlaku: tautan dan kode QR-nya tidak bisa dibuka lagi. NIM dan email anggota yang dihapus tetap tidak bisa dipakai untuk menerima pengajuan baru.

## Konten Situs Publik

Semua menu konten memakai pola yang sama:

1. Buka menu, lalu klik tombol **Tambah …** di kanan atas untuk menambah.
2. Isi form dan klik **Simpan**. Pesan berhasil muncul di bagian atas halaman.
3. Di daftar, ikon **Edit** (pensil) untuk mengubah dan **Hapus** (tempat sampah) untuk menghapus, dengan konfirmasi.

Contoh lengkapnya memakai menu **Dokumen**. Menu lain cukup dijelaskan bagian khususnya.

### Dokumen

Izin: `documents.*`. Berkas di sini tampil di halaman **Download** situs publik.

1. Buka **Dokumen**, klik tambah.
2. Isi **Judul** dan pilih **Berkas**.
3. Klik **Simpan**.

![Daftar dokumen](images/admin/32-dokumen-daftar.png)

![Form dokumen](images/admin/33-dokumen-form.png)

![Dokumen tersimpan](images/admin/34-dokumen-tersimpan.png)

### Artikel (Berita & Opini)

Izin: `articles.*`, ditambah `articles.publish` dan `articles.other` (lihat bab Gambaran Sistem → Hak akses).

- Kolom: **Judul**, **Subjudul**, **Penulis**, **Kategori** (Berita/Opini), **Waktu publikasi**, **Tag**, gambar sampul, dan isi artikel.
- Isi artikel ditulis dengan editor teks (tebal, miring, judul, daftar, tautan, gambar).
- Tombol **Simpan** menerbitkan artikel (hanya tampil bagi akun dengan izin `articles.publish`). Waktu publikasi dan isi artikel wajib diisi. Artikel tampil di situs mulai waktu publikasi itu, sehingga waktu di masa depan berarti terbit terjadwal.
- Tombol **Simpan Draft** menyimpan tanpa menerbitkan (berstatus **Draf**, tidak tampil di situs). Waktu publikasi boleh dikosongkan.
- Artikel bisa **diarsipkan** agar tidak tampil tanpa dihapus, dan dibatalkan arsipnya kapan saja. Filter **Status** di daftar memisahkan artikel aktif dan arsip.

![Daftar artikel](images/admin/30-artikel-daftar.png)

![Form artikel](images/admin/31-artikel-form.png)

### Perguruan Tinggi

Izin: `colleges.*`. Kolom: **Nama perguruan tinggi**, **Provinsi**, **Kota / Kabupaten**, **Pimpinan wilayah**, dan **Lokasi di peta** (**Latitude** dan **Longitude**). Daftar kampus ini muncul sebagai pilihan di formulir pendaftaran.

![Daftar perguruan tinggi](images/admin/35-kampus-daftar.png)

![Form perguruan tinggi](images/admin/36-kampus-form.png)

### Program Unggulan

Izin: `programs.*`. Kolom: **Judul**, **Deskripsi singkat**, gambar sampul, **Judul bagian** dan **Isi** (penjelasan program), tujuan program, **Tambah gambar galeri**, **Urutan tampil**, dan status aktif.

![Daftar program unggulan](images/admin/37-program-daftar.png)

![Form program unggulan](images/admin/38-program-form.png)

### Banner (popup situs)

Izin: `banners.*`. Banner aktif tampil sebagai **popup** di halaman situs publik. Jika ada beberapa, banner tampil bergantian.

- **Judul** dan gambar banner.
- **Link form pendaftaran**: tujuan tombol *Daftar Sekarang* di popup. Kosongkan bila banner hanya gambar.
- **Aktif**: tampil di popup website atau tidak.
- **Urutan tampil**: makin kecil makin awal.
- **Parameter link** dan **Link untuk dibagikan**: tautan khusus yang membuka situs dengan banner ini sebagai popup pertama, dan selalu muncul walau pengunjung sudah pernah menutupnya. Klik **Salin** untuk menyalin tautan, lalu bagikan di media sosial.

Pengunjung yang sudah menutup popup tidak melihatnya lagi selama tab browser itu masih terbuka, kecuali lewat tautan khusus tadi.

![Form banner](images/admin/39-banner-form.png)

![Daftar banner](images/admin/40-banner-daftar.png)

## Pengguna dan Hak Akses

### Users

Menu: **Authorization → Users**. Izin: `users.*`.

1. Klik tambah. Isi **Nama**, **Email**, **Password**, **Konfirmasi password**, dan pilih **Peran**.
2. Klik **Simpan**.
3. Untuk mengganti password, buka **Edit** akun lalu isi password baru. Kosongkan bila tidak ingin mengganti. Sesi login lama akun itu otomatis keluar.

![Daftar user](images/admin/50-user-daftar.png)

![Form user](images/admin/51-user-form.png)

### Peran

Menu: **Authorization → Peran**. Izin: `roles.*`.

1. Klik tambah. Isi **Nama peran**.
2. Centang izin yang diberikan. Izin dikelompokkan per menu. **Semua di grup** mencentang satu menu sekaligus, **Pilih semua** mencentang seluruh izin.
3. Klik **Simpan**.

Saran pembagian peran: *Operator Keanggotaan* (aktivasi + anggota), *Redaksi* (artikel + dokumen + program + banner), dan Administrator untuk pengelola sistem.

![Daftar peran](images/admin/52-role-daftar.png)

![Form peran dan izin](images/admin/53-role-form.png)

## Data Wilayah

Menu: **Data Wilayah → Provinsi**, **Kota / kabupaten**, **Kecamatan**, **Desa / kelurahan**. Izin: `provinces.*`, `cities.*`, `districts.*`, `villages.*`.

Data wilayah Indonesia sudah terisi lengkap dan dipakai oleh formulir pendaftaran, data anggota, dan data kampus. Biasanya menu ini **tidak perlu diubah**.

- Kode wilayah dibuat otomatis saat menambah wilayah baru dan tidak bisa diketik manual.
- Kota/kabupaten, kecamatan, dan desa/kelurahan bisa **dipindah** ke induk lain (misalnya kecamatan dipindah ke kota lain). Pemindahan memberi kode baru, dan semua data anggota, pendaftar, serta kampus yang memakai wilayah itu ikut diperbarui otomatis. Lakukan hanya bila memang ada pemekaran atau kesalahan data.
- Wilayah yang masih punya wilayah di bawahnya tidak bisa dihapus (misalnya provinsi yang masih punya kota/kabupaten).
- Jangan menghapus atau mengganti nama wilayah yang sudah dipakai anggota tanpa alasan kuat, karena alamat anggota dan statistik ikut berubah.

![Daftar provinsi](images/admin/60-wilayah-provinsi.png)

## Pesan yang Sering Muncul

| Pesan | Arti dan solusi |
|---|---|
| Perguruan tinggi belum punya Pimpinan wilayah — atur di data perguruan tinggi. | Kampus pendaftar belum masuk PW. Atur di **Pimpinan Wilayah → Kelola kampus**. |
| Lengkapi semua data anggota (kecuali dokumen pendukung) terlebih dahulu sebelum menerima aktivasi. | Ada kolom wajib yang kosong. Pesan ini juga muncul bila pendaftar memilih kampus **"Lainnya"**: pilih kampus yang terdaftar di kolom **Perguruan tinggi**. Lengkapi di form pengajuan, **Simpan**, lalu **Terima**. |
| NIM atau email sudah dipakai anggota lain (termasuk yang terhapus)… | Pilih anggota tersebut di tabel saran bila orang yang sama, atau perbaiki NIM/email. |
| Pengajuan ini sudah berubah atau sudah diproses. Periksa kembali data terbaru sebelum memutuskan. | Pendaftar mengirim ulang atau operator lain sudah memproses. Periksa data terbaru, lalu proses lagi. |
| Provinsi tidak dapat dihapus karena masih memiliki kota/kabupaten. | Hapus atau pindahkan dulu wilayah di bawahnya. |
| Menu tidak muncul atau halaman menolak akses | Peran akun Anda tidak punya izinnya. Minta Administrator menambahkan izin. |
