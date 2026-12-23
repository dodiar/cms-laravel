# Laporan Verifikasi Staging & Kesiapan Rilis (`CMS-29`)

## 1. Identitas Rilis yang Diverifikasi
- **Commit teruji**: `6df2e057c3996aed3efcef7c870a727d2078afa4` (`main`, pasca-merge #44 / PR #57)
- **Tanggal verifikasi**: `2026-12-23`
- **Database testing terpisah**: `cms_laravel_testing` (MySQL 8.4.3 pada `127.0.0.1:3306`)
- **Penyimpanan media uji**: `Storage::fake('local')` pada suite otomatis dan direktori sementara terisolasi pada uji restore.

---

## 2. Hasil Build, Code Style, dan Suite Tes

| Pemeriksaan | Perintah | Hasil |
| --- | --- | --- |
| Build aset frontend (Vite + SweetAlert2) | `npm run build` | **Passed** (`public/build/manifest.json`, `admin.css`, `admin.js`, `public.css`, `public.js` terbentuk) |
| Formatting / Code Style | `php vendor/bin/pint --test app config database routes tests` | **Passed** |
| Full Automated Test Suite | `php artisan test` | **161 passed (2056 assertions)**, durasi `16.01s` |

### Cakupan Alur Utama yang Terverifikasi
- **Autentikasi & Keamanan**: login sesi web & Sanctum API, `throttle:auth-login` (`429`), akun nonaktif (`403` + pencabutan token/sesi), invalidasi sesi web saat reset password, proteksi CSRF (`419`), dan perlindungan admin aktif terakhir.
- **Role & Kepemilikan**: isolasi akses Admin, Editor, dan Author (`Policy` server-side + scope `visibleTo`), penolakan mutasi lintas-Author (`403`), dan penolakan non-Admin pada manajemen pengguna (`403`).
- **Konten, Publik, & Media**: siklus penuh draft (tanpa isi) → gagal publish tanpa isi → `Simpan & Publish` atomik → tampil di publik & API (`200`) + media cover (`/api/v1/media/{id}/file`) → soft delete (`404` publik, file fisik dipertahankan, relasi trash dipertahankan saat edit) → restore (`200` publik).
- **UI Admin & Aksesibilitas**: konfirmasi SweetAlert2 + toast flash, fallback `<details class="inline-confirm">` tanpa JavaScript, navigasi mobile tanpa JavaScript, pagination admin (`admin.components.pagination`) + penanganan `?page` di luar jangkauan, dan `skip-link`.

---

## 3. Pemeriksaan Log
- Pemeriksaan `storage/logs/laravel.log` setelah suite tes penuh selesai tidak menunjukkan error runtime tak terduga; satu-satunya entri `testing.ERROR` berasal dari simulasi kegagalan transaksi yang disengaja pada `AdminPagesTest::test_save_and_unpublish_rolls_back_all_changes_when_publication_step_fails`.

---

## 4. Verifikasi Backup dan Restore Terisolasi
Mengikuti prosedur pada [deployment-runbook.md](./deployment-runbook.md):
- **Sumber & Target Terisolasi**: `cms_laravel_stg_src` → `cms_laravel_stg_target` (MySQL 8.4.3) + direktori media sementara terpisah di `%TEMP%`.
- **Verifikasi Manifest Relatif (`SHA256SUMS`)**:
  - `MANIFEST_DB_OK=True`
  - `MANIFEST_MEDIA_OK=True`
- **Verifikasi Data & Berkas Hasil Restore**:
  - Baris tabel `posts` pada database target ter-restore utuh: `1 | Staging Verification Post | published`.
  - Berkas media `2026/12/staging-cover.png` tersedia utuh pada direktori hasil restore (`RESTORED_FILE_EXISTS=True`).
  - Seluruh database dan direktori sementara dibersihkan kembali setelah verifikasi.

---

## 5. Temuan, Keterbatasan, dan Peninjauan Pemilik
- **Temuan kritis**: Tidak ada masalah kritis yang belum tertangani.
- **Keterbatasan**:
  - Eksekusi verifikasi dilakukan pada environment lokal terisolasi (Windows + MySQL 8.4.3 + PHPUnit HTTP tests); apabila tersedia server staging remote terpisah, langkah deploy pada [deployment-runbook.md](./deployment-runbook.md) perlu dijalankan pada host staging tersebut sebelum peninjauan final di browser.
  - Aplikasi memakai `MEDIA_DISK=local` karena `league/flysystem-aws-s3-v3` belum disertakan di `composer.json`.

### Checklist Keputusan Rilis (Diisi Pemilik Proyek)
- [ ] Pemilik proyek meninjau tampilan publik & panel admin pada staging.
- [ ] Pemilik proyek menyetujui alur utama (login, CRUD konten, upload media, trash/restore, manajemen pengguna).
- [ ] Keputusan rilis produksi: **Disetujui / Ditunda** (catat tanggal dan persetujuan terpisah).
