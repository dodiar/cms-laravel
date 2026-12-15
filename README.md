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

## Menjalankan Tes

Pengujian menggunakan konfigurasi pada `phpunit.xml` (default SQLite `:memory:` untuk isolasi tes):

```bash
php artisan test
```

Atau melalui skrip Composer (membersihkan cache konfigurasi terlebih dahulu):

```bash
composer test
```
