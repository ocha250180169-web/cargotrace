# Panduan Hosting CargoTrace di cPanel

Panduan ini untuk menyiapkan CargoTrace di shared hosting cPanel. Ini bukan proses deployment: proyek belum dipublikasikan, belum ada domain, dan belum ada akses hosting.

## 1. Pastikan paket hosting cocok

Sebelum membeli atau memakai paket hosting, tanyakan kepada penyedia apakah paketnya menyediakan:

- PHP 8.3 atau lebih baru dan ekstensi PHP yang dibutuhkan Laravel, khususnya `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `fileinfo`, dan `curl`.
- MySQL 8 atau versi kompatibel.
- SSH dan Composer, atau cara aman untuk mengunggah dependensi PHP produksi.
- Pengaturan document root domain ke folder `public` milik Laravel.
- HTTPS/SSL untuk domain.

Node.js tidak harus tersedia di hosting jika aset frontend dibangun di komputer lain. Hosting yang tidak menyediakan SSH/Composer memerlukan persiapan tambahan untuk mengunggah dependensi; pastikan penyedia hosting mengizinkan aplikasi Laravel 12.

## 2. Siapkan kode dan aset

1. Ambil kode proyek dari Git atau arsip proyek. Jangan mengunggah `.env`, kredensial, `node_modules`, atau ZIP yang berisi rahasia ke folder publik.
2. Jalankan Composer untuk dependensi produksi di folder proyek:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
   Jika Composer tidak tersedia di hosting, siapkan dependensi di lingkungan Linux yang kompatibel dengan versi PHP hosting, lalu unggah folder `vendor`. Jangan memakai `vendor` Windows untuk menggantikan lingkungan Linux hosting.
3. Pastikan `public/css/cargotrace.css` dan `public/js/cargotrace-map.js` ikut diunggah. Template Blade saat ini merujuk langsung ke file di `public/css` dan `public/js`, tidak menggunakan `@vite`; jadi `public/build` tidak diperlukan untuk UI saat ini. Repositori punya `package.json`, tetapi belum memiliki `package-lock.json`, dan komputer kerja tidak memiliki Node.js/npm. Jika nanti perubahan memakai Vite atau `resources` menjadi sumber aset, siapkan Node.js/npm, buat dan simpan lockfile, jalankan `npm run build`, lalu unggah `public/build`.

## 3. Letakkan file dengan aman

Struktur yang disarankan:

```text
/home/NAMA_AKUN/cargotrace/       <- seluruh proyek Laravel dan .env
/home/NAMA_AKUN/cargotrace/public <- document root domain
```

Di cPanel, atur document root domain ke folder `cargotrace/public`. Jangan jadikan folder proyek Laravel (yang berisi `artisan`, `vendor`, `app`, dan `.env`) sebagai document root.

Jika cPanel tidak mengizinkan document root khusus, simpan proyek di luar `public_html`, salin hanya isi folder `public` ke `public_html`, lalu ubah `public_html/index.php` agar memuat `vendor/autoload.php` dan `bootstrap/app.php` dari folder proyek. Untuk opsi ini, pastikan juga tautan `public_html/storage` mengarah ke `storage/app/public` proyek. Minta bantuan penyedia hosting jika belum terbiasa mengubah entry point.

## 4. Buat database MySQL

1. Di cPanel, buka **MySQL Databases**.
2. Buat database dan pengguna database. cPanel biasanya menambahkan awalan nama akun, jadi salin nama lengkap yang ditampilkan.
3. Berikan pengguna tersebut hak akses yang diperlukan ke database.
4. Catat host, port, nama database, dan nama pengguna yang diberikan cPanel. Host database tidak selalu sama di setiap penyedia.

Skema CargoTrace disimpan sebagai tujuh berkas migrasi di `database/migrations`; migrasi membuat tabel pengguna, sesi, cache, antrean, shipment, tracking, dan data terkait. Untuk database baru, jalankan migrasi di hosting. Untuk memindahkan data lokal, ekspor database sebagai SQL melalui phpMyAdmin dan impor ke database hosting setelah membuat backup. Jangan letakkan file ekspor SQL di folder publik atau Git.

Migrasi proyek telah dijalankan oleh tes menggunakan SQLite sementara; koneksi ke MySQL hosting belum dapat diuji karena belum ada hosting/database tujuan.

## 5. Atur `.env` produksi

Buat `.env` di folder proyek, di luar document root. Jangan menyalin `.env.example` apa adanya: file contoh itu untuk pengembangan lokal, menggunakan `APP_ENV=local`, `APP_DEBUG=true`, dan nilai database lokal.

Isi nilai produksi berikut dengan informasi dari penyedia hosting:

```env
APP_NAME=CargoTrace
APP_ENV=production
APP_DEBUG=false
APP_URL=https://DOMAIN-ANDA
APP_KEY=

