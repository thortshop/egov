# MEMORY.md — Memori Status & Konteks Proyek EGOV

Dokumen ini menjadi catatan status terkini antar-sesi agar agen dan pengembang selalu memulai dari konteks yang akurat.

---

## 1. Status Saat Ini

- **Fase:** Fase 26 — Modul Pernikahan & KUA selesai; Fase 25 — Modul Pengaduan Masyarakat, Fase 24 — Modul Satu Data (Data Hub / Statistik), dan Fase 23 — Tax & Revenue Simulator (PBB-P2) juga selesai. Validasi runtime Docker dari Fase 20 masih belum dilakukan karena Docker CLI tidak tersedia.
- **Kode Aplikasi:** Kerangka **Laravel Framework 13.45.0** terpasang (`.env` menggunakan `DB_CONNECTION=sqlite` dengan `database/database.sqlite`); modul `app/Modules/Organization/`, `app/Modules/Licensing/`, `app/Modules/Population/`, `app/Modules/System/`, `app/Modules/Procurement/`, `app/Modules/Tax/`, `app/Modules/DataHub/`, `app/Modules/Complaint/`, dan `app/Modules/Marriage/` beserta UI Inertia + Vue 3, dashboard warga, autentikasi dan RBAC vendor/petugas/Bapenda/Walidata, workflow/SLA, unggah/verifikasi berkas, laporan simulasi, pengaduan warga dan tindak lanjut OPD, layanan pendaftaran pernikahan dan koordinasi KUA, pembatasan tugas dashboard berdasarkan OPD aktif, notifikasi in-app, audit perubahan konfigurasi/pengadaan/pajak/dataset/pengaduan/pernikahan, dan reset simulasi telah selesai dan teruji.
- **Artefak yang Tersedia:** 6 file SSOT (`.md`), struktur Laravel 13, modul `app/Modules/Organization/`, `app/Modules/Licensing/`, `app/Modules/Population/`, `app/Modules/System/`, `app/Modules/Procurement/`, `app/Modules/Tax/`, `app/Modules/DataHub/`, `app/Modules/Complaint/`, dan `app/Modules/Marriage/`, aset Vite/Vue 3 + Tailwind CSS v4 (`public/build/`), notifikasi Laravel database, audit log sistem, panel kendali simulasi, konfigurasi Docker multi-stage dan Compose, lisensi MIT, workflow GitHub Actions CI, serta Feature Tests di `tests/Feature/`.

---

## 2. Keputusan & Batasan Aktif

- **Tujuan:** Simulator pemerintahan kabupaten (bukan produksi, bukan satelit Thortech).
- **Acuan Regulasi:** Kabupaten Kuningan — Perda No. 6 Tahun 2024.
- **Arsitektur:** Laravel 13+ Modular Monolith (`app/Modules/`), PHP 8.4+ (target VPS; lokal saat ini PHP 8.3), Inertia, Vue 3, Filament, SQLite (demo) / PostgreSQL (produksi).
- **Wajib Invariant:** Data fiktif tanpa NIK asli, keterlacakan `legal_basis` & `source_document` (atau `is_assumption` beserta penjelasan), konfigurasi tidak hardcode, API-first, event log audit trail, portabilitas SQLite/PostgreSQL. Ketentuan simulasi PBJ, detail teknis tagihan PBB-P2, serta alur/status dan SLA dataset (batas tahunan diasumsikan akhir Desember) yang belum ditetapkan eksplisit ditandai sebagai asumsi.

---

## 3. Langkah Berikutnya

- **Prioritas Utama:** Jalankan `docker compose config` dan build image Fase 20 setelah Docker Engine dan plugin Compose tersedia; lakukan smoke test container, Nginx, serta volume SQLite dan upload.

---

## 4. Log Sesi

### Sesi 2026-12-07 — Inisialisasi Fondasi SSOT
- **Tujuan:** Membuat 6 file fondasi (SSOT) di direktori root sebelum penulisan kode aplikasi.
- **Perubahan:** Pembuatan `ECOSYSTEM.md`, `AGENTS.md`, `MEMORY.md`, `AI-AGENT-PROTOCOL.md`, `DOCS-STANDARD.md`, dan `TESTING-QA-STANDARD.md`.
- **Verifikasi:** Direktori root sebelumnya terverifikasi kosong; keenam file `.md` dibuat tanpa kode aplikasi PHP/Laravel.
- **Status:** Selesai. Dilanjutkan ke Fase 2 (inisialisasi Laravel dan skema OPD Kuningan).

### Sesi 2026-12-07 — Fase 2: Inisialisasi Laravel 13, SQLite, Skema & Seeder OPD + Jabatan
- **Tujuan:** Inisialisasi Laravel 13 dengan SQLite, pembuatan Migration, Model (`app/Modules/Organization/`), Seeder (60 OPD & 33 Jabatan Eselon Pasal 11), serta Feature Test (TDD) sesuai data ground truth Perda Kab. Kuningan No. 6 Tahun 2024.
- **Perubahan:**
  - Pembaruan `ECOSYSTEM.md` (Stack Resmi menjadi Laravel 13+, PHP 8.4+).
  - Instalasi Laravel Framework `13.45.0` beserta konfigurasi `.env` (`DB_CONNECTION=sqlite`) dan `database/database.sqlite`.
  - `app/Modules/Organization/Enums/{OrganizationType,EselonType,EchelonLevel}.php`
  - `app/Modules/Organization/Models/{Organization,Position}.php`
  - `database/migrations/2026_12_07_000001_create_organizations_table.php`
  - `database/migrations/2026_12_07_000002_create_positions_table.php`
  - `database/seeders/{OrganizationSeeder,PositionSeeder,DatabaseSeeder}.php`
  - `tests/Feature/{OrganizationSeederTest,PositionSeederTest}.php`
- **Verifikasi:**
  - `php vendor/bin/pint` -> passed.
  - `php artisan test` -> 6 passed (31 assertions) pada SQLite `:memory:`.
  - `php artisan migrate:fresh --seed --no-interaction` pada `database/database.sqlite` -> `organizations=60; positions=33`.
- **Status:** Selesai. Menunggu persetujuan Handshake untuk fase berikutnya.

