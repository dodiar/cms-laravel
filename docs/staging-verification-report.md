# Laporan Verifikasi Staging & Kesiapan Rilis (`CMS-29`)

> **Status Keseluruhan**: Verifikasi build, tes otomatis lokal, dan **uji restore full-stack terisolasi** sudah selesai. **Deployment ke server staging remote dan peninjauan pemilik proyek berstatus BELUM SELESAI** (menunggu eksekusi pada host staging dan persetujuan pemilik).

---

## 1. Identitas Kode yang Diuji Secara Lokal
- **Commit teruji lokal**: `6df2e057c3996aed3efcef7c870a727d2078afa4` (`main`, pasca-merge #44 / PR #57)
- **Tanggal verifikasi lokal**: `2026-12-23`
- **Database testing terpisah**: `cms_laravel_testing` (MySQL 8.4.3 pada `127.0.0.1:3306`)
- **Penyimpanan media uji**: `Storage::fake('local')` pada suite otomatis; direktori sementara terisolasi di `%TEMP%` pada uji restore.

---

## 2. Hasil Build, Code Style, dan Suite Tes Otomatis (Lokal)

| Pemeriksaan | Perintah | Hasil |
| --- | --- | --- |
| Build aset frontend (Vite + SweetAlert2) | `npm run build` | **Passed** (`public/build/manifest.json`, `admin.css`, `admin.js`, `public.css`, `public.js` terbentuk) |
| Formatting / Code Style | `php vendor/bin/pint --test app config database routes tests` | **Passed** |
| Full Automated Test Suite | `php artisan test` | **161 passed (2056 assertions)**, durasi `16.01s` |

---

## 3. Pemeriksaan Log
- Pemeriksaan `storage/logs/laravel.log` setelah suite tes penuh selesai tidak menunjukkan error runtime tak terduga; satu-satunya entri `testing.ERROR` berasal dari simulasi kegagalan transaksi yang disengaja pada `AdminPagesTest::test_save_and_unpublish_rolls_back_all_changes_when_publication_step_fails`.

---

## 4. Verifikasi Backup dan Restore Terisolasi (Sesuai Runbook §5.1)
Uji backup dan restore penuh dijalankan pada environment lokal terisolasi (**MySQL 8.4.3** pada `127.0.0.1:3306` dengan dua database terpisah `cms_laravel_stg_src` → `cms_laravel_stg_target` serta direktori storage sementara di `%TEMP%`):

1. **Persiapan & Seed Sumber Terisolasi**:
   - `php artisan migrate --force --no-interaction` pada `cms_laravel_stg_src`.
   - Seed 1 user Editor, 1 kategori (`rilis`), 1 tag (`restore`), 1 berkas media PNG (`media/2026/12/restore-cover.png`, `SHA-256`: `431CED6916A2A21A156E38701AFE55BBD7F88969FBBFC56D7FE099D47F265460`), dan 1 artikel `published` (`artikel-uji-restore`) yang terhubung ke kategori, tag, dan cover media tersebut.
2. **Perintah Backup & Manifest Relatif**:
   - Database: `mysqldump.exe --single-transaction --routines --triggers cms_laravel_stg_src --result-file=db_staging.sql`
   - Media (format arsip `.zip` di Windows): `Compress-Archive -Path src_storage\app\private\media\* -DestinationPath media_staging.zip`
   - Manifest relatif `SHA256SUMS` dibuat dari dalam direktori backup untuk `db_staging.sql` dan `media_staging.zip`.
3. **Verifikasi Salinan & Restore ke Target Terisolasi**:
   - Verifikasi manifest relatif di direktori salinan restore: `BUNDLE_DB_OK=True`, `BUNDLE_MEDIA_OK=True`.
   - Restore SQL ke `cms_laravel_stg_target` (`mysql.exe`) dan ekstraksi `media_staging.zip` (`Expand-Archive`) ke `restored_storage\app\private\media`.
4. **Perbandingan Checksum File, Jumlah Tabel, & Smoke Check Aplikasi**:
   - Perbandingan checksum berkas sumber vs berkas hasil restore (`2026\12\restore-cover.png`):
     - Sumber: `431CED6916A2A21A156E38701AFE55BBD7F88969FBBFC56D7FE099D47F265460`
     - Hasil restore: `431CED6916A2A21A156E38701AFE55BBD7F88969FBBFC56D7FE099D47F265460`
     - `FILE_CHECKSUM_MATCH=True`
   - Jumlah baris pada database target (`users`, `categories`, `tags`, `media`, `posts`, `post_tag`): `1, 1, 1, 1, 1, 1` (utuh beserta relasinya).
   - Smoke check HTTP Laravel Kernel terhadap `DB_DATABASE=cms_laravel_stg_target` dan `filesystems.disks.local.root=restored_storage\app\private`:
     - `GET /api/v1/posts/artikel-uji-restore` → `200`
     - `GET /artikel/artikel-uji-restore` → `200`
     - `GET /api/v1/media/1/file` → `200`
   - Seluruh database dan direktori sementara dibersihkan kembali setelah verifikasi selesai.

---

## 5. Verifikasi Deployment Staging Remote (**BELUM SELESAI**)
> **Status**: **Belum selesai** — langkah di bawah ini wajib dijalankan pada host staging remote dan dicatat hasilnya sebelum issue #45 dapat ditutup.

- **Commit yang di-deploy ke staging**: `<ISI_COMMIT_SHA>`
- **Konfigurasi & isolasi staging**:
  - `APP_ENV=staging`, `APP_DEBUG=false`, `APP_URL=https://<DOMAIN_STAGING>`
  - Database terpisah dari produksi: `<NAMA_DB_STAGING>`
  - Direktori penyimpanan media persisten terpisah: `<PATH_SHARED_STORAGE_STAGING>` (`MEDIA_DISK=local`)
- **Hasil smoke test per alur di staging**:
  - [ ] Login admin, role & kepemilikan (Admin/Editor/Author), serta penolakan akun nonaktif.
  - [ ] CRUD artikel & halaman statis, publish/unpublish, dan tampilan publik (`/`, `/artikel`, `/halaman`).
  - [ ] Upload media, preview media, soft delete (SweetAlert2 & fallback tanpa JS), trash, dan restore.
  - [ ] Endpoint API publik & admin (`/api/v1/posts`, `/api/v1/pages/{slug}`, `/api/v1/media/{id}/file`) serta pemeriksaan log staging.

---

## 6. Peninjauan & Keputusan Pemilik Proyek (**BELUM SELESAI**)
- **Status**: **Belum selesai** — menunggu peninjauan tampilan dan alur utama di staging oleh pemilik proyek.
- [ ] Pemilik proyek meninjau tampilan publik & panel admin pada staging.
- [ ] Pemilik proyek menyetujui seluruh alur utama.
- [ ] Keputusan rilis produksi: **Belum diputuskan** (`Disetujui` / `Ditunda`, tanggal & catatan keputusan).
