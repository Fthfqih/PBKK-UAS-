# SiAsprak

Aplikasi SiAsprak untuk pengelolaan praktikum, jadwal, laboratorium, dan pertukaran shift asisten.

Project ini dijalankan secara lokal menggunakan Laravel, Laragon, MySQL, DBeaver, dan Vite. Docker, FrankenPHP, Caddy, Railway, dan Vercel tidak diperlukan.

## Persyaratan

Pastikan software berikut sudah terpasang:

- PHP 8.4.1 atau lebih baru. Versi minimum ini mengikuti kebutuhan paket yang terkunci di `composer.lock`.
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
- `pdo_sqlite` (untuk menjalankan pengujian otomatis)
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

Sebelum menjalankan seeder, isi `SEED_COORDINATOR_PASSWORD` dan `SEED_ASSISTANT_PASSWORD` di `.env` lokal dengan kata sandi pilihan Anda. Jangan gunakan kata sandi tersebut di tempat lain atau unggah file `.env`.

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

Seeder menyediakan akun berikut. Kata sandinya ditentukan secara lokal melalui `.env` dan tidak disimpan di repository:

| Role | Email |
| --- | --- |
| Koordinator | `koordinator@siasprak.test` |
| Asisten | `assistant@siasprak.test` |

Login melalui halaman:

```text
http://127.0.0.1:8000/login
```

Asisten baru dapat mendaftar melalui tautan **Daftar di sini** pada halaman login atau membuka `/register`. Pendaftaran berstatus menunggu dan akun baru bisa masuk setelah Koordinator menyetujuinya melalui menu **Persetujuan Akun**.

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

## Kesesuaian dengan persyaratan UAS

### Framework, arsitektur, dan kebutuhan

Aplikasi menggunakan Laravel dengan pola MVC: route mengarahkan request ke controller, model Eloquent mengelola data, dan Blade menyajikan antarmuka. Laravel dipilih karena mendukung alur MVC, autentikasi, validasi, migrasi, dan pengujian terintegrasi dalam satu framework yang dipelajari.

Kebutuhan utama adalah mengelola data praktikum dan laboratorium, mengambil jadwal praktikum, serta memproses pertukaran shift dengan akses berbeda untuk Koordinator dan Asisten.

### Relasi data (ERD ringkas)

```text
users (koordinator) 1 ── banyak praktikums
praktikums          1 ── banyak jadwals
users (asisten)     1 ── banyak jadwals
laboratoriums       1 ── banyak jadwals
users (pengaju/penerima/koordinator) ── permintaan_tukars
jadwals (asal/tujuan)                ── permintaan_tukars
```

Entitas inti: `users`, `praktikums`, `laboratoriums`, `jadwals`, dan `permintaan_tukars`. Foreign key dan indeks didefinisikan melalui migration.

### Peran dan alur pengguna

- **Koordinator:** mengelola data praktikum dan laboratorium, melihat jadwal semua asisten, serta meninjau dan memutus permintaan tukar shift.
- **Asisten:** mendaftar dan menunggu persetujuan Koordinator sebelum masuk; setelah disetujui, asisten dapat melihat jadwal sendiri, mengambil slot yang tersedia, mengajukan atau merespons permintaan tukar, dan membatalkan permintaan yang masih aktif.
- **Alur utama:** Asisten memilih praktikum, kelas, hari, waktu, dan laboratorium; server memvalidasi ketersediaan serta bentrok sebelum menyimpan jadwal. Pertukaran shift memerlukan persetujuan penerima dan keputusan koordinator.

Route dilindungi middleware autentikasi dan role di sisi server. Validasi request dilakukan sebelum perubahan data; operasi penting menggunakan transaksi database dan kegagalan relasi ditangani dengan pesan yang sesuai.

### Alternatif rancangan dan alasan pemilihan

1. **Penjadwalan oleh koordinator saja** dibanding **pengambilan slot oleh asisten dengan pemeriksaan server**. Dipilih opsi kedua agar asisten dapat memilih slot yang cocok secara mandiri; aturan bentrok dan batasan tetap dijaga server.
2. **Pertukaran langsung setelah penerima setuju** dibanding **persetujuan penerima lalu verifikasi koordinator**. Dipilih persetujuan dua tahap agar kedua asisten menyetujui pertukaran dan koordinator dapat memastikan jadwal tetap valid.

### Kontribusi orisinal di luar CRUD

Pemesanan jadwal memeriksa bentrok waktu asisten dan laboratorium, aturan praktikum/kelas, serta batas pengambilan per tahun ajaran. Pengecekan dan penyimpanan dilakukan dalam transaksi agar dua permintaan bersamaan tidak mengambil slot yang sama. Alur tukar shift juga hanya mengubah jadwal setelah persetujuan yang diwajibkan lengkap.

### Pengujian dan evaluasi pengguna

Pengujian otomatis yang tersedia mencakup autentikasi dan pembatasan role, pendaftaran serta persetujuan akun asisten, CRUD praktikum/laboratorium, validasi input, bentrok jadwal, pengajuan/keputusan pertukaran, dan kasus batas. Jalankan dengan:

```bash
php artisan test
```

Uji coba dengan dua calon pengguna serta pengukuran sebelum/sesudah belum dicatat. Lengkapi tabel setelah sesi nyata—jangan mengisi hasil perkiraan:

| Peserta | Tugas selesai sebelum / sesudah | Waktu sebelum / sesudah | Kesalahan sebelum / sesudah | Temuan dan revisi |
| --- | --- | --- | --- | --- |
| 1 | — | — | — | — |
| 2 | — | — | — | — |

Hitung tingkat keberhasilan tugas sebagai `(tugas berhasil ÷ seluruh tugas) × 100%`. Laporkan waktu median atau jumlah kesalahan sebagai indikator tambahan, jelaskan tugas yang diuji, dan catat keterbatasan jumlah peserta serta durasi pengujian.

### Status Git

Folder kerja yang digunakan saat pemeriksaan ini tidak memiliki metadata `.git`. Pastikan proyek disimpan dan perubahan dicatat dalam repository Git tim sebelum dikumpulkan.