### Sesi 2026-12-07 — Fase 3: Modul Perizinan (Vertical Slice / Workflow Engine)
- **Tujuan:** Membangun skema database generik untuk alur perizinan (`services`, `service_requirements`, `applications`, `workflow_steps`, `application_logs`), model/enum di `app/Modules/Licensing/`, `LicensingSeeder` (`is_assumption: true`), serta Feature Test (TDD).
- **Perubahan:**
  - `app/Modules/Licensing/Enums/{ApplicationStatus,ApplicationAction}.php`
  - `app/Modules/Licensing/Models/{Service,ServiceRequirement,Application,WorkflowStep,ApplicationLog}.php`
  - `database/migrations/2026_12_07_000003_create_services_table.php`
  - `database/migrations/2026_12_07_000004_create_service_requirements_table.php`
  - `database/migrations/2026_12_07_000005_create_applications_table.php`
  - `database/migrations/2026_12_07_000006_create_workflow_steps_table.php`
  - `database/migrations/2026_12_07_000007_create_application_logs_table.php`
  - `database/seeders/LicensingSeeder.php` dan pembaruan `database/seeders/DatabaseSeeder.php`
  - `tests/Feature/LicensingSchemaTest.php`
- **Verifikasi:**
  - `php vendor/bin/pint --test` -> passed.
  - `php artisan test` -> 9 passed (55 assertions) pada SQLite `:memory:`.
  - `php artisan migrate:fresh --seed --no-interaction` pada `database/database.sqlite` -> `organizations=60; positions=33; services=1; requirements=2; steps=3`.
- **Status:** Selesai. Menunggu persetujuan Handshake untuk fase berikutnya.

