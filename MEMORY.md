# MEMORY.md — Memori Status & Konteks Proyek EGOV

Dokumen ini menjadi catatan status terkini antar-sesi agar agen dan pengembang selalu memulai dari konteks yang akurat.

---

## 1. Status Saat Ini

- **Fase:** Fase 3 Selesai — Modul Perizinan (Vertical Slice / Workflow Engine)
- **Kode Aplikasi:** Kerangka **Laravel Framework 13.45.0** terpasang (`.env` menggunakan `DB_CONNECTION=sqlite` dengan `database/database.sqlite`); modul domain `app/Modules/Organization/` (`Organization`, `Position`, serta enum) dan `app/Modules/Licensing/` (`Service`, `ServiceRequirement`, `Application`, `WorkflowStep`, `ApplicationLog`, serta enum `ApplicationStatus`, `ApplicationAction`), 7 migrasi tabel, serta seeder (`OrganizationSeeder`, `PositionSeeder`, `LicensingSeeder`) telah selesai dan teruji.
- **Artefak yang Tersedia:** 6 file SSOT (`.md`), struktur Laravel 13, modul `app/Modules/Organization/` & `app/Modules/Licensing/`, serta Feature Tests di `tests/Feature/`.

---

## 2. Keputusan & Batasan Aktif

- **Tujuan:** Simulator pemerintahan kabupaten (bukan produksi, bukan satelit Thortech).
- **Acuan Regulasi:** Kabupaten Kuningan — Perda No. 6 Tahun 2024.
- **Arsitektur:** Laravel 13+ Modular Monolith (`app/Modules/`), PHP 8.4+ (target VPS; lokal saat ini PHP 8.3), Inertia, Vue 3, Filament, SQLite (demo) / PostgreSQL (produksi).
- **Wajib Invariant:** Data fiktif tanpa NIK asli, keterlacakan `legal_basis` & `source_document` (atau `is_assumption`), konfigurasi tidak hardcode, API-first, event log audit trail, portabilitas SQLite/PostgreSQL.

---

## 3. Langkah Berikutnya

- **Prioritas Utama:** Mengembangkan Service/Workflow Engine API-first untuk memproses transisi status `Application` dan mencatat `ApplicationLog` secara otomatis (serta modul domain berikutnya di `app/Modules/`), tetap mematuhi TDD dan tanpa menyentuh UI/Frontend sebelum disetujui.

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
