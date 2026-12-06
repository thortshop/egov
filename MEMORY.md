# MEMORY.md — Memori Status & Konteks Proyek EGOV

Dokumen ini menjadi catatan status terkini antar-sesi agar agen dan pengembang selalu memulai dari konteks yang akurat.

---

## 1. Status Saat Ini

- **Fase:** Fase 2 Selesai — Inisialisasi Laravel 13 & Skema Inti OPD/Jabatan
- **Kode Aplikasi:** Kerangka **Laravel Framework 13.45.0** terpasang (`.env` menggunakan `DB_CONNECTION=sqlite` dengan `database/database.sqlite`); modul domain `app/Modules/Organization/` (`Organization`, `Position`, serta enum `OrganizationType`, `EselonType`, `EchelonLevel`), migrasi `organizations` & `positions`, serta seeder (`OrganizationSeeder`, `PositionSeeder`) telah selesai dan teruji.
- **Artefak yang Tersedia:** 6 file SSOT (`.md`), struktur Laravel 13, modul `app/Modules/Organization/`, serta Feature Tests di `tests/Feature/`.

---

## 2. Keputusan & Batasan Aktif

- **Tujuan:** Simulator pemerintahan kabupaten (bukan produksi, bukan satelit Thortech).
- **Acuan Regulasi:** Kabupaten Kuningan — Perda No. 6 Tahun 2024.
- **Arsitektur:** Laravel 13+ Modular Monolith (`app/Modules/`), PHP 8.4+ (target VPS; lokal saat ini PHP 8.3), Inertia, Vue 3, Filament, SQLite (demo) / PostgreSQL (produksi).
- **Wajib Invariant:** Data fiktif tanpa NIK asli, keterlacakan `legal_basis` & `source_document` (atau `is_assumption`), konfigurasi tidak hardcode, API-first, event log audit trail, portabilitas SQLite/PostgreSQL.

---

## 3. Langkah Berikutnya

- **Prioritas Utama:** Mengembangkan modul domain berikutnya di `app/Modules/` (misalnya pemetaan Urusan Pemerintahan, Service/API-first untuk OPD & Jabatan, serta Event Log Audit Trail) dengan tetap mematuhi TDD dan tanpa menyentuh UI/Frontend sebelum disetujui.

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
