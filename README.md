# SiAsprak

Aplikasi SiAsprak untuk pengelolaan praktikum, jadwal, laboratorium, dan pertukaran shift asisten.

Project ini dijalankan secara lokal menggunakan Laravel, Laragon, MySQL, DBeaver, dan Vite. Docker, FrankenPHP, Caddy, Railway, dan Vercel tidak diperlukan.

## Persyaratan

Pastikan software berikut sudah terpasang:

- PHP 8.3 atau lebih baru. Project ini menggunakan Laravel 13.
- Composer 2.x.
- Node.js 22.12 atau lebih baru dan npm. Vite yang digunakan project ini membutuhkan Node.js `^20.19.0` atau `>=22.12.0`.
- Laragon dengan MySQL aktif.
- DBeaver untuk membuat dan memeriksa database (opsional, tetapi direkomendasikan).

Ekstensi PHP yang dibutuhkan Laravel dan database:

- `ctype`
- `curl`
- `dom`
- `fileinfo`
- `filter`
- `hash`
- `mbstring`
- `openssl`
- `pcre`
- `PDO`
- `pdo_mysql`
- `session`
- `tokenizer`
- `xml`
- `zip`

Periksa versi dan ekstensi dengan:

```bash
php -v
composer --version
node -v
npm -v
php -m
```

## Instalasi setelah clone

### 1. Clone repository

Clone repository ke lokasi yang diinginkan. Contoh di Windows:

```bash
git clone <URL_REPOSITORY_GITHUB> "PBKK UAS"
cd "PBKK UAS"
```

### 2. Jalankan MySQL di Laragon

1. Buka Laragon.
2. Jalankan service MySQL.
3. Buka DBeaver dan buat database baru dengan nama:

```text
pbkk_uas
```

Gunakan username dan password MySQL lokal yang sesuai dengan instalasi Laragon. Konfigurasi default Laragon biasanya menggunakan username `root` tanpa password.

### 3. Install dependensi PHP

```bash
composer install
```

### 4. Buat file environment lokal

Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Windows Command Prompt:

```bat
copy .env.example .env
```

Pastikan bagian database di `.env` berisi konfigurasi yang sesuai:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pbkk_uas
DB_USERNAME=root
DB_PASSWORD=
```

Jika MySQL Laragon menggunakan password, isi `DB_PASSWORD` hanya di file `.env` lokal. Jangan mengunggah file `.env` ke GitHub.

### 5. Generate application key

```bash
php artisan key:generate
```

### 6. Jalankan migration dan seeder

```bash
php artisan migrate --seed
```

Perintah ini membuat tabel database dan data awal aplikasi. Jangan menjalankannya pada database yang berisi data penting tanpa memastikan database yang digunakan sudah benar.

### 7. Install dependensi frontend

```bash
npm install
```

### 8. Jalankan aplikasi

Buka dua terminal pada folder project yang sama.

Terminal pertama, jalankan Vite:

```bash
npm run dev
```

Terminal kedua, jalankan server Laravel:

```bash
php artisan serve
```

Buka aplikasi melalui:

```text
http://127.0.0.1:8000
```

Biarkan `npm run dev` tetap berjalan agar perubahan CSS dan JavaScript dari Vite dimuat otomatis.

## Akun awal

Seeder menyediakan akun berikut:

| Role | Email | Password |
| --- | --- | --- |
| Koordinator | `koordinator@siasprak.test` | `SiAsprak@123` |
| Asisten | `assistant@siasprak.test` | `Asisten@123` |

Login melalui halaman:

```text
http://127.0.0.1:8000/login
```

## Perintah pengembangan yang berguna

```bash
php artisan route:list
php artisan about
npm run build
```

Gunakan `npm run build` untuk membuat asset frontend production di `public/build`. Folder tersebut diabaikan oleh Git karena asset dapat dibuat ulang dari `package.json` dan `package-lock.json`.

## Keamanan repository

File berikut tidak boleh diunggah ke GitHub:

- `.env` dan variasi `.env.*`, kecuali `.env.example`.
- `vendor/`.
- `node_modules/`.
- Password database, `APP_KEY`, token, atau kredensial pribadi lainnya.

Setiap anggota tim harus membuat file `.env` sendiri setelah melakukan clone repository.
