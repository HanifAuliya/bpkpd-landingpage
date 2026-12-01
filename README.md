# Website BPKPD Kabupaten Hulu Sungai Tengah

Website resmi dan CMS Badan Pengelolaan Keuangan dan Pendapatan Daerah (BPKPD) Kabupaten Hulu Sungai Tengah.
Pengganti situs lama `bpkpd.hstkab.go.id` + `admin-bpkpd.hstkab.go.id`.

**Stack:** Laravel 13, Livewire 4 (Alpine.js bawaan), Tailwind CSS 4, Vite, Trix editor.
**Butuh:** PHP 8.3+, Composer, Node.js 20+.

## Fitur

**Website publik** (animasi reveal saat scroll, hero slider, counter, marquee, desain responsif):
Beranda, Profil (tentang, tugas & fungsi, visi misi), Struktur Organisasi, Data Pegawai (dengan pencarian),
Layanan & persyaratan, Berita (pencarian live), Pengumuman, Galeri (lightbox), Dokumen (filter jenis & tahun), Kontak (form + peta).
Alamat lama situs sebelumnya (`/profil/tugas_fungsi`, `/kontak_kami`, dst.) otomatis diarahkan ke alamat baru.

**CMS** di `/admin`: Dashboard, Pesan Masuk, Carousel, Berita, Pengumuman, Galeri Foto, Dokumen, Profil Instansi
(identitas, logo, visi misi, tugas fungsi, pimpinan, bagan struktur, kontak), Data Pegawai, Struktur Organisasi (atur atasan dan urutan bagan), Pelayanan, Jenis Pelayanan,
Media Sosial, Link Terkait, Pengguna, Akun Saya.

## Menjalankan di Laragon (Windows)

```bash
cd D:\laragon\www
git clone https://github.com/HanifAuliya/bpkpd-landingpage.git
cd bpkpd-landingpage
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
npm run build        # atau `npm run dev` saat mengembangkan
```

Buka `http://bpkpd-landingpage.test` (Laragon membuat virtual host otomatis setelah reload) atau jalankan `php artisan serve`.
Setelah virtual host aktif, ubah `APP_URL` di `.env` menjadi `http://bpkpd-landingpage.test` supaya gambar yang diunggah tampil.

Login CMS: `http://bpkpd-landingpage.test/admin` dengan `ADMIN_EMAIL` / `ADMIN_PASSWORD` dari `.env`
(bawaan `admin@bpkpd.test` / `password`). **Ganti password lewat menu Akun Saya sebelum online.**

### Pakai MySQL (opsional)

Bawaan memakai SQLite (`database/database.sqlite`). Untuk MySQL Laragon, ubah `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bpkpd
DB_USERNAME=root
DB_PASSWORD=
```

lalu `php artisan migrate --seed`.

## Data awal

Seeder mengisi profil, visi misi, tugas fungsi, 21 data pegawai, layanan, jenis pelayanan, media sosial, dan link terkait
dari situs lama, susunan awal bagan struktur organisasi, serta 7 berita BPKPD HST (Juni–Oktober 2026) lengkap dengan foto dan tautan sumber.
Di environment `local` ditambah 1 pengumuman berlabel **[Contoh]** yang bisa dihapus dari CMS.
Foto (carousel, pegawai, kepala, bagan struktur, logo) diunggah lewat CMS.

## Tes

```bash
php artisan config:clear   # wajib jika sebelumnya menjalankan optimize/config:cache
php artisan test
```

Tes memakai database SQLite di memori dan akan berhenti otomatis bila mendeteksi database asli (misalnya saat config sedang di-cache).

## Deploy (ringkas)

`APP_ENV=production`, `APP_DEBUG=false`, set `APP_URL` ke domain, `composer install --no-dev -o`, `npm run build`,
`php artisan migrate --force`, `php artisan storage:link`, `php artisan optimize`.

Cek keamanan & performa sebelum online:

- `.env`: `SESSION_SECURE_COOKIE=true` (HTTPS), ganti password admin bawaan lewat menu **Akun Saya**.
- Server: matikan `expose_php` (php.ini), `ServerTokens Prod` dan `TraceEnable Off` (Apache).
- Cron `* * * * * php artisan schedule:run` untuk menghapus data kunjungan yang lebih tua dari 1 tahun.
- SQLite sudah memakai mode WAL (lihat `DB_JOURNAL_MODE`); untuk trafik besar disarankan MySQL.
- Header keamanan (CSP, X-Frame-Options, HSTS di HTTPS, dll.) dipasang otomatis oleh middleware `SecurityHeaders`.

## Deploy otomatis ke Hostinger (paket tanpa SSH)

