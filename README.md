<div align="center">

# Website & CMS BPKPD Kabupaten Hulu Sungai Tengah

Website resmi dan panel admin (CMS) **Badan Pengelolaan Keuangan dan Pendapatan Daerah** Kabupaten Hulu Sungai Tengah, Kalimantan Selatan.
Pengganti situs lama `bpkpd.hstkab.go.id` + `admin-bpkpd.hstkab.go.id`.

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Livewire](https://img.shields.io/badge/Livewire-4-FB70A9?logo=livewire&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)
![Alpine.js](https://img.shields.io/badge/Alpine.js-8BC0D0?logo=alpinedotjs&logoColor=white)
![Vite](https://img.shields.io/badge/Vite-646CFF?logo=vite&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php&logoColor=white)

<img src=".github/screenshots/beranda.png" alt="Beranda website BPKPD HST" width="100%">

</div>

## Sorotan

- **Desain modern & responsif**: hero slider, animasi reveal saat scroll, counter, marquee pengumuman, mode terang/gelap.
- **CMS lengkap tanpa coding**: semua isi website (berita, carousel, profil, pegawai, bagan struktur, layanan, dokumen) diatur dari panel admin.
- **Pratinjau langsung**: tombol *Lihat di website* di CMS membuka halaman publik dan menandai bagian yang diatur oleh menu tersebut.
- **Struktur organisasi dinamis**: bagan disusun otomatis dari data pegawai; atasan dan urutan diatur dari CMS.
- **Analisis pengunjung** bawaan di dashboard (tanpa layanan pihak ketiga).
- **Aman & cepat**: header keamanan (CSP, HSTS, dll.), gambar dikompres otomatis saat diunggah, alamat lama otomatis diarahkan.
- **Deploy otomatis** ke Hostinger lewat GitHub Actions setelah semua tes lolos.

## Tampilan

### Website publik

<table>
  <tr>
    <td width="50%"><img src=".github/screenshots/berita.png" alt="Halaman berita"><p align="center"><b>Berita & Kegiatan</b> dengan pencarian live</p></td>
    <td width="50%"><img src=".github/screenshots/layanan.png" alt="Halaman layanan"><p align="center"><b>Layanan & Persyaratan</b></p></td>
  </tr>
  <tr>
    <td width="50%"><img src=".github/screenshots/struktur.png" alt="Bagan struktur organisasi"><p align="center"><b>Bagan Struktur Organisasi</b></p></td>
    <td width="50%"><img src=".github/screenshots/kontak.png" alt="Halaman kontak"><p align="center"><b>Kontak</b> (form pesan + peta)</p></td>
  </tr>
</table>

<details>
<summary><b>Lihat halaman beranda penuh</b></summary>
<br>
<img src=".github/screenshots/beranda-full.png" alt="Beranda halaman penuh" width="100%">
</details>

### Tampilan mobile

<p align="center">
  <img src=".github/screenshots/mobile-beranda.png" alt="Beranda di ponsel" width="280">
  &nbsp;&nbsp;&nbsp;
  <img src=".github/screenshots/mobile-berita.png" alt="Berita di ponsel" width="280">
</p>

### Panel admin (CMS)

<table>
  <tr>
    <td width="50%"><img src=".github/screenshots/cms-login.png" alt="Halaman login CMS"><p align="center"><b>Login</b></p></td>
    <td width="50%"><img src=".github/screenshots/cms-dashboard.png" alt="Dashboard CMS"><p align="center"><b>Dashboard</b> + analisis pengunjung</p></td>
  </tr>
  <tr>
    <td width="50%"><img src=".github/screenshots/cms-berita.png" alt="Kelola berita"><p align="center"><b>Kelola Berita</b></p></td>
    <td width="50%"><img src=".github/screenshots/cms-struktur.png" alt="Atur struktur organisasi"><p align="center"><b>Atur Struktur Organisasi</b></p></td>
  </tr>
</table>

## Fitur

**Website publik:**
Beranda, Profil (tentang, tugas & fungsi, visi misi), Struktur Organisasi, Data Pegawai (dengan pencarian),
Layanan & persyaratan, Berita (pencarian live), Pengumuman, Galeri (lightbox), Dokumen (filter jenis & tahun), Kontak (form + peta).
Alamat lama situs sebelumnya (`/profil/tugas_fungsi`, `/kontak_kami`, dst.) otomatis diarahkan ke alamat baru.

**CMS** di `/admin`: Dashboard, Pesan Masuk, Carousel, Berita, Pengumuman, Galeri Foto, Dokumen, Profil Instansi
(identitas, logo, visi misi, tugas fungsi, pimpinan, bagan struktur, kontak), Data Pegawai, Struktur Organisasi (atur atasan dan urutan bagan), Pelayanan, Jenis Pelayanan,
Media Sosial, Link Terkait, Pengguna, Akun Saya.

**Stack:** Laravel 13, Livewire 4 (Alpine.js bawaan), Tailwind CSS 4, Vite, Trix editor.
**Butuh:** PHP 8.3+, Composer, Node.js 20+.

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

Workflow [`.github/workflows/deploy.yml`](.github/workflows/deploy.yml) (**Test & Deploy**) berjalan setiap push ke `main`
(atau manual dari **Actions → Test & Deploy → Run workflow**):

1. **test**: menjalankan seluruh tes (PHP 8.4).
2. **deploy** (hanya bila tes lolos): build di GitHub (`composer --no-dev`, `npm run build`), lalu
   - `POST /_deploy/status` membaca commit yang terpasang di server;
   - hanya file yang berubah sejak commit itu dikemas menjadi satu zip (`vendor` ikut hanya bila `composer.lock` berubah);
   - `POST /_deploy/package` mengirim zip lewat HTTPS dan server mengekstraknya;
   - `POST /_deploy/finish` menjalankan migrasi, `storage:link`, dan cache ulang.

Semua request dikirim langsung ke server asal (IP di `FTP_SERVER`) dengan `--resolve`, karena CDN Hostinger kadang
memblokir server GitHub. Hook hanya menerima header `X-Deploy-Token` yang cocok dengan `DEPLOY_TOKEN` (min. 32 karakter)
dan tidak pernah menimpa `.env`, `storage/`, atau `public/index.php` versi hosting.

Struktur di hosting (subdomain `bpkpdhst`, document root di hPanel diarahkan ke `.../bpkpdhst/public`):

```
domains/<domain>/public_html/
└── bpkpdhst/                 ← seluruh aplikasi + .env
    ├── .htaccess             ← menolak akses dari domain utama ke semua file di luar public/
    └── public/               ← document root subdomain
```

Karena folder aplikasi berada di dalam `public_html` domain utama, `.htaccess` di root aplikasi wajib ada; tanpa itu
`<domain>/bpkpdhst/storage/logs/laravel.log` dan file lain bisa diunduh. Alternatifnya, taruh aplikasi di luar
`public_html` dan pakai `.github/hostinger/index.php` sebagai `index.php` di folder publik.

### Pengaturan GitHub (Settings → Secrets and variables → Actions)

| Jenis | Nama | Isi |
|---|---|---|
| Secret | `DEPLOY_TOKEN` | Sama persis dengan `DEPLOY_TOKEN` di `.env` server |
| Secret | `FTP_SERVER` | IP server dari hPanel (mis. `145.79.9.42`), dipakai untuk melewati CDN |
| Variable | `APP_URL` | `https://<subdomain>.<domain>` |
| Variable (opsional) | `PHP_VERSION` | Versi PHP di hPanel, bawaan `8.4` |
| Secret + Variable (sekali saja) | `FTP_USERNAME`, `FTP_PASSWORD`, `FTP_APP_DIR` | Hanya untuk memasang deploy hook pertama kali lewat FTPS; `FTP_APP_DIR` = folder aplikasi relatif terhadap root akun FTP (mis. `domains/<domain>/public_html/bpkpdhst`) |

### Pemasangan pertama (sekali saja)

Server harus sudah berisi aplikasi agar hook bisa menerima paket. Buat build produksi (`composer install --no-dev`,
`npm run build`) di folder terpisah, susun dua folder seperti struktur di atas (ganti `__APP_PATH__` di
`.github/hostinger/index.php` dengan path relatif ke folder aplikasi, mis. `../../bpkpdhst`), unggah sebagai zip lewat
File Manager lalu ekstrak, buat `.env` produksi, kemudian jalankan:

```
curl --resolve <host>:443:<ip> -X POST -H "X-Deploy-Token: <TOKEN>" https://<host>/_deploy/finish
curl --resolve <host>:443:<ip> -X POST -H "X-Deploy-Token: <TOKEN>" https://<host>/_deploy/seed
```

Setelah itu cukup `git push` ke `main`. Deploy pertama lewat workflow mengirim seluruh file aplikasi (tanpa `vendor`
bila `composer.lock` sama), berikutnya hanya file yang berubah.

### Catatan `.env` produksi

`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` sesuai domain (pengaman Host header menolak domain lain),
`DB_HOST=localhost` dengan database & user MySQL dari hPanel (`u<akun>_...`), `SESSION_SECURE_COOKIE=true`.
Bila mengubah `.env`, hapus `bootstrap/cache/config.php` atau jalankan hook `finish` agar cache konfigurasi diperbarui.
Cron (opsional, untuk memangkas data kunjungan lama): `/usr/bin/php /home/<user>/domains/<domain>/<folder-aplikasi>/artisan schedule:run`.
