# CargoTrace — Laravel 12 Starter

Paket ini adalah **starter project** CargoTrace untuk tugas Web Programming 2. Isinya modul inti: login berbasis session, role admin/operator/customer, dashboard, CRUD shipment, tracking timeline, peta Leaflet/OpenStreetMap, dan exception management.

> Paket ini bukan hasil instalasi Laravel lengkap. Buat project Laravel 12 baru terlebih dahulu, lalu salin folder `app`, `database`, `resources`, dan `routes` dari ZIP ini ke folder project Laravel. File yang sudah ada akan ditimpa jika namanya sama.

## 1. Persiapan
- PHP 8.3+
- Composer
- MySQL 8+
- Laragon atau XAMPP
- VS Code

## 2. Buat project Laravel
Buka Terminal/PowerShell:
```bash
cd C:\laragon\www
composer create-project laravel/laravel:^12.0 cargotrace
cd cargotrace
```
Jika memakai XAMPP, gunakan `C:\xampp\htdocs` sebagai folder kerja.

## 3. Salin file ZIP
Ekstrak ZIP. Salin isi folder `CargoTrace_Laravel_Starter` ke folder `cargotrace` (gabungkan folder, izinkan replace untuk file yang diminta).

## 4. Atur database
Buat database MySQL bernama `cargotrace`, lalu ubah `.env`:
```env
APP_NAME=CargoTrace
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=
```
Jangan menghapus `APP_KEY` jika sudah terisi. Jika kosong, jalankan `php artisan key:generate`.

## 5. Jalankan aplikasi
```bash
php artisan optimize:clear
php artisan migrate --seed
php artisan serve
```
Buka `http://127.0.0.1:8000`.

## 6. Akun demo
Semua password demo: `password`
- Admin: `admin@cargotrace.test`
- Operator: `operator@cargotrace.test`
- Customer: `customer@cargotrace.test`

## 7. Fitur dan batasan starter
- Admin: dashboard, semua shipment, exception, dan daftar pengguna.
- Operator: membuat shipment, menambahkan tracking, dan memperbarui exception.
- Customer: hanya melihat shipment miliknya.
- Status shipment dibatasi ke CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED.
- Tracking event disimpan sebagai riwayat, bukan menimpa event sebelumnya.
- ETA/delay dihitung dari `expected_arrival` dan aturan jam keterlambatan.
- Peta memakai Leaflet + OpenStreetMap; koneksi internet diperlukan untuk memuat tile peta.
- API cuaca/geocoding, REST API Sanctum, automated tests lanjutan, deployment, dan audit log lengkap masih perlu dikembangkan sesuai skenario kelompok/dosen.

## 8. Jika terjadi error
1. Pastikan terminal berada di folder yang ada file `artisan`.
2. Jalankan `php -v` dan `composer -V`.
3. Pastikan MySQL aktif dan nama database benar.
4. Jalankan `php artisan optimize:clear`.
5. Jika migration gagal karena tabel lama, backup data terlebih dahulu. Untuk database latihan yang boleh dihapus, jalankan `php artisan migrate:fresh --seed` (PERHATIAN: menghapus seluruh tabel/data database tersebut).
6. Jangan mengirim file `.env` atau password database ke GitHub.

## 9. Hosting di Railway
- Atur **Root Directory** service ke `/`. Railway akan memakai `Dockerfile` di root, memasang dependency PHP/Composer, lalu menjalankan Laravel pada port dari Railway. Proses deploy tidak menjalankan npm karena halaman saat ini memakai file dari `public/css` dan `public/js`, bukan Vite.
- Tambahkan service database di Railway. Untuk Postgres, isi `DB_CONNECTION=pgsql` dan referensikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, serta `DB_PASSWORD` dari variabel service Postgres (`PGHOST`, `PGPORT`, `PGDATABASE`, `PGUSER`, `PGPASSWORD`).
- Atur `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` ke domain Railway, dan `APP_KEY` dari `php artisan key:generate --show`. Masukkan nilainya di Railway Variables, bukan ke Git.
- Jalankan migration untuk database baru dengan `php artisan migrate --force`. Jangan jalankan seeder demo pada database publik.
