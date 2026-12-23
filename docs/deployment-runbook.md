# Panduan Deployment, Backup, Restore, dan Rollback (`CMS Laravel`)

Panduan operasional ini ditujukan bagi pengembang dan operator untuk menyiapkan **staging** dan **produksi**, menjaga persistensi media, menjalankan backup/restore, serta melakukan rollback secara aman.

---

## 1. Persiapan Environment, Database, HTTPS, dan Rahasia

### 1.1 Prasyarat Server
- **PHP**: `>= 8.2` dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath` (dan `gd`/`imagick` bila diperlukan pemrosesan gambar tambahan; upload & validasi inti menggunakan `fileinfo` + `getimagesize`).
- **Database**: MySQL `8.0+` (atau MariaDB yang kompatibel) dengan charset `utf8mb4` / collation `utf8mb4_unicode_ci`.
- **Node.js & npm**: Node.js `20.19+` / `22.12+` untuk build aset Vite (`vite build`).
- **Composer**: `2.x`.
- **Web Server & TLS**: Nginx/Apache dengan reverse proxy atau terminasi TLS (Let's Encrypt / sertifikat organisasi) yang memaksa redirect HTTP → HTTPS.

### 1.2 Konfigurasi `.env` Staging vs Produksi
Salin `.env.example` menjadi `.env` pada masing-masing server, lalu atur variabel penting berikut:

| Variabel | Staging | Produksi | Catatan Keamanan |
| --- | --- | --- | --- |
| `APP_ENV` | `staging` | `production` | Menonaktifkan `DemoUserSeeder` otomatis (`local`/`testing` saja). |
| `APP_DEBUG` | `false` | `false` | **Wajib `false`** di produksi (dan disarankan `false` di staging) agar stack trace & rahasia tidak bocor. |
| `APP_KEY` | Dihasilkan unik | Dihasilkan unik | Jalankan `php artisan key:generate --force` sekali saat inisialisasi; simpan salinan aman di secret manager. |
| `APP_URL` | `https://staging.domain.tld` | `https://domain.tld` | **Wajib `https://`** agar tautan publik, asset, dan cookie aman. |
| `SESSION_DRIVER` | `database` | `database` (atau `redis`) | Membutuhkan tabel `sessions` dari migrasi. |
| `SESSION_SECURE_COOKIE` | `true` | `true` | Mengirim cookie sesi hanya melalui HTTPS. |
| `SESSION_HTTP_ONLY` | `true` | `true` | Mencegah akses cookie sesi dari JavaScript. |
| `LOG_LEVEL` | `info` | `warning` / `error` | Mengurangi noise log dan risiko kebocoran data sensitif. |
| `DB_*` | DB khusus staging | DB khusus produksi | Gunakan user DB dengan hak akses minimum (bukan `root`), password kuat, dan host terisolasi. |
| `MEDIA_DISK` | `local` | `local` | Mengacu pada `config/filesystems.php` (`media_disk`). Adapter S3 (`league/flysystem-aws-s3-v3`) belum terpasang di `composer.json`. |

> **Peringatan Rahasia**: Jangan pernah meng-commit `.env`, dump database, atau private key ke Git. Simpan `APP_KEY` dan kredensial `DB_PASSWORD` di secret manager atau environment terenkripsi server.

### 1.3 Penyiapan Database Awal
```sql
CREATE DATABASE cms_laravel_prod CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'cms_app'@'127.0.0.1' IDENTIFIED BY '<PASSWORD_KUAT>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES ON cms_laravel_prod.* TO 'cms_app'@'127.0.0.1';
FLUSH PRIVILEGES;
```

---

## 2. Build Aset, Instalasi Dependensi, dan Migrasi

Jalankan langkah berikut pada setiap rilis (dalam direktori release):

```bash
# 1. Instal dependensi PHP tanpa dev dependencies
composer install --no-dev --optimize-autoloader --no-interaction

# 2. Instal dependensi frontend & build aset produksi (public/build)
npm ci
npm run build

# 3. Backup database + media sebelum migrasi (lihat Bagian 4)

# 4. Aktifkan mode maintenance dengan secret bypass untuk smoke check internal
php artisan down --render="errors::503" --retry=60 --secret="<MAINTENANCE_BYPASS_SECRET>"

# 5. Jalankan migrasi database
php artisan migrate --force

# 6. Segarkan cache konfigurasi, route, dan view
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 7. Jalankan smoke check melalui cookie bypass maintenance (atau lakukan setelah `up`),
#    lalu keluar dari mode maintenance:
php artisan up
```

> **Catatan Seeder**: `DemoUserSeeder` dibatasi hanya untuk environment `local` dan `testing`. Pada staging/produksi, buat akun Admin awal secara terkontrol melalui `php artisan tinker` atau command internal dengan password kuat.