### Sesi 2026-12-07 — Fase 4: Membangun UI Awal (Inertia.js + Vue 3 + Tailwind CSS)
- **Tujuan:** Menginstal dan mengonfigurasi Inertia.js + Vue 3 + `@vitejs/plugin-vue` + Tailwind CSS v4, membuat `MainLayout.vue`, `OrganizationController` (`Organizations/Index.vue`), `LicensingController` (`Licensing/Index.vue`), dan Feature Test Inertia (`assertInertia`) sesuai TDD.
- **Perubahan:**
  - Instalasi `inertiajs/inertia-laravel` (`^3.8`) serta `@inertiajs/vue3` (`^3.11.0`), `vue` (`^3.5.47`), dan `@vitejs/plugin-vue` (`^6.1.1`).
  - Konfigurasi `config/inertia.php`, `bootstrap/app.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `vite.config.js`, `resources/css/app.css`, `resources/views/app.blade.php`, dan `resources/js/app.js`.
  - Query Modules: `app/Modules/Organization/Queries/ListOrganizationsQuery.php` dan `app/Modules/Licensing/Queries/ListLicensingServicesQuery.php`.
  - Controllers & Routes: `app/Http/Controllers/{OrganizationController,LicensingController}.php` dan `routes/web.php`.
  - UI Vue 3: `resources/js/Layouts/MainLayout.vue`, `resources/js/Pages/{Home,Organizations/Index,Licensing/Index}.vue`.
  - Feature Tests: `tests/Feature/{OrganizationPageTest,LicensingPageTest}.php`.
- **Verifikasi:**
  - `npm run build` -> Vite production build berhasil (`3.80s`).
  - `php vendor/bin/pint --test` -> passed.
  - `php artisan test` -> 11 passed (104 assertions) pada SQLite `:memory:`.
- **Status:** Selesai. Menunggu persetujuan Handshake untuk fase berikutnya.

### Sesi 2026-12-07 — Fase 5: Interaksi Simulator (Pengajuan & Pemrosesan Izin)
- **Tujuan:** Membangun simulasi interaktif pengajuan warga dan pemrosesan petugas OPD dengan Role Switcher dan pencatatan audit trail (`ApplicationLog`) secara TDD.
- **Perubahan:**
  - `app/Modules/Licensing/Actions/{SubmitApplicationAction,ProcessApplicationAction}.php`
  - `app/Modules/Licensing/Queries/{ListApplicationsQuery,GetLicensingFormDataQuery}.php`
  - `app/Http/Middleware/HandleInertiaRequests.php` (shared `simulatorRole` & `flash`)
  - `app/Http/Controllers/{SimulatorRoleController,ApplicationController,AdminApplicationController}.php` dan `routes/web.php`
  - `resources/js/Layouts/MainLayout.vue` (Role Switcher Mode Warga vs Mode Petugas)
  - `resources/js/Pages/Applications/Create.vue` dan `resources/js/Pages/Admin/Applications/Index.vue`
  - `tests/Feature/{ApplicationSubmissionTest,AdminApplicationActionTest}.php`
- **Verifikasi:**
  - `npm run build` -> Vite production build berhasil (`3.56s`).
  - `php vendor/bin/pint --test` -> passed.
  - `php artisan test` -> 19 passed (160 assertions) pada SQLite `:memory:`.
- **Status:** Selesai. Menunggu persetujuan Handshake untuk fase berikutnya.

### Sesi 2026-12-07 — Fase 6: SLA Tracker & Simulasi Waktu (Time Travel)
- **Tujuan:** Membangun simulasi waktu (`simulation_date` di session via `POST /simulator/time-travel`), perhitungan SLA (`submitted_at` + total `sla_hours`), status `overdue`, serta indikator & pengurutan urgensi di dashboard petugas secara TDD.
- **Perubahan:**
  - `app/Modules/Licensing/Services/{SimulatorClock,SlaCalculatorService}.php`
  - `app/Modules/Licensing/Queries/ListApplicationsQuery.php` (evaluasi SLA dan pengurutan urgensi/overdue)
  - `app/Http/Middleware/HandleInertiaRequests.php` (shared `simulationDate`)
  - `app/Http/Controllers/SimulatorTimeTravelController.php` dan `routes/web.php`
  - `resources/js/Layouts/MainLayout.vue` (kontrol *Time Travel*: Maju 1 Jam, Maju 1 Hari, Reset Waktu untuk Mode Petugas)
  - `resources/js/Pages/Admin/Applications/Index.vue` (kolom SLA Tracker, badge `overdue`, penanda merah baris terlambat)
  - `tests/Feature/{TimeTravelTest,SlaTrackerTest}.php`
- **Verifikasi:**
  - `npm run build` -> Vite production build berhasil (`3.58s`).
  - `php vendor/bin/pint --test` -> passed.
  - `php artisan test` -> 26 passed (215 assertions) pada SQLite `:memory:`.
- **Status:** Selesai. Menunggu persetujuan Handshake untuk fase berikutnya.

### Sesi 2026-12-07 — Fase 7: Alur Perizinan Lintas-OPD (Cross-OPD Workflow)
- **Tujuan:** Menambahkan layanan lintas-OPD *"Izin Mendirikan Bangunan (PBG)"* (DPMPTSP, Dinas PUTR, Dinas Lingkungan Hidup), migrasi baru `organization_id` pada `workflow_steps` (Opsi A), relasi model, penampil nama OPD & badge `Lintas OPD` di dashboard petugas/katalog layanan, serta Feature Test TDD.
- **Perubahan:**
  - `database/migrations/2026_12_07_000008_add_organization_id_to_workflow_steps_table.php`
  - `app/Modules/Licensing/Models/WorkflowStep.php` (relasi `organization()`)
  - `app/Modules/Licensing/Support/WorkflowStepPresenter.php`
  - `app/Modules/Licensing/Queries/{ListApplicationsQuery,ListLicensingServicesQuery}.php`
  - `database/seeders/LicensingSeeder.php` (2 layanan, 5 syarat, 8 *workflow steps*)
  - `resources/js/Pages/{Admin/Applications/Index,Licensing/Index}.vue` (OPD per langkah & badge `Lintas OPD`)
  - `tests/Feature/CrossOpdWorkflowTest.php` dan pembaruan ekspektasi jumlah pada `{LicensingSchemaTest,LicensingPageTest,ApplicationSubmissionTest}.php`
- **Verifikasi:**
  - `npm run build` -> Vite production build berhasil (`3.74s`).
  - `php vendor/bin/pint --test` -> passed.
  - `php artisan test` -> 28 passed (279 assertions) pada SQLite `:memory:`.
  - `php artisan migrate:fresh --seed --no-interaction` pada `database/database.sqlite` -> `services=2; requirements=5; steps=8`.
- **Status:** Selesai. Menunggu persetujuan Handshake untuk fase berikutnya.

### Sesi 2026-12-07 — Fase 8: Dashboard Observability (Visualisasi Data)
- **Tujuan:** Membangun halaman Dashboard Observability (`/dashboard` & `/`) beserta `DashboardMetricsQuery`, instalasi `chart.js` + `vue-chartjs`, kartu statistik, grafik batang permohonan per OPD, serta Feature Test TDD.
- **Perubahan:**
  - Instalasi `chart.js` dan `vue-chartjs` via npm (`package.json`, `package-lock.json`).
  - `app/Modules/Licensing/Queries/DashboardMetricsQuery.php`
  - `app/Http/Controllers/DashboardController.php` dan pembaruan `routes/web.php` (`/` & `/dashboard` ke Dashboard, `/about` ke `About.vue`).
  - `resources/js/Pages/Dashboard/Index.vue`, `resources/js/Pages/About.vue` (menggantikan `Home.vue`), dan pembaruan navigasi di `resources/js/Layouts/MainLayout.vue`.
  - `tests/Feature/DashboardTest.php`
- **Verifikasi:**
  - `npm run build` -> Vite production build berhasil (`5.00s`).
  - `php vendor/bin/pint --test` -> passed.
  - `php artisan test` -> 31 passed (355 assertions) pada SQLite `:memory:`.
- **Status:** Selesai. Menunggu persetujuan Handshake untuk fase berikutnya.

### Sesi 2026-12-07 — Fase 9: Modul Kependudukan & Validasi NIK
- **Tujuan:** Membuat modul Population dengan warga sintetis, layanan Perekaman KTP-el pada Disdukcapil, validasi NIK wajib untuk pengajuan, serta menampilkan NIK pada dashboard petugas.
- **Perubahan:**
  - `app/Modules/Population/Models/Citizen.php`; migrasi `database/migrations/2026_12_07_000009_create_citizens_table.php` dan `database/migrations/2026_12_07_000010_add_nik_to_applications_table.php`; `database/seeders/CitizenSeeder.php`.
  - Pembaruan `database/seeders/{DatabaseSeeder,LicensingSeeder}.php`.
  - Pembaruan `app/Modules/Licensing/{Actions/SubmitApplicationAction.php,Models/Application.php,Queries/ListApplicationsQuery.php}` dan `app/Http/Controllers/ApplicationController.php`.
  - Pembaruan UI `resources/js/Pages/{Applications/Create.vue,Admin/Applications/Index.vue}`.
  - Feature test `tests/Feature/CitizenValidationTest.php`; fixture dan ekspektasi terkait diperbarui pada test aplikasi, dashboard, SLA, workflow, dan katalog layanan.
- **Verifikasi:** `npm run build` -> berhasil; `php artisan test` -> 35 passed (419 assertions); `./vendor/bin/pint` dan `./vendor/bin/pint --test` -> passed; `git diff --check` -> bersih.
- **Referensi/Commit:** Belum ada commit.
- **Status:** Selesai. Menunggu persetujuan Handshake untuk fase berikutnya.

### Sesi 2026-12-07 — Fase 10: Policy Simulator (Workflow & SLA Configurator)
- **Tujuan:** Menyediakan CRUD SLA dan langkah workflow bagi Mode Petugas serta membuktikan konfigurasi baru berpengaruh pada SLA permohonan yang masuk berikutnya.
- **Perubahan:**
  - Route dan controller `app/Http/Controllers/AdminWorkflowController.php` untuk daftar layanan, edit SLA, tambah langkah, dan hapus langkah.
  - Action `app/Modules/Licensing/Actions/{CreateWorkflowStepAction,UpdateWorkflowStepSlaAction,DeleteWorkflowStepAction}.php`; aksi konfigurasi dicatat melalui logger aplikasi.
  - Halaman `resources/js/Pages/Admin/Workflows/Index.vue` dan navigasi Mode Petugas di `resources/js/Layouts/MainLayout.vue`.
  - `app/Http/Controllers/SimulatorRoleController.php` mengarahkan petugas yang beralih ke Mode Warga keluar dari halaman admin.
  - `tests/Feature/AdminWorkflowConfigurationTest.php` meliputi akses role, CRUD, validasi, perlindungan langkah yang memiliki riwayat/merupakan langkah terakhir, penghitungan SLA dinamis untuk pengajuan baru, dan perpindahan mode.
  - Tidak ada perubahan skema database; `SlaCalculatorService` tetap menjumlahkan `sla_hours` dari `workflow_steps`.
- **Verifikasi:** Test awal (Red) gagal karena route belum tersedia; regression test perpindahan mode juga gagal sebelum perbaikannya. Setelah implementasi, `php artisan test --filter=AdminWorkflowConfigurationTest` -> 10 passed (47 assertions); `php artisan test` -> 45 passed (466 assertions); `npm run build` -> berhasil; `./vendor/bin/pint` -> passed.
- **Referensi/Commit:** Belum ada commit.
- **Status:** Selesai. Menunggu persetujuan Handshake untuk fase berikutnya.

### Sesi 2026-12-07 — Fase 11: Simulation Data Generator
- **Tujuan:** Membuat 50 permohonan sintetis untuk Mode Petugas melalui factory, seeder, endpoint, dan UI Dashboard, disertai Feature Test TDD.
- **Perubahan:**
  - `database/factories/ApplicationFactory.php` memilih NIK dari warga yang telah di-seed, membuat nama dan tanggal historis dengan Faker, serta mencatat ApplicationLog yang cocok untuk status final.
  - `database/seeders/HistoricalDataSeeder.php`, `app/Http/Controllers/SimulatorDataGeneratorController.php`, dan `routes/web.php` menyediakan generator 50 permohonan yang dibatasi ke Mode Petugas.
  - `app/Modules/Licensing/Models/Application.php` mengaktifkan factory; `resources/js/Pages/Dashboard/Index.vue` menyediakan tombol konfirmasi Generate Dummy Data khusus Mode Petugas.
  - `tests/Feature/SimulatorDataGeneratorTest.php` menguji jumlah data, NIK terdaftar, audit log/status, dan larangan akses Mode Warga.
  - Tidak ada perubahan migration atau dependensi.
- **Verifikasi:** Test awal merah karena endpoint belum ada; setelah implementasi `php artisan test --filter=SimulatorDataGeneratorTest` -> 2 passed (289 assertions); `php artisan test` -> 47 passed (754 assertions); `npm run build` -> berhasil; `php vendor/bin/pint` dan `php vendor/bin/pint --test` -> passed; `git diff --check` -> bersih.
- **Referensi/Commit:** Belum ada commit.
- **Status:** Selesai. Menunggu persetujuan Handshake untuk fase berikutnya.

### Sesi 2026-12-07 — Fase 12: Real Authentication & RBAC
- **Tujuan:** Mengganti Role Switcher dengan autentikasi Laravel dan otorisasi petugas berdasarkan `users.position_id`, mewajibkan login untuk pengajuan, serta memperbarui UI dan seluruh Feature Test terkait.
- **Perubahan:**
  - Migrasi `database/migrations/2026_12_07_000011_add_position_id_to_users_table.php`; relasi jabatan pada `app/Models/User.php`; pembaruan `database/factories/UserFactory.php`; `database/seeders/UserSeeder.php` dan `DatabaseSeeder.php`.
  - `app/Http/Controllers/AuthController.php`, `app/Http/Middleware/EnsureUserIsPetugas.php`, pembaruan `bootstrap/app.php`, `routes/web.php`, dan `app/Http/Middleware/HandleInertiaRequests.php`; penghapusan `app/Http/Controllers/SimulatorRoleController.php` serta pemeriksaan role berbasis session di controller admin/generator.
  - `resources/js/Pages/Auth/Login.vue`, pembaruan `resources/js/Layouts/MainLayout.vue` dan `resources/js/Pages/Dashboard/Index.vue`; pengguna tampil dengan nama dan jabatan, disertai tombol Logout.
  - `tests/Feature/AuthenticationAuthorizationTest.php` membuktikan akses warga 403 dan petugas 200 serta alur login/logout/seeder. Test lama terkait admin dan pengajuan kini menggunakan `actingAs()`.
  - Akun demo hasil seeder: `warga@egov.test` dan `petugas@egov.test`, keduanya memakai kata sandi simulasi `password`.
- **Verifikasi:** Test awal RBAC merah karena petugas menerima 403; setelah implementasi, `php artisan test` -> 54 passed (809 assertions); `npm run build` -> berhasil; `php vendor\bin\pint` dan `php vendor\bin\pint --test` -> passed; `git diff --check` -> bersih.
- **Referensi/Commit:** Belum ada commit.
- **Status:** Selesai. Menunggu persetujuan Handshake untuk fase berikutnya.

### Sesi 2026-12-07 — Fase 13: Citizen Dashboard (Lacak Status Izin)
- **Tujuan:** Membuat dashboard warga untuk melihat permohonan milik sendiri, status SLA, dan audit trail; menambahkan NIK sintetis ke akun warga demo.
- **Perubahan:**
  - Migrasi `database/migrations/2026_12_07_000012_add_nik_to_users_table.php` menambahkan hanya kolom nullable `users.nik`; `app/Models/User.php` mengizinkan atribut NIK.
  - `database/seeders/UserSeeder.php` menghubungkan akun warga ke NIK sintetis pertama dari `CitizenSeeder`; `database/seeders/DatabaseSeeder.php` menjalankan `CitizenSeeder` lebih dahulu.
  - `app/Modules/Licensing/Queries/ListCitizenApplicationsQuery.php` membatasi data dengan NIK akun dan memetakan SLA serta log aktor/tahapan; `app/Http/Controllers/CitizenApplicationController.php` menyajikan route `/my-applications`.
  - `resources/js/Pages/Citizen/Applications/Index.vue` menampilkan kartu permohonan dan modal timeline; `resources/js/Layouts/MainLayout.vue` menambahkan menu "Lacak Izin" untuk akun tanpa jabatan.
  - `tests/Feature/CitizenApplicationsTest.php` menguji isolasi permohonan, SLA/audit trail, akun tanpa NIK, dan autentikasi; `tests/Feature/AuthenticationAuthorizationTest.php` memverifikasi seeder memberi NIK yang benar.
- **Verifikasi:** Test awal merah karena kolom/route belum tersedia. Setelah implementasi, `php artisan test` -> 57 passed (847 assertions); `npm run build` -> berhasil; `php vendor\bin\pint` dan `php vendor\bin\pint --test` -> passed; `git diff --check` -> bersih.
- **Referensi/Commit:** Belum ada commit.
- **Status:** Selesai. Menunggu persetujuan Handshake untuk fase berikutnya.

### Sesi 2026-12-07 — Fase 14: Document Upload & Verification
- **Tujuan:** Menambahkan unggah dokumen persyaratan opsional pada pengajuan warga serta pratinjau dan verifikasi dokumen oleh petugas.
- **Perubahan:**
  - Migrasi baru `database/migrations/2026_12_07_000013_create_application_documents_table.php`; model `app/Modules/Licensing/Models/ApplicationDocument.php` dan relasi berkas pada `Application` serta `ServiceRequirement`.
  - `app/Modules/Licensing/Actions/SubmitApplicationAction.php` menyimpan unggahan ke disk `public`; `app/Http/Controllers/ApplicationController.php` memvalidasi berkas PDF/JPG/PNG hingga 2 MB dan membatasi ID persyaratan pada layanan terpilih.
  - Action `VerifyApplicationDocumentAction`, `AdminDocumentController`, enum `ApplicationAction`, serta route petugas `POST /admin/documents/{document}/verify` mencatat verifikasi pada audit trail.
  - `ListApplicationsQuery` menyajikan berkas untuk pratinjau; `resources/js/Pages/Applications/Create.vue` menambahkan input unggah; `resources/js/Pages/Admin/Applications/Index.vue` menambahkan modal pratinjau dan verifikasi.
  - `tests/Feature/ApplicationDocumentTest.php` meliputi penyimpanan file, validasi tipe/ukuran, otorisasi, pratinjau gambar, serta audit verifikasi. `php artisan storage:link` berhasil membuat link `public/storage`.
- **Verifikasi:** Test awal merah sebelum implementasi; setelah perubahan `php artisan test` -> 63 passed (878 assertions); `npm run build` -> berhasil; `./vendor/bin/pint` dan `./vendor/bin/pint --test` -> passed; `git diff --check` -> bersih.
- **Referensi/Commit:** Belum ada commit.
- **Status:** Selesai. Menunggu persetujuan Handshake untuk fase berikutnya.

### Sesi 2026-12-07 — Fase 15: Simulation Impact Evaluation
- **Tujuan:** Membuat laporan hasil simulasi berisi metrik, SLA, keterlambatan per OPD, kesimpulan otomatis, dan fitur cetak PDF khusus petugas.
- **Perubahan:**
  - `tests/Feature/SimulationReportTest.php` menguji akses petugas, agregat permohonan, rata-rata penyelesaian, serta jumlah dan tingkat overdue per OPD; test awal merah dengan 404 sebelum route dibuat.
  - `app/Http/Controllers/SimulationReportController.php` menyajikan halaman Inertia; `routes/web.php` menambahkan `GET /reports/simulation` dalam middleware `auth` dan `petugas`.
  - `app/Modules/Licensing/Queries/DashboardMetricsQuery.php` menambahkan daftar overdue per OPD yang diurutkan menurut tingkat keterlambatan.
  - `resources/js/Pages/Reports/Simulation.vue` membuat dokumen laporan, tabel metrik, kesimpulan otomatis, tanggal cetak, tombol Print-to-PDF, dan gaya cetak hitam-putih; `resources/js/Layouts/MainLayout.vue` menambahkan menu petugas dan penanda chrome untuk disembunyikan saat mencetak.
- **Verifikasi:** `php artisan test --filter=SimulationReportTest` -> 3 passed (55 assertions); `php artisan test` -> 66 passed (938 assertions); `npm run build` -> berhasil; `php vendor\bin\pint` -> passed; `git diff --check` -> bersih.
- **Referensi/Commit:** Belum ada commit.
- **Status:** Selesai. Menunggu persetujuan Handshake untuk fase berikutnya.

### Sesi 2026-12-07 — Fase 16: OPD Task Scoping
- **Tujuan:** Membatasi daftar tugas petugas berdasarkan OPD jabatan user, melindungi endpoint pemrosesan, dan menyediakan tampilan semua tugas.
- **Perubahan:**
  - `database/seeders/UserSeeder.php` menautkan `petugas@egov.test` ke jabatan Kepala Dinas DPMPTSP dan menambahkan `pupr@egov.test` pada jabatan Kepala Dinas PUPR.
  - `app/Modules/Licensing/Queries/ListApplicationsQuery.php` membatasi daftar default pada aplikasi aktif yang log langkah terkininya berada di OPD petugas; pilihan semua tugas tetap tersedia.
  - `app/Http/Controllers/AdminApplicationController.php` menyertakan OPD ke UI dan menolak aksi pada aplikasi yang langkah aktifnya bukan OPD petugas (403).
  - `resources/js/Pages/Admin/Applications/Index.vue` menampilkan OPD dan toggle “Tugas OPD Saya” / “Semua Tugas”; aksi lintas-OPD tidak ditampilkan.
  - `tests/Feature/AdminApplicationActionTest.php`, `tests/Feature/CitizenValidationTest.php`, `tests/Feature/SlaTrackerTest.php`, dan `tests/TestCase.php` menguji scoping, akses aksi, serta menyesuaikan fixture dashboard.
- **Verifikasi:** Test awal merah karena akun `pupr@egov.test` belum tersedia; setelah implementasi, `php artisan test` -> 69 passed (994 assertions); `npm run build` -> berhasil; `php vendor\bin\pint --test` -> passed.
- **Referensi/Commit:** Belum ada commit.
- **Status:** Selesai. Menunggu persetujuan Handshake untuk fase berikutnya.

### Sesi 2026-12-08 — Fase 17: In-App Notifications
- **Tujuan:** Menyediakan notifikasi database Laravel untuk pengajuan dan perubahan status izin, daftar notifikasi di UI, unread count, serta endpoint tandai dibaca.
- **Perubahan:**
  - `tests/Feature/InAppNotificationsTest.php` ditulis lebih dahulu; fase Red terkonfirmasi karena tabel `notifications` belum ada. Test mencakup penerima OPD yang tepat, warga pemohon, status disetujui/ditolak, shared props, serta penolakan akses notifikasi pengguna lain.
  - `database/migrations/2026_12_08_000420_create_notifications_table.php` dibuat dengan `php artisan notifications:table` dan diterapkan hanya dengan `php artisan migrate --path=...`; skema lain tidak diubah.
  - `app/Notifications/NewApplicationSubmitted.php` dan `app/Notifications/ApplicationStatusUpdated.php` menggunakan kanal database; kedua action Licensing mengirim notifikasi berdasarkan OPD langkah aktif dan NIK akun pemohon.
  - `app/Http/Controllers/NotificationController.php` dan `routes/web.php` menyediakan endpoint terautentikasi yang membatasi update pada notifikasi milik user.
  - `app/Http/Middleware/HandleInertiaRequests.php` membagikan unread count dan 10 notifikasi terbaru; `resources/js/Layouts/MainLayout.vue` menampilkan bell, dropdown, serta aksi tandai dibaca.
- **Verifikasi:** Test awal `php artisan test --filter=InAppNotificationsTest` -> gagal sesuai fase Red (tabel belum ada); setelah implementasi -> 3 passed (29 assertions). `php artisan test` -> 72 passed (1018 assertions). `npm run build` -> berhasil. `php vendor/bin/pint --test` dan `php vendor/bin/pint` -> passed. `php artisan migrate --path="database\migrations\2026_12_08_000420_create_notifications_table.php" --force --no-interaction` -> migration notifikasi berhasil; `git diff --check` -> bersih.
- **Referensi/Commit:** Belum ada commit.
- **Status:** Selesai. Menunggu persetujuan Handshake untuk fase berikutnya.

### Sesi 2026-12-08 — Fase 18: System Audit Log
- **Tujuan:** Mencatat perubahan SLA dan langkah workflow oleh Petugas dengan aktor, uraian, serta nilai sebelum/sesudah; menyediakan halaman riwayat khusus Petugas.
- **Perubahan:**
  - `tests/Feature/SystemAuditLogTest.php` ditulis dan dijalankan lebih dahulu; fase Red terkonfirmasi karena tabel `system_audit_logs` dan route halaman belum tersedia. Test mencakup audit perubahan SLA/tambah/hapus, format JSON, akses Petugas, tampilan aktor/detail, dan sifat append-only.
  - `database/migrations/2026_12_08_000421_create_system_audit_logs_table.php` menggunakan kolom `json` nullable dan FK user yang melindungi riwayat dari penghapusan akun.
  - `app/Modules/System/Models/SystemAuditLog.php` menyediakan relasi Petugas, cast JSON, dan menolak perubahan/penghapusan entri.
  - `app/Modules/Licensing/Actions/{UpdateWorkflowStepSlaAction,CreateWorkflowStepAction,DeleteWorkflowStepAction}.php` menulis audit secara transaksional; `SlaCalculatorService` dan workflow engine tidak diubah.
  - `app/Http/Controllers/AdminAuditLogController.php`, `routes/web.php`, `resources/js/Pages/Admin/AuditLogs/Index.vue`, dan `resources/js/Layouts/MainLayout.vue` menyediakan daftar berhalaman dan menu khusus Mode Petugas.
- **Verifikasi:** Test awal Red gagal karena tabel/route belum tersedia. Setelah implementasi, `php artisan test --filter=SystemAuditLogTest` -> 6 passed (46 assertions); `php artisan test` -> 78 passed (1058 assertions); `npm run build` -> berhasil; `php vendor/bin/pint` dan `php vendor/bin/pint --test` -> passed; `git diff --check` -> bersih.
- **Referensi/Commit:** Belum ada commit.
- **Status:** Selesai. Menunggu persetujuan Handshake untuk fase berikutnya.

### Sesi 2026-12-08 — Fase 19: Simulator Control & Reset Panel
- **Tujuan:** Membuat Pusat Kendali Simulasi bagi Petugas untuk melihat waktu dan jumlah pengajuan, serta mereset data simulasi, waktu, dan konfigurasi SLA/workflow.
- **Perubahan:**
  - `tests/Feature/SimulatorControlTest.php` ditulis lebih dahulu; fase Red terkonfirmasi karena endpoint reset dan halaman kendali belum tersedia. Test mencakup penghapusan data aplikasi/dokumen/log/notifikasi/audit, reset waktu, konfigurasi default, perlindungan data master, validasi teks konfirmasi, akses halaman, dan props Inertia.
  - `app/Modules/System/Actions/ResetSimulationAction.php` menghapus data simulasi dalam transaksi, membangun ulang konfigurasi layanan/workflow dari `LicensingSeeder`, dan menghapus session Time Travel setelah transaksi berhasil.
  - `app/Http/Controllers/SimulatorControlController.php` serta `routes/web.php` menyediakan halaman `/admin/simulator` dan endpoint `POST /simulator/reset` khusus Petugas.
  - `resources/js/Pages/Admin/Simulator/Index.vue` menampilkan waktu dan jumlah pengajuan, serta alur konfirmasi berlapis yang mengharuskan Petugas mengetik `RESET`.
  - `resources/js/Layouts/MainLayout.vue` menambahkan menu Pusat Kendali di atas Pengaturan Alur; seluruh data master users/organizations/positions/citizens dipertahankan.
- **Verifikasi:** Test awal `php artisan test --filter=SimulatorControlTest` -> 2 gagal dengan 404 (fase Red). Setelah implementasi, test terarah -> 3 passed (31 assertions); `php artisan test` -> 81 passed (1102 assertions); `php vendor/bin/pint` -> passed; `npm run build` -> berhasil (terdapat peringatan chunk JavaScript lebih dari 500 kB); `git diff --check` -> bersih.
- **Referensi/Commit:** Belum ada commit.
- **Status:** Selesai. Menunggu penetapan fase berikutnya melalui Handshake.

### Sesi 2026-12-08 — Fase 20: Dockerization & Deployment Readiness
- **Tujuan:** Menyediakan image Docker multi-stage, layanan Compose PHP-FPM/Nginx dengan SQLite default dan PostgreSQL opsional, serta panduan deployment VPS/data center.
- **Perubahan:**
  - Menambahkan `Dockerfile` dengan build aset Node, PHP-FPM 8.4 (dapat dipilih 8.3), ekstensi SQLite/PostgreSQL, Composer, dan user runtime `www-data`.
  - Menambahkan `docker-compose.yml`, `.dockerignore`, serta konfigurasi Nginx non-root di `docker/nginx/default.conf`; named volumes menyimpan database SQLite dan unggahan.
  - Memperbarui `.env.example` dan `README.md` dengan konfigurasi database Docker, petunjuk local SQLite, langkah key/migrasi, serta opsi PostgreSQL.
- **Verifikasi:** `php artisan test` -> 81 passed (1098 assertions); `npm run build` -> berhasil (peringatan chunk JavaScript lebih dari 500 kB); `vendor/bin/pint --test` -> passed; parsing YAML dan pemeriksaan statis layanan/volume/port -> passed; `git diff --check` -> bersih. Build image dan validasi Docker Compose tidak dapat dijalankan karena perintah `docker` tidak tersedia pada lingkungan ini.
- **Referensi/Commit:** Belum ada commit.
- **Status:** Konfigurasi dan dokumentasi selesai; validasi runtime Docker masih perlu dilakukan setelah Docker tersedia.

### Sesi 2026-12-08 — Lisensi MIT dan Otomasi CI
- **Tujuan:** Menetapkan lisensi MIT dan menambahkan workflow GitHub Actions untuk build serta pemeriksaan PHP pada `main`.
- **Perubahan:**
  - Menambahkan `LICENSE` MIT tahun 2026 atas nama Thortshop dan memperbarui bagian Lisensi di `README.md`.
  - Menambahkan metadata `"license": "MIT"` di `package.json`; `composer.json` telah mencantumkannya sebelumnya.
  - Menambahkan `.github/workflows/ci.yml` untuk `push`/`pull_request` ke `main`, dengan PHP 8.3, Node.js 22, instalasi dependensi, build Vite, test Laravel, dan pemeriksaan Pint.
- **Verifikasi:** `php artisan test` -> 81 passed (1093 assertions); `npm run build` -> berhasil (peringatan chunk JavaScript lebih dari 500 kB); `.\vendor\bin\pint --test` -> passed; `git diff --check` -> bersih. Workflow akan berjalan di GitHub pada push atau pull request berikutnya ke `main`.
- **Referensi/Commit:** Belum ada commit.
- **Status:** Lisensi dan konfigurasi CI selesai; hasil eksekusi workflow GitHub menunggu push/pull request ke `main`.

### Sesi 2026-12-08 — Fase 22: Modul Pengadaan Barang dan Jasa
- **Tujuan:** Membangun siklus tender, akun vendor, validasi anggaran/penawaran, audit perubahan spesifikasi, seeder, serta UI PPK dan vendor dengan TDD.
- **Perubahan:**
  - Menulis `tests/Feature/ProcurementModuleTest.php` terlebih dahulu dan mengonfirmasi fase Red sebelum implementasi; tes mencakup validasi HPS, bid di atas/sama dengan HPS, identitas vendor, transisi status, pemenang valid, audit anomali dan flag pada bid.
  - Menambahkan `app/Modules/Procurement/` (model `Vendor`, `ProcurementPackage`, `ProcurementBid`; enum status; actions transaksi untuk paket, penawaran, perubahan spesifikasi, dan transisi status), serta migrasi portabel `database/migrations/2026_12_08_000422_create_procurement_tables.php`.
  - Menambahkan `VendorSeeder` dan `ProcurementSeeder`, pengaitan akun ke vendor, middleware portal vendor, rute/controllers, props autentikasi Inertia, serta menu “Pengadaan Barang”.
  - Menambahkan tabel paket/penawaran PPK dan tabel tender terbuka vendor di `resources/js/Pages/Admin/Procurements/Index.vue` dan `resources/js/Pages/Vendor/Procurements/Index.vue`.
  - Aturan siklus/status, validasi harga, serta indikator perubahan spesifikasi diberi catatan asumsi simulasi. Referensi LKPP No. 2 Tahun 2026 dicatat sebagai peraturan Katalog Elektronik, bukan sebagai dasar transisi tender; flag adalah indikator anomali, bukan kesimpulan fraud.
- **Verifikasi:** Fase Red awal gagal pada route/seeder yang belum tersedia. Setelah implementasi: `php artisan test tests/Feature/ProcurementModuleTest.php` -> 9 passed (101 assertions); `php artisan test` -> 90 passed (1199 assertions); `.\vendor\bin\pint` -> passed; `npm run build` -> berhasil dengan peringatan ukuran chunk JavaScript >500 kB; `git diff --check` -> bersih. Pengujian memakai SQLite `:memory:` dari `phpunit.xml`.
- **Referensi/Commit:** Judul regulasi diperiksa di [peraturan.go.id Perpres No. 46 Tahun 2025](https://peraturan.go.id/id/perpres-no-46-tahun-2025) dan [peraturan.go.id Peraturan LKPP No. 2 Tahun 2026](https://peraturan.go.id/id/peraturan-lkpp-no-2-tahun-2026); belum ada commit.
- **Status:** Selesai. Langkah berikutnya tetap verifikasi Docker Fase 20 setelah Docker Engine dan Compose tersedia.

### Sesi 2026-12-08 — Fase 23: Tax & Revenue Simulator (PBB-P2)
- **Tujuan:** Membuat simulasi objek pajak dan tagihan PBB-P2 bagi warga sintetis dengan layanan penerbitan Bapenda, pembayaran warga, dan transisi tunggakan berbasis `SimulatorClock`.
- **Perubahan:**
  - Menulis `tests/Feature/TaxModuleTest.php` terlebih dahulu dan mengonfirmasi fase Red sebelum implementasi; pengujian mencakup seed objek/tagihan, penerbitan, akses tagihan milik warga, pembayaran, dashboard, batas jatuh tempo, audit log, dan pembatasan akses ke OPD Badan Pengelolaan Pendapatan Daerah.
  - Menambahkan `app/Modules/Tax/` (model `TaxObject`/`TaxBill` dan Actions penerbitan, pembayaran, serta penandaan tunggakan), migrasi `database/migrations/2026_12_08_000423_create_tax_tables.php`, config `config/tax.php`, dan `TaxSeeder` yang dipanggil oleh `DatabaseSeeder`.
  - Menambahkan endpoint dan controller Bapenda/warga, audit log untuk penerbitan/pembayaran/perubahan tunggakan, integrasi penandaan overdue pada kemajuan waktu dan penerbitan tagihan tanpa mengubah `SimulatorClock`, serta pembatasan akses menu admin berdasarkan OPD Bapenda.
  - Menambahkan halaman `resources/js/Pages/Admin/Taxes/Index.vue` dan `resources/js/Pages/Citizen/Taxes/Index.vue`, serta menu Pajak Daerah pada `MainLayout.vue`. Data/tagihan sintetis memakai dasar `UU No. 1 Tahun 2022 tentang HKPD`; nominal, jatuh tempo, parameter objek, dan status teknis diberi catatan `is_assumption: true`.
- **Verifikasi:** Fase Red awal gagal karena `TaxSeeder` belum tersedia; regresi tambahan untuk penerbitan tagihan dengan tanggal simulasi melewati jatuh tempo juga gagal sebelum integrasi lalu lulus setelah perbaikan. `php artisan test tests\Feature\TaxModuleTest.php` -> 7 passed (56 assertions); `php artisan test` -> 97 passed (1256 assertions); `php vendor\bin\pint` -> passed; `npm run build` -> berhasil dengan peringatan chunk JavaScript lebih dari 500 kB; `git diff --check` -> bersih. Pengujian Laravel memakai database testing terisolasi.
- **Referensi/Commit:** Belum ada commit.
- **Status:** Selesai. Langkah berikutnya tetap verifikasi Docker Fase 20 setelah Docker Engine dan Compose tersedia.

### Sesi 2026-12-08 — Fase 24: Modul Satu Data (Data Hub / Statistik)
- **Tujuan:** Membuat simulasi produsen data OPD dan Walidata Diskominfo, katalog serta nilai dataset tahunan, verifikasi/publikasi, audit trail, UI, dan SLA Time Travel dengan TDD.
- **Perubahan:**
  - Menulis `tests/Feature/DataHubModuleTest.php` terlebih dahulu dan membuktikan fase Red karena route dan seeder belum tersedia. Menambahkan modul `app/Modules/DataHub/` dengan model `Dataset`/`DatasetRecord`, actions pengajuan, pencatatan, verifikasi, publikasi, dan penandaan overdue; migrasi tabel dataset/record serta `config/data_hub.php`.
  - Menambahkan `DatasetSeeder` untuk tiga dataset sintetis dari Dinas Sosial, Dinas Pendidikan dan Kebudayaan, serta Dinas Ketahanan Pangan dan Pertanian; seeder didaftarkan pada `DatabaseSeeder`.
  - Menambahkan halaman OPD dan Walidata, route untuk pengajuan dataset, input record, verifikasi dan publikasi, filter status, props role Inertia, serta menu “Satu Data (Statistik)” untuk petugas.
  - Setiap perubahan dataset/record dan transisi status dicatat di `SystemAuditLog`. Integrasi `SimulatorClock` menandai data overdue setelah melewati deadline. Dasar hukum: Perpres No. 39 Tahun 2019; struktur teknis/alur status dan SLA akhir Desember untuk dataset tahunan diberi `is_assumption: true` beserta catatan.
- **Verifikasi:** Setelah fase Red, `php artisan test tests\Feature\DataHubModuleTest.php` lulus (6 tests, 71 assertions); pemeriksaan akhir `php artisan test` -> 103 passed (1350 assertions), `.\vendor\bin\pint` -> passed, `npm run build` -> berhasil dengan peringatan chunk JavaScript >500 kB, dan `git diff --check` -> bersih. Pengujian Laravel memakai database testing terisolasi.
- **Referensi/Commit:** Belum ada commit.
- **Status:** Selesai. Langkah berikutnya tetap verifikasi Docker Fase 20 setelah Docker Engine dan Compose tersedia.

### Sesi 2026-12-09 — Fase 25: Modul Pengaduan Masyarakat
- **Tujuan:** Membangun simulasi pengaduan warga dan tindak lanjut petugas OPD dengan data sintetis, audit trail, halaman warga/petugas, serta TDD.
- **Perubahan:**
  - Menulis `tests/Feature/ComplaintModuleTest.php` dan mengonfirmasi fase Red sebelum implementasi; pengujian mencakup seeder idempotent, keterikatan data ke warga, otorisasi petugas, transisi status, catatan tindak lanjut, dan audit log.
  - Menambahkan `app/Modules/Complaint/` (model, aksi pengiriman dan tindak lanjut, controller, serta konfigurasi status/transisi), migrasi `database/migrations/2026_12_09_000001_create_complaints_table.php`, dan `ComplaintSeeder` dua warga sintetis yang didaftarkan ke `DatabaseSeeder`.
  - Menambahkan endpoint `GET/POST /citizen/complaints`, `GET /admin/complaints`, dan `POST /admin/complaints/{id}/respond`; endpoint warga hanya menampilkan data warga yang terhubung, sementara endpoint petugas memakai middleware `petugas`.
  - Menambahkan `resources/js/Pages/Citizen/Complaints/Index.vue` dan `resources/js/Pages/Admin/Complaints/Index.vue`, serta menu Pengaduan Masyarakat pada `MainLayout.vue`.
  - Mencatat pembuatan dan tindak lanjut pada `SystemAuditLog`. Dasar hukum Perpres No. 76 Tahun 2013, alur/status, serta OPD dan kategori pengaduan diberi penanda asumsi simulasi; `resolved_at` dicatat saat status menjadi resolved.
- **Verifikasi:** Fase Red awal gagal pada seeder dan route/halaman yang belum tersedia. Setelah implementasi: `php artisan test tests\Feature\ComplaintModuleTest.php` -> 5 passed (65 assertions); `php artisan test` -> 108 passed (1414 assertions); `php vendor\bin\pint` dan `php vendor\bin\pint --test` -> passed; `npm run build` -> berhasil dengan peringatan chunk JavaScript lebih dari 500 kB; `git diff --check` -> bersih. Pengujian Laravel memakai database testing terisolasi.
- **Referensi/Commit:** Belum ada commit.
- **Status:** Selesai. Langkah berikutnya tetap verifikasi Docker Fase 20 setelah Docker Engine dan Compose tersedia.

### Sesi 2026-12-09 — Fase 26: Modul Pernikahan & KUA
- **Tujuan:** Membuat simulasi pendaftaran pernikahan warga, verifikasi N1-N4, koordinasi pendaftaran KUA, audit trail, dan UI warga/petugas dengan TDD.
- **Perubahan:**
  - Menambahkan `config/marriages.php`, model/aksi/controller pada `app/Modules/Marriage/`, migrasi `database/migrations/2026_12_09_000002_create_marriage_applications_table.php`, serta `MarriageSeeder` dua pengajuan sintetis yang didaftarkan ke `DatabaseSeeder`.
  - Menambahkan endpoint `GET/POST /citizen/marriages`, `GET /admin/marriages`, `POST /admin/marriages/{id}/verify-docs`, dan `POST /admin/marriages/{id}/register-kua`; akses warga dibatasi ke pengajuan miliknya, sedangkan endpoint admin memakai middleware `petugas`.
  - Mencatat pengajuan, verifikasi berkas, dan pendaftaran/jadwal KUA ke `SystemAuditLog`; dasar regulasi UU No. 1 Tahun 1974 dan PMA No. 20 Tahun 2019 disimpan bersama `is_assumption = true` dan catatan asumsi alur simulasi.
  - Menambahkan halaman `resources/js/Pages/Citizen/Marriages/Index.vue`, `resources/js/Pages/Admin/Marriages/Index.vue`, dan menu layanan di `resources/js/Layouts/MainLayout.vue`; memperbarui `AI-AGENT-PROTOCOL.md` dan daftar modul di `ECOSYSTEM.md`.
- **Verifikasi:** Tes awal `tests/Feature/MarriageModuleTest.php` gagal sebelum implementasi (Red). Sesudah implementasi: `php artisan test tests\Feature\MarriageModuleTest.php` -> 4 passed; `php artisan test` -> 112 passed (1479 assertions); `php vendor\bin\pint` selesai dan `php vendor\bin\pint --test` -> passed; `npm run build` -> berhasil dengan peringatan chunk JavaScript lebih dari 500 kB; `php artisan route:list --path=marriages` -> 5 route terdaftar; `git diff --check` -> bersih. Test Laravel berjalan pada database testing terisolasi.
- **Referensi/Commit:** Belum ada commit.
- **Status:** Selesai. Langkah berikutnya tetap verifikasi Docker Fase 20 setelah Docker Engine dan Compose tersedia.
