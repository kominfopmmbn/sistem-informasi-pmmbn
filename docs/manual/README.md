# Manual book

Sumber dua PDF untuk serah terima: `panduan-admin.md` (internal: pengurus + operator) dan
`panduan-pendaftaran-anggota.md` (boleh disebar ke calon anggota). Hasil build ada di `dist/` (tidak di-commit).

```bash
(cd docs/manual/tools && npm install)   # sekali: Playwright, memakai Google Chrome terpasang
docs/manual/tools/demo.sh reset         # database demo `pmmbn_manual` + storage di docs/manual/.demo (bukan `pmmbn`)
docs/manual/tools/demo.sh shots all     # ambil ulang screenshot: pendaftaran | admin | all
php docs/manual/tools/build.php         # Markdown → PDF di docs/manual/dist/
```

Revisi teks cukup edit `.md` lalu jalankan `build.php`. Screenshot perlu diambil ulang hanya bila tampilan aplikasi berubah;
`shots` selalu dijalankan setelah `reset` (skrip mengisi formulir dan memproses pengajuan dari database kosong).
