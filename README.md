# EGOV - Simulator Pemerintahan Kabupaten

[![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![Vue 3](https://img.shields.io/badge/Vue-3-4FC08D?logo=vuedotjs&logoColor=white)](https://vuejs.org)
![TDD Verified](https://img.shields.io/badge/TDD-Verified-2ea44f)
![Status Open Source](https://img.shields.io/badge/Status-Open%20Source-blue)

> **Simulator Kebijakan dan Birokrasi** untuk membantu akademisi, birokrat, dan pengembang mempelajari serta mengevaluasi alur layanan pemerintahan daerah melalui skenario yang dapat dikonfigurasi.

EGOV menggunakan **Kabupaten Kuningan** sebagai daerah acuan, dengan **Peraturan Daerah Kabupaten Kuningan Nomor 6 Tahun 2024** sebagai rujukan struktur organisasi dan jabatan. EGOV adalah simulator pembelajaran—bukan sistem layanan publik operasional. Seluruh data yang digunakan harus fiktif atau sintetis; jangan memasukkan data pribadi warga yang sebenarnya.

## Daftar Isi

- [Fitur Unggulan](#fitur-unggulan)
- [Teknologi](#teknologi)
- [Persyaratan Sistem](#persyaratan-sistem)
- [Instalasi Lokal](#instalasi-lokal)
- [Deployment via Docker](#deployment-via-docker)
- [Akun Demo](#akun-demo)
- [Arsitektur](#arsitektur)
- [Ruang Lingkup dan Asumsi](#ruang-lingkup-dan-asumsi)
- [Lisensi](#lisensi)

## Fitur Unggulan

- **Time Travel Simulation** — majukan waktu simulasi untuk mempelajari dampak waktu terhadap SLA permohonan.
- **Policy Simulator** — ubah SLA, tambahkan langkah, atau hapus langkah workflow. Perubahan konfigurasi digunakan oleh permohonan baru.
- **Cross-OPD Workflow** — simulasikan alur Persetujuan Bangunan Gedung (PBG) lintas DPMPTSP, Dinas Pekerjaan Umum dan Tata Ruang (PUTR), serta Dinas Lingkungan Hidup.
- **System Audit Log** — telusuri aktor, deskripsi perubahan, dan nilai sebelum/sesudah pada catatan audit yang append-only. Reset simulasi secara eksplisit juga menghapus data audit simulasi.
- **RBAC berbasis peran dan jabatan** — akses warga dipisahkan dari akses petugas; alur petugas menggunakan OPD dan jabatan/eselon yang ditugaskan.
- **Generator Data Historis** — buat 50 permohonan sintetis untuk kebutuhan demonstrasi dan analisis dashboard.
- **In-App Notifications** — kirim notifikasi kepada warga atau petugas terkait pengajuan dan perubahan status permohonan.

## Teknologi

| Lapisan | Teknologi |
| --- | --- |
| Backend | Laravel 13, PHP |
| Frontend dan bridge | Inertia.js, Vue 3 |
| Styling | Tailwind CSS |
| Database demo/lokal | SQLite |
| Target database produksi | PostgreSQL |
| Visualisasi | Chart.js |

## Persyaratan Sistem

- PHP **8.4 atau lebih baru**
- Composer
- Node.js dan npm
- SQLite untuk menjalankan konfigurasi demo lokal

## Instalasi Lokal

Perintah berikut menyiapkan aplikasi lokal menggunakan SQLite dan data demo sintetis:

Sebelum migrasi lokal, ubah `DB_DATABASE` di `.env` menjadi `database/database.sqlite` (nilai contoh diarahkan ke volume Docker).

```bash
git clone https://github.com/thortshop/egov.git
cd egov

composer install
cp .env.example .env
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"

npm install
php artisan migrate --seed
```

Jalankan server aplikasi dan Vite di dua terminal terpisah:

```bash
# Terminal 1
php artisan serve
```

```bash
# Terminal 2
npm run dev
```

Buka alamat aplikasi yang ditampilkan oleh `php artisan serve` di browser. Setelah masuk sebagai petugas, gunakan fitur generator pada simulator untuk membuat data historis sintetis.

## Deployment via Docker

Docker Compose menjalankan PHP-FPM, Nginx, dan SQLite persisten secara default. PHP-FPM berjalan sebagai `www-data`, Nginx berjalan sebagai user non-root, dan port 80 host diteruskan ke Nginx. Build menggunakan PHP 8.4; versi 8.3 dapat dipilih dengan `PHP_VERSION=8.3` di file `.env`.

EGOV adalah simulator pembelajaran, bukan aplikasi layanan publik operasional. Gunakan hanya data sintetis dan jangan memasukkan data pribadi nyata. Untuk server VPS Debian/Ubuntu atau lingkungan pusat data, siapkan Docker Engine dan plugin Docker Compose, lalu dari direktori proyek jalankan:

```bash
cp .env.example .env
```

Atur `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` ke alamat server pada `.env`. Buat kunci aplikasi dengan perintah berikut, lalu salin hasilnya ke nilai `APP_KEY` di `.env`:

```bash
docker compose run --rm app php artisan key:generate --show
```

Bangun dan jalankan layanan, lalu siapkan skema dan data simulasi:

```bash
docker compose up -d --build
docker compose exec app php artisan migrate --seed --force
```

Aplikasi tersedia di `http://<alamat-server>/`. SQLite dan berkas unggahan disimpan di named volume `sqlite-data` dan `storage-data`, sehingga datanya bertahan saat container dibuat ulang. Gunakan HTTPS melalui reverse proxy yang dikelola terpisah sebelum mengekspos server ke jaringan publik; jangan gunakan akun demo bawaan di lingkungan publik.
Perintah `--seed` membuat akun demo berkata sandi `password`; jangan buka instance ke publik sebelum akun tersebut diganti atau dinonaktifkan.

PostgreSQL tersedia sebagai opsi, bukan layanan default. Isi kredensial PostgreSQL yang kuat di `.env` (`DB_CONNECTION=pgsql`, `DB_HOST=db`, `DB_PORT=5432`, `DB_DATABASE=egov`, `DB_USERNAME=egov`, serta nilai sama untuk `DB_PASSWORD` dan `POSTGRES_PASSWORD`; `POSTGRES_DB` dan `POSTGRES_USER` dapat tetap `egov`), lalu jalankan:

```bash
docker compose --profile postgres up -d --build
until docker compose --profile postgres exec -T db sh -c 'pg_isready -U "$POSTGRES_USER" -d "$POSTGRES_DB"'; do sleep 2; done
docker compose exec app php artisan migrate --seed --force
```

Jangan berpindah database dengan volume SQLite yang sudah berisi data sebagai pengganti backup atau migrasi data yang terencana.

## Akun Demo

Seluruh akun demo menggunakan kata sandi `password`.

| Peran | Email | Kata sandi |
| --- | --- | --- |
| Warga | `warga@egov.test` | `password` |
| Petugas DPMPTSP | `petugas@egov.test` | `password` |
| Petugas PUPR | `pupr@egov.test` | `password` |

Akun dan kata sandi ini hanya untuk demo lokal. **Jangan gunakan kredensial bawaan di lingkungan publik atau produksi.**

## Arsitektur

EGOV menerapkan pendekatan **Modular Monolith** di atas Laravel. Domain utama dipisahkan di bawah `app/Modules/`, termasuk organisasi, kependudukan sintetis, perizinan, dan sistem. Pendekatan ini menjaga batas domain tetap jelas tanpa menambah beban operasional microservices—sesuai untuk lingkungan pemerintah daerah dengan kapasitas SDM dan infrastruktur yang terbatas.

## Ruang Lingkup dan Asumsi

- EGOV ditujukan untuk pembelajaran, simulasi, dan analisis kebijakan; bukan untuk memproses layanan publik atau data kependudukan nyata.
- Struktur organisasi dan jabatan merujuk pada Perda Kabupaten Kuningan Nomor 6 Tahun 2024.
- Rincian layanan, persyaratan, workflow, dan SLA contoh merupakan **asumsi simulasi** apabila SOP sumber belum tersedia. Sesuaikan dengan dokumen resmi sebelum memakai skenario sebagai bahan analisis kebijakan.
- PostgreSQL merupakan target database produksi dalam rancangan ekosistem. README ini tidak menyatakan bahwa aplikasi telah menjalani sertifikasi atau siap digunakan untuk operasional pemerintahan.

## Lisensi

**MIT License / TBD** — status lisensi final masih perlu ditetapkan. Sampai file lisensi resmi diterbitkan, jangan menganggap distribusi repositori ini telah memperoleh lisensi MIT.
