# ECOSYSTEM.md — Kontrak Payung Proyek EGOV

Dokumen ini merupakan **Single Source of Truth (SSOT)** tingkat ekosistem untuk proyek **EGOV**. Seluruh keputusan arsitektur, pemodelan data, alur bisnis, dan pengujian wajib tunduk pada kontrak di bawah ini.

---

## 1. Tujuan Proyek

- **Identitas:** **EGOV** adalah **Simulator Pemerintahan Kabupaten** yang ditujukan untuk **akademisi dan birokrat** sebagai sarana pembelajaran, analisis kebijakan, serta simulasi tata kelola pemerintahan daerah.
- **Batasan Scope:**
  - **Bukan aplikasi produksi** untuk layanan publik nyata atau pengelolaan data kependudukan/keuangan riil.
  - **Bukan aplikasi satelit Thortech** dan tidak terikat dengan sistem operasional internal/komersial Thortech.

---

## 2. Daerah Acuan & Dasar Regulasi

- **Daerah Acuan:** Kabupaten Kuningan.
- **Regulasi Utama:** **Peraturan Daerah (Perda) Kabupaten Kuningan No. 6 Tahun 2024** (sebagai acuan struktur organisasi perangkat daerah, urusan pemerintahan, dan tata kelola simulasi).
- Setiap perluasan aturan dari regulasi turunan (misalnya Perbup, Permendagri, atau UU terkait) harus dicatat sumber dokumennya secara eksplisit.

---

## 3. Kamus Istilah (Ubiquitous Language)

| Istilah | Definisi |
| :--- | :--- |
| **OPD** | Organisasi Perangkat Daerah — unit perangkat daerah pelaksana fungsi pemerintahan kabupaten (Sekretariat, Dinas, Badan, Inspektorat, Kecamatan, dll.) sesuai nomenklatur regulasi acuan. |
| **Urusan** | Urusan Pemerintahan — fungsi pemerintahan yang menjadi kewenangan daerah (wajib pelayanan dasar, wajib non-pelayanan dasar, pilihan, serta unsur penunjang/pendukung) yang diemban oleh OPD. |
| **legal_basis** | Atribut wajib yang menyatakan dasar hukum tertulis (pasal/ayat/peraturan spesifik) atas suatu entitas, aturan bisnis, atau status dalam simulator. |
| **source_document** | Atribut wajib yang merujuk pada nama, nomor, dan tahun dokumen sumber resmi (contoh: `Perda Kabupaten Kuningan No. 6 Tahun 2024`) tempat `legal_basis` berasal. |
| **is_assumption** | Penanda boolean (`true`/`false`) yang wajib diisi jika suatu aturan, parameter, atau status belum diatur secara eksplisit dalam regulasi sumber dan ditetapkan sebagai asumsi simulasi. |

---

## 4. INVARIANT (Wajib & Tidak Boleh Dilanggar)

Seluruh kode, skema database, API, maupun antarmuka wajib memenuhi 7 invarian berikut:

1. **Data Wajib Fiktif (Tanpa NIK Asli):**
   Seluruh data penduduk, ASN, pegawai, maupun aktor dalam simulator wajib bersifat fiktif/sintetis. Dilarang keras menyimpan atau memproses NIK asli maupun PII (Personally Identifiable Information) warga negara nyata.
2. **Ketertelusuran Regulasi (`legal_basis` & `source_document` atau `is_assumption`):**
   Setiap aturan bisnis, struktur kewenangan, maupun definisi status wajib memiliki `legal_basis` dan `source_document`, **atau** ditandai secara eksplisit dengan `is_assumption = true` beserta penjelasan asumsinya.
3. **Konfigurasi Tidak Boleh Hardcode:**
   Daftar OPD, pemetaan urusan, struktur jabatan, parameter simulasi, dan alur kerja (workflow) tidak boleh di-hardcode di dalam logika aplikasi. Semuanya harus bersifat data-driven (tersimpan di konfigurasi/database).
4. **API-First (Logika di Backend):**
   Seluruh logika bisnis, validasi aturan, dan transisi status wajib berada di backend melalui antarmuka API/service yang terstruktur. Frontend hanya bertugas menyajikan tampilan dan mengirim aksi.
5. **Event Log untuk Audit Trail:**
   Setiap aksi penting dan perubahan status/state dalam simulasi wajib menghasilkan catatan *event log* yang tidak dapat diubah (*immutable audit trail*) untuk kebutuhan telusur akademis dan evaluasi birokrasi.
6. **Portabilitas Database:**
   Skema migrasi dan query wajib kompatibel penuh untuk **SQLite** (mode demo/lokal) dan **PostgreSQL** (mode produksi/deployment). Hindari fitur atau sintaks SQL yang hanya berjalan pada satu engine saja.
7. **Modular Monolith Laravel:**
   Aplikasi dibangun sebagai *Modular Monolith* di atas Laravel, dengan pemisahan domain bisnis yang jelas di dalam direktori `app/Modules/`.

---

## 5. Tech Stack Resmi

- **Backend:** Laravel 13+, PHP 8.4+
- **Frontend & Bridge:** Inertia.js + Vue 3
- **Admin / Backoffice Panel:** Filament
- **Database:** SQLite (untuk mode demo/pengembangan lokal) dan PostgreSQL (target produksi/server)

## 6. Modul Sistem

Domain aplikasi dipisahkan ke dalam modul berikut di bawah `app/Modules/`:

- **Organization** — OPD dan jabatan.
- **Licensing** — layanan dan perizinan.
- **Population** — data warga sintetis.
- **System** — audit log dan kendali sistem.
- **Procurement** — pengadaan barang dan jasa.
- **Tax** — pajak dan pendapatan daerah.
- **DataHub** — Satu Data dan statistik.
- **Complaint** — pengaduan masyarakat.
- **Marriage (KUA)** — simulasi pendaftaran pernikahan, verifikasi berkas N1-N4, koordinasi Pemda-KUA, dan penjadwalan akad. Alur ini merupakan asumsi pembelajaran, bukan representasi layanan resmi.