---

## 3. Konfigurasi URL Media dan Penyimpanan Persisten

### 3.1 Arsitektur Penyimpanan Media
Berdasarkan `config/filesystems.php`:
- Aplikasi memakai `config('filesystems.media_disk')` (`env('MEDIA_DISK', 'local')`).
- Pada disk `local` (satu-satunya disk media yang didukung out-of-the-box saat ini), berkas upload disimpan secara privat di `storage/app/private/media/YYYY/MM/<uuid>.<ext>`, **bukan** di `public/storage`.
- **Catatan tentang S3**: `composer.json` saat ini **tidak** menyertakan `league/flysystem-aws-s3-v3`, sehingga `MEDIA_DISK=s3` belum didukung dan akan gagal saat runtime. Jika di masa depan S3 dibutuhkan, pasang dan uji `league/flysystem-aws-s3-v3` terlebih dahulu serta tambahkan prosedur backup/versioning bucket S3 yang sesuai.
- Berkas media **tidak diakses langsung** lewat URL statis web server; berkas disajikan melalui controller berotorisasi:
  - **Publik / API**: `GET /api/v1/media/{id}/file` (hanya melayani media aktif yang terpasang sebagai sampul artikel berstatus `published` dan tidak berada di trash).
  - **Admin Web / API**: `GET /admin/media/{id}/file` dan `GET /api/v1/admin/media/{id}/file` (hanya untuk Admin, Editor, atau Author pengunggah).

### 3.2 Menjaga Persistensi Antar-Deploy
- **Deploy berbasis symlink release** (mis. `/var/www/cms/releases/<timestamp>`):
  - Direktori `storage/` **wajib** ditempatkan pada direktori bersama (`/var/www/cms/shared/storage`, termasuk subdirektori `app/private/media`) dan di-symlink ke `<release>/storage` **sebelum** aplikasi menerima trafik.
  - Pastikan direktori media ada sejak inisialisasi dan memiliki izin tulis untuk user web server/PHP-FPM (`www-data` atau setara):
    ```bash
    mkdir -p /var/www/cms/shared/storage/app/private/media
    chown -R www-data:www-data /var/www/cms/shared/storage
    chmod -R 775 /var/www/cms/shared/storage
    ```
- **Deploy multi-instance / container**:
  - Gunakan volume persisten bersama (NFS/EFS) untuk `storage/app/private` agar seluruh instance mengakses direktori media yang sama (atau pasang adapter S3 yang teruji bila beralih ke object storage).
- **Konfigurasi URL & Reverse Proxy**:
  - Pastikan `APP_URL=https://domain.tld` dan header `X-Forwarded-Proto: https` diteruskan oleh reverse proxy agar URL pagination, redirect, dan endpoint media memakai HTTPS.

---

## 4. Prosedur Backup Database dan File Upload

### 4.1 Jadwal, Konsistensi Snapshot, dan Lokasi Penyimpanan
- **Konsistensi DB dan Media**: Backup database (`mysqldump`) dan arsip media (`tar`) harus mewakili titik waktu yang konsisten agar tidak terjadi ketidakcocokan antara tabel `media` dan berkas di disk. Lakukan salah satu pendekatan berikut:
  1. **Jendela jeda tulis singkat (direkomendasikan untuk VPS/single-host)**: Aktifkan `php artisan down --retry=60` dan hentikan/jeda queue worker (`php artisan queue:pause` / stop supervisor worker) sebelum `mysqldump` dan `tar`, lalu aktifkan kembali `php artisan up` dan worker setelah keduanya selesai.
  2. **Snapshot terkoordinasi**: Ambil snapshot filesystem/volume secara atomik (LVM/ZFS/EBS snapshot) bersamaan dengan `mysqldump --single-transaction` lalu arsipkan media dari snapshot tersebut.
- **Lokasi terpisah**: Simpan arsip backup di server/objek penyimpanan terpisah (mis. bucket object storage terpisah atau host backup off-site), bukan hanya di disk yang sama dengan server aplikasi.
- **Pengamanan**:
  - Enkripsi arsip sebelum atau saat transfer (mis. `age` / `gpg` atau SSE-KMS pada bucket backup) dan batasi hak akses direktori/bucket (`chmod 700` / IAM least-privilege).
  - Simpan manifest checksum `SHA-256` dengan **path relatif** agar validasi dapat dijalankan di host restore mana pun.
- **Retensi (sesuai keputusan pemilik sistem)**:
  - Backup harian otomatis: simpan **14 hari** terakhir.
  - Backup mingguan (akhir pekan): simpan **4 minggu** terakhir.
  - Backup pra-rilis / pra-migrasi: simpan minimal **30 hari** atau hingga rilis dinyatakan stabil.