DB_CONNECTION=mysql
DB_HOST=HOST-DATABASE-DARI-CPANEL
DB_PORT=3306
DB_DATABASE=NAMA-DATABASE-LENGKAP
DB_USERNAME=NAMA-USER-LENGKAP
DB_PASSWORD=PASSWORD-DATABASE

SESSION_SECURE_COOKIE=true
```

Jangan isi `APP_KEY` dengan nilai contoh atau membuatnya ulang pada setiap pembaruan. Setelah `.env` dibuat, jalankan `php artisan key:generate` satu kali di folder proyek, lalu simpan key tersebut dengan aman. Jangan mengirim atau memasukkan isi `.env` ke Git.

Konfigurasi aplikasi memakai MySQL dari `.env.example`, tetapi fallback Laravel di `config/database.php` adalah SQLite. Pastikan `DB_CONNECTION=mysql` benar-benar ada di `.env` hosting.

## 6. Buat skema dan akun admin

Setelah `.env` dan akses database siap:

```bash
php artisan migrate --force
php artisan optimize:clear
php artisan storage:link
php artisan optimize
```

Jangan jalankan `migrate:fresh` pada database yang berisi data. Jangan jalankan `migrate --seed` di situs publik: seeder demo membuat akun dengan kata sandi yang diketahui, `password`.

Pendaftaran web/API yang tersedia membuat akun berperan `customer`, bukan admin. Untuk membuat admin pertama tanpa seeder demo:

1. Buka situs setelah dipasang dan daftarkan akun memakai alamat email admin dan kata sandi kuat yang unik.
2. Melalui SSH, masuk ke folder proyek dan jalankan `php artisan tinker`.
3. Di prompt Tinker, ubah role akun yang baru dibuat:
   ```php
   \App\Models\User::where('email', 'EMAIL-ADMIN-ANDA')->update(['role' => 'admin']);
   ```
4. Jalankan `exit`, lalu masuk kembali dengan akun tersebut.

Pastikan email yang dipakai tepat. Jangan memberikan akses SSH atau kata sandi admin kepada orang lain.

## 7. Periksa izin dan buka situs

- Pastikan PHP dapat menulis ke `storage` dan `bootstrap/cache` sesuai panduan penyedia hosting. Jangan memakai izin `777`.
- Aktifkan SSL/HTTPS di cPanel dan pastikan `APP_URL` menggunakan `https://`.
- Uji halaman utama, pendaftaran/login, dashboard, data shipment, dan aset CSS/JavaScript.
- Jika terjadi kesalahan, periksa `storage/logs/laravel.log` melalui File Manager/SSH. Sensor informasi rahasia sebelum membagikan log.
- Backup database secara berkala. Perubahan kode berikutnya biasanya memerlukan `composer install --no-dev --optimize-autoloader`, build aset bila berubah, migrasi baru dengan `php artisan migrate --force`, dan pembersihan/pembuatan ulang cache.

## Status persiapan saat ini

- Belum ada domain, akun hosting, database produksi, atau deployment.
- `composer.lock` tersedia dan manifest Composer valid; tes otomatis lulus pada lingkungan lokal.
- Build Vite belum diverifikasi; untuk UI saat ini aset statis yang dirujuk tersedia di `public`.
- Email keluar belum dikonfigurasi; bila fitur email ditambahkan, siapkan SMTP dan uji terlebih dahulu.
- `README.md` juga memiliki ringkasan langkah cPanel berbahasa Inggris.
