# TESTING-QA-STANDARD.md — Standar Pengujian & Penjaminan Mutu

Dokumen ini menjadi pedoman wajib pengujian (Quality Assurance) untuk seluruh pengembangan di repositori **EGOV**.

---

## 1. Perintah Wajib (Verification Gate)

Sebelum menutup sesi pengembangan kode, melakukan merge, atau menyiapkan rilis, agen/pengembang **WAJIB** menjalankan dan memastikan kedua perintah berikut lulus tanpa error:

1. **Pemeriksaan & Pemformatan Gaya Kode (Laravel Pint):**
   ```bash
   ./vendor/bin/pint
   ```
   *(Atau `./vendor/bin/pint --test` pada mode pengecekan CI tanpa memodifikasi file).*
2. **Eksekusi Seluruh Suite Pengujian:**
   ```bash
   php artisan test
   ```

---

## 2. Kebijakan Build, Deploy, dan Integritas Test

- **Dilarang Deploy Jika Gagal Build/Test:**
  Tidak boleh ada proses deployment, rilis demo, maupun deklarasi selesai jika `./vendor/bin/pint`, proses build aset frontend, atau `php artisan test` mengalami kegagalan.
- **Kepatuhan TDD:**
  Sesuai [AGENTS.md](AGENTS.md), test ditulis sebelum implementasi logika produksi. Setiap bug fix wajib disertai *regression test* yang mereproduksi bug terlebih dahulu sebelum diperbaiki.
- **Larangan Manipulasi Test:**
  Dilarang menghapus, menonaktifkan (`skip`), atau melemahkan assertion test agar pipeline tampak lulus.

---

## 3. Isolasi Lingkungan & Database Pengujian

- **Dilarang Menggunakan Database Produksi:**
  Seluruh eksekusi `php artisan test`, seeding pengujian, atau skrip eksperimen **dilarang keras** terhubung ke database produksi maupun data riil apa pun.
- **Database Testing Terisolasi:**
  Gunakan database pengujian khusus (misalnya SQLite `:memory:` atau file/skema testing terpisah di `.env.testing` / `phpunit.xml`).
- **Validasi Portabilitas:**
  Skema migrasi dan query pada test tidak boleh bergantung pada fitur eksklusif satu engine agar tetap portabel antara **SQLite (demo)** dan **PostgreSQL (produksi)**.

---

## 4. Cakupan QA Khusus Invarian EGOV

Selain kebenaran fungsional, pengujian di modul `app/Modules/` wajib memverifikasi kepatuhan terhadap invarian [ECOSYSTEM.md](ECOSYSTEM.md):

1. **Data Uji Fiktif:** Fixture, factory, dan seeder hanya boleh memakai data sintetis/fiktif (tanpa NIK asli atau identitas warga nyata).
2. **Keterlacakan Regulasi:** Pengujian entitas aturan/status memverifikasi tersedianya `legal_basis` dan `source_document`, atau flag `is_assumption = true`.
3. **Audit Trail:** Setiap aksi penting/transisi state pada API atau service teruji menghasilkan entri *event log*.
4. **Konfigurasi Dinamis:** Data OPD, urusan, dan alur kerja dapat dikonfigurasi melalui database/config tanpa hardcode di kode logika.