### 4.2 Contoh Skrip Backup (Database + Media Lokal)
```bash
#!/usr/bin/env bash
set -euo pipefail

TIMESTAMP=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/var/backups/cms-laravel/${TIMESTAMP}"
APP_DIR="/var/www/cms/current"
APP_STORAGE="/var/www/cms/shared/storage/app/private/media"

if [ ! -d "${APP_STORAGE}" ]; then
  echo "ERROR: Direktori media persisten tidak ditemukan di ${APP_STORAGE}" >&2
  exit 1
fi

mkdir -p "${BACKUP_DIR}"
chmod 700 "${BACKUP_DIR}"

# Pastikan mode maintenance kembali nonaktif jika skrip gagal di tengah jalan
cleanup() {
  php "${APP_DIR}/artisan" up >/dev/null 2>&1 || true
}
trap cleanup EXIT

# 1. Hentikan sementara operasi tulis aplikasi & worker agar snapshot DB + media konsisten
php "${APP_DIR}/artisan" down --retry=60
# Jika memakai queue worker aktif, hentikan sementara di sini (mis. supervisorctl stop cms-worker:*)

# 2. Dump konsisten MySQL
mysqldump \
  --host="${DB_HOST}" \
  --port="${DB_PORT}" \
  --user="${DB_BACKUP_USER}" \
  --password="${DB_BACKUP_PASS}" \
  --single-transaction \
  --routines \
  --triggers \
  "${DB_DATABASE}" | gzip -9 > "${BACKUP_DIR}/db_${TIMESTAMP}.sql.gz"

# 3. Arsipkan file media persisten (gagal jika direktori tidak dapat dibaca)
tar -czf "${BACKUP_DIR}/media_${TIMESTAMP}.tar.gz" -C "${APP_STORAGE}" .

# 4. Aktifkan kembali layanan (dan hidupkan lagi worker jika dihentikan)
php "${APP_DIR}/artisan" up
trap - EXIT

# 5. Buat manifest checksum dengan nama relatif dari dalam direktori backup
(cd "${BACKUP_DIR}" && sha256sum "db_${TIMESTAMP}.sql.gz" "media_${TIMESTAMP}.tar.gz" > SHA256SUMS)

# 6. Sinkronkan ke lokasi terpisah (contoh: S3/object storage terenkripsi atau rsync SSH)
# aws s3 sync "${BACKUP_DIR}" "s3://cms-laravel-backups-offsite/${TIMESTAMP}/" --sse AES256
```

---

## 5. Prosedur Restore pada Environment Terisolasi & Hasil Uji

### 5.1 Prosedur Restore
1. Siapkan database terisolasi baru (mis. `cms_laravel_restore_test`) dan direktori storage sementara terisolasi; **jangan menimpa database produksi/staging aktif**.
2. Salin arsip backup (`db_<TIMESTAMP>.sql.gz`, `media_<TIMESTAMP>.tar.gz`, `SHA256SUMS`) ke direktori restore terisolasi, lalu verifikasi integritas dari dalam direktori salinan tersebut:
   ```bash
   (cd /tmp/cms_restore_bundle && sha256sum -c SHA256SUMS)
   ```
3. Restore dump database ke database terisolasi:
   ```bash
   gunzip -c /tmp/cms_restore_bundle/db_<TIMESTAMP>.sql.gz | mysql -h 127.0.0.1 -P 3306 -u <USER> -p cms_laravel_restore_test
   ```
4. Ekstrak arsip media ke direktori `storage/app/private/media` terisolasi:
   ```bash
   mkdir -p /tmp/cms_restore_media
   tar -xzf /tmp/cms_restore_bundle/media_<TIMESTAMP>.tar.gz -C /tmp/cms_restore_media
   ```
5. Cocokkan jumlah baris tabel inti (`users`, `posts`, `pages`, `categories`, `tags`, `media`), periksa keberadaan berkas media di `path` yang tercatat di tabel `media`, dan jalankan smoke check aplikasi terhadap environment terisolasi tersebut.

### 5.2 Catatan Hasil Uji Restore Terisolasi
Uji backup dan restore dilakukan pada environment lokal terisolasi (**MySQL 8.4.3** pada `127.0.0.1:3306` dengan dua database sementara terpisah `cms_laravel_restore_src` → `cms_laravel_restore_target` serta direktori media sementara di `%TEMP%`, tanpa menyentuh database aplikasi atau database testing):

- **Perintah Backup**:
  - `mysqldump.exe --single-transaction --routines --triggers cms_laravel_restore_src`
  - Arsip berkas media contoh (`2026/12/cover-test.png`, SHA-256 `431CED6916A2A21A156E38701AFE55BBD7F88969FBBFC56D7FE099D47F265460`) ke `media_backup.zip`.
