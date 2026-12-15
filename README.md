# CMS Laravel

Fondasi proyek CMS berbasis Laravel 12.

## Prasyarat

- **PHP** >= 8.2 (dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `zip`)
- **Composer** 2.x
- **MySQL** 8.0 (atau MariaDB yang kompatibel)
- **Node.js** 22 LTS (minimal `^20.19.0` atau `>=22.12.0` untuk Vite 7) & **npm**

## Langkah Instalasi

1. **Clone repositori**
   ```bash
   git clone https://github.com/dodiar/cms-laravel.git
   cd cms-laravel
   ```

2. **Instal dependensi PHP dan JavaScript**
   ```bash
   composer install
   npm install
   ```

3. **Siapkan file environment**
   ```bash
   cp .env.example .env
   ```
   *(Di Windows PowerShell/CMD, gunakan `copy .env.example .env`.)*

4. **Generate application key**
   ```bash
   php artisan key:generate
   ```

## Konfigurasi Database

1. Pastikan layanan MySQL lokal sudah berjalan.
2. Buat database baru, misalnya `cms_laravel`:
   ```sql
   CREATE DATABASE cms_laravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Sesuaikan konfigurasi database di file `.env` (jangan pernah menyimpan kredensial produksi atau rahasia di `.env.example` maupun commit Git):
   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cms_laravel
   DB_USERNAME=root
   DB_PASSWORD=
   ```

## Migrasi Database

Jalankan migrasi awal setelah database siap:

```bash
php artisan migrate
```

Untuk memeriksa status migrasi:

```bash
php artisan migrate:status
```

## Menjalankan Server dan Vite

Jalankan server pengembangan Laravel dan Vite secara bersamaan di dua terminal terpisah:

```bash
# Terminal 1 - Backend server
php artisan serve

# Terminal 2 - Vite dev server
npm run dev
```

Atau jalankan semua proses pengembangan sekaligus menggunakan skrip Composer bawaan:

```bash
composer run dev
```

Untuk build aset produksi:

```bash
npm run build
```

## Menjalankan Tes & Pemeriksaan Kode

### Database Khusus Testing

Pengujian dijalankan pada environment `APP_ENV=testing` menggunakan database MySQL terpisah (`cms_laravel_testing`) sesuai konfigurasi di `phpunit.xml` agar data database pengembangan (`cms_laravel`) tidak terpengaruh.

1. Buat database testing di MySQL lokal:
   ```sql
   CREATE DATABASE cms_laravel_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. *(Opsional)* Jika kredensial atau host MySQL testing berbeda dari `.env`, salin `.env.testing.example` menjadi `.env.testing` dan sesuaikan nilainya (jangan pernah commit `.env.testing` atau rahasia ke repositori):
   ```bash
   cp .env.testing.example .env.testing
   ```
   *(Di Windows PowerShell/CMD, gunakan `copy .env.testing.example .env.testing`.)*

### Menjalankan Pengujian

```bash
php artisan test
```

Atau melalui skrip Composer (membersihkan cache konfigurasi terlebih dahulu):

```bash
composer test
```

### Pemeriksaan Gaya Kode (Laravel Pint)

Periksa kepatuhan gaya kode tanpa mengubah file:

```bash
./vendor/bin/pint --test
```

Untuk memperbaiki format kode secara otomatis:

```bash
./vendor/bin/pint
```

## Autentikasi API (`/api/v1`)

API menggunakan **Laravel Sanctum** dengan prefix `/api/v1`.

### 1. Memperoleh Token (`POST /api/v1/auth/login`)

Endpoint login dibatasi dengan rate limiting (maksimal 5 percobaan per menit per kombinasi email dan IP; mengembalikan HTTP `429` jika terlampaui). Token plaintext hanya dikembalikan saat login berhasil.

```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@example.com",
    "password": "password",
    "device_name": "postman"
  }'
```

### 2. Menggunakan Token (`GET /api/v1/auth/me`)

Sertakan header `Authorization: Bearer <token>` pada setiap request ke endpoint terproteksi:

```bash
curl http://127.0.0.1:8000/api/v1/auth/me \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

### 3. Mencabut Token (`POST /api/v1/auth/logout`)

Mencabut token yang sedang digunakan saat ini dan mengembalikan HTTP `204 No Content`:

```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/logout \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```