Workflow [`.github/workflows/deploy.yml`](.github/workflows/deploy.yml) berjalan setiap kali workflow **Tests** di `main` lolos
(atau manual dari tab **Actions → Deploy → Run workflow**): build di GitHub (`composer --no-dev`, `npm run build`),
upload lewat FTP (hanya file yang berubah), lalu memanggil deploy hook `POST /_deploy/finish` untuk migrasi dan cache.

Struktur di hosting — kode aplikasi di luar `public_html` sehingga `.env` dan `storage` tidak bisa diakses dari web:

```
domains/<domain>/
├── laravel/        ← aplikasi (diisi workflow) + file .env buatan sendiri
└── public_html/    ← isi folder public/ + index.php khusus (diisi workflow)
```

### 1. Persiapan sekali di hPanel

1. **Website → PHP Configuration**: pilih PHP 8.3 atau lebih baru; pastikan ekstensi `pdo_mysql`, `fileinfo`, `gd`, `mbstring` aktif.
2. **Databases → MySQL**: buat database dan user, catat nama, user, dan password.
3. **Files → File Manager** di `domains/<domain>/`: buat folder `laravel`, lalu **kosongkan** `public_html`
   (hapus `default.php`/`index.html` bawaan Hostinger).
4. Di `laravel/` buat file `.env` (isi minimal di bawah). `APP_KEY` dibuat di komputer lokal dengan
   `php artisan key:generate --show`, dan `DEPLOY_TOKEN` dengan `php -r "echo bin2hex(random_bytes(32));"`.

   ```
   APP_NAME="BPKPD HST"
   APP_ENV=production
   APP_KEY=base64:...
   APP_DEBUG=false
   APP_URL=https://<domain>
   APP_LOCALE=id
   APP_TIMEZONE=Asia/Makassar
   DEPLOY_TOKEN=<64 karakter acak>

   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=<nama database>
   DB_USERNAME=<user database>
   DB_PASSWORD=<password database>

   SESSION_DRIVER=database
   SESSION_SECURE_COOKIE=true
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   LOG_LEVEL=error
   MAIL_MAILER=log

   ADMIN_EMAIL=<email admin>
   ADMIN_PASSWORD=<password kuat, hanya dipakai saat seed pertama>
   ```
5. **Files → FTP Accounts**: catat host, username, dan password FTP. Perhatikan folder awal (root) akun FTP
   untuk menentukan `FTP_APP_DIR` dan `FTP_PUBLIC_DIR` di bawah.
6. **Advanced → Cron Jobs**: tambahkan perintah tiap menit
   `/usr/bin/php /home/<user>/domains/<domain>/laravel/artisan schedule:run`.

### 2. Pengaturan di GitHub

**Settings → Secrets and variables → Actions** (opsional: buat environment `production` di **Settings → Environments**
untuk persetujuan manual sebelum deploy).

| Jenis | Nama | Contoh / keterangan |
|---|---|---|
| Secret | `FTP_SERVER` | Host FTP dari hPanel |
| Secret | `FTP_USERNAME` | Username FTP |
| Secret | `FTP_PASSWORD` | Password FTP |
| Secret | `DEPLOY_TOKEN` | Sama persis dengan `DEPLOY_TOKEN` di `.env` server |
| Variable | `APP_URL` | `https://<domain>` |
| Variable | `FTP_APP_DIR` | `domains/<domain>/laravel/` (relatif dari root FTP, diakhiri `/`) |
| Variable | `FTP_PUBLIC_DIR` | `domains/<domain>/public_html/` (diakhiri `/`) |
| Variable (opsional) | `PHP_VERSION` | Versi PHP di hPanel, bawaan `8.3` |
| Variable (opsional) | `FTP_PROTOCOL` | Bawaan `ftps`; isi `ftp` bila koneksi FTPS gagal |
| Variable (opsional) | `APP_RELATIVE_PATH` | Path dari `public_html` ke aplikasi, bawaan `../laravel` |

### 3. Deploy pertama

1. **Actions → Deploy → Run workflow**. Upload pertama cukup lama (folder `vendor`); deploy berikutnya hanya mengirim file yang berubah.
2. Isi data awal **sekali saja** (hook menolak bila database sudah berisi data):
   `curl -X POST -H "X-Deploy-Token: <DEPLOY_TOKEN>" https://<domain>/_deploy/seed`
3. Masuk ke `https://<domain>/admin` dengan `ADMIN_EMAIL`/`ADMIN_PASSWORD`, lalu segera ganti password lewat **Akun Saya**.

Setelah itu cukup `git push` ke `main`: tes berjalan, dan bila lolos situs otomatis ter-deploy. Selama upload situs masuk
mode perawatan dan otomatis aktif kembali, juga bila deploy gagal di tengah jalan.