- **Perintah Restore**:
  - Restore SQL ke `cms_laravel_restore_target` dan ekstraksi arsip media ke direktori `restored_media`.
- **Hasil Verifikasi**:
  - Baris tabel `posts` pada database target ter-restore utuh: `1 | Uji Restore CMS | published`.
  - Checksum berkas media hasil restore (`2026/12/cover-test.png`) identik (`CHECKSUM_MATCH=True`, SHA-256 `431CED6916A2A21A156E38701AFE55BBD7F88969FBBFC56D7FE099D47F265460`).
  - Database dan direktori sementara dibersihkan kembali setelah verifikasi selesai.

---

## 6. Checklist Rollback, Penanganan Database, Log, dan Pemantauan

### 6.1 Aturan Penanganan Perubahan Database (Kritis)
- **DILARANG** menjalankan `php artisan migrate:rollback` secara langsung di produksi tanpa rencana pemulihan data tertulis, karena rollback migrasi dapat menjalankan `DROP TABLE` / `DROP COLUMN` dan **menghapus data produksi secara permanen**.
- Terapkan pola migrasi **expand-and-contract** (kompatibel mundur):
  1. Perubahan skema baru ditambahkan secara aditif (kolom nullable / tabel baru) agar kode versi sebelumnya tetap bisa berjalan.
  2. Penghapusan kolom/tabel lama hanya dilakukan pada rilis terpisah setelah versi baru terbukti stabil.
- Jika perubahan skema terlanjur merusak kompatibilitas atau integritas data:
  1. Aktifkan `php artisan down`.
  2. Kembalikan kode ke release sebelumnya.
  3. Lakukan **restore database dari backup pra-rilis** (bukan `migrate:rollback`), dengan memahami risiko kehilangan transaksi antara waktu backup dan waktu insiden (RPO).

### 6.2 Checklist Rollback Kode
- [ ] Aktifkan mode maintenance (`php artisan down --retry=60 --secret="<MAINTENANCE_BYPASS_SECRET>"`).
- [ ] Arahkan symlink `current` kembali ke direktori release sebelumnya yang diketahui stabil (atau checkout tag rilis sebelumnya).
- [ ] Pastikan symlink `storage` tetap mengarah ke `shared/storage` (media upload tidak ikut terhapus/berubah).
- [ ] Jalankan ulang `php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache`.
- [ ] Reload PHP-FPM (`sudo systemctl reload php8.x-fpm`) agar opcache memuat kode versi sebelumnya.
- [ ] Lakukan smoke check menggunakan URL/cookie bypass maintenance (`https://domain.tld/<MAINTENANCE_BYPASS_SECRET>`), lalu aktifkan layanan (`php artisan up`) dan ulangi smoke check publik.

### 6.3 Log, Pemantauan, dan Pemeriksaan Pascadepoy
- **Log Aplikasi & Web Server**:
  - `storage/logs/laravel.log` (pastikan rotasi log via `LOG_CHANNEL=daily` atau `logrotate` agar disk tidak penuh).
  - Error log Nginx/Apache dan PHP-FPM slow/error log.
- **Pemantauan Dasar**:
  - Endpoint healthcheck bawaan Laravel: `GET /up` harus mengembalikan HTTP `200` (saat layanan `up`, atau lewat cookie bypass ketika masih maintenance).
  - Pantau lonjakan HTTP `5xx` dan `429`, penggunaan disk pada partisi `storage/` dan database, serta antrean/session table bila memakai driver `database`.
- **Checklist Pemeriksaan Pascadepoy (Smoke Check)**:
  - [ ] `GET /up` → HTTP `200` (dijalankan setelah `php artisan up`, atau menggunakan cookie bypass saat masih `down`).
  - [ ] `GET /` (beranda publik), `GET /artikel`, dan `GET /halaman` → HTTP `200` dengan HTTPS aktif dan aset Vite (`public/build/manifest.json`) termuat tanpa error 404.
  - [ ] `GET /api/v1/posts` dan `GET /api/v1/pages/<slug-published>` → HTTP `200` JSON valid (ganti `<slug-published>` dengan slug halaman statis yang sudah berstatus `published`).
  - [ ] `GET /admin/login` → HTTP `200`; login Admin/Editor/Author berhasil dan diarahkan ke `/admin`.
  - [ ] Uji preview media terbit (`/api/v1/media/{id}/file`) dan media admin (`/admin/media/{id}/file`) → HTTP `200`.
  - [ ] Pastikan `APP_DEBUG=false` (uji halaman 404 tidak menampilkan stack trace Laravel).
