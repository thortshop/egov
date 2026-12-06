# AGENTS.md — Aturan Operasional Agen AI

Dokumen ini mengatur tata cara kerja wajib bagi setiap agen AI yang berkontribusi di repositori **EGOV**.

---

## 1. Aturan Fundamental

1. **Wajib Membaca `ECOSYSTEM.md`:**
   Sebelum merancang atau menulis kode apa pun, agen wajib membaca [ECOSYSTEM.md](ECOSYSTEM.md) dan memastikan seluruh rancangan mematuhi 7 Invariant EGOV serta daerah acuan Kabupaten Kuningan (Perda No. 6 Tahun 2024).
2. **Wajib Handshake Sebelum Koding:**
   Agen dilarang langsung mengeksekusi perubahan kode/file sebelum menyampaikan **Kontrak Pemahaman (Handshake)** 5-baris dan mendapatkan persetujuan eksplisit dari pengguna (`Y` / `Lanjut`). Detail mekanisme merujuk pada [AI-AGENT-PROTOCOL.md](AI-AGENT-PROTOCOL.md).
3. **Wajib TDD (Test-Driven Development):**
   Tulis test terlebih dahulu (*Red*), implementasikan kode minimal hingga lulus (*Green*), lalu rapikan kode (*Refactor*). Tidak ada fitur/perubahan logika bisnis yang ditulis tanpa test pendahulu.
4. **Dilarang Menghapus atau Melemahkan Test Agar Lulus:**
   Jika test gagal, perbaiki implementasi atau diskusikan ketidakcocokan spesifikasi dengan pengguna. Dilarang keras menghapus test, mengomentari assertion, atau melonggarkan kondisi pengujian hanya demi membuat pipeline hijau.
5. **Gunakan Surgical Edit (Patch / SEARCH-REPLACE):**
   Saat memodifikasi file yang sudah ada, lakukan perubahan secara terarah (*surgical edit*) hanya pada bagian yang relevan. Jangan menimpa seluruh isi file secara menyeluruh kecuali memang membuat file baru atau atas izin eksplisit pengguna.
6. **Simpan Logika Bisnis di `app/Modules/`:**
   Seluruh logika domain pemerintahan kabupaten (OPD, Urusan, Workflow, Audit/Event Log, dll.) wajib diorganisasikan sebagai modul terstruktur di bawah `app/Modules/` sesuai arsitektur *Modular Monolith*. Hindari menumpuk logika bisnis di `app/Http/Controllers/` atau model global tanpa batas modul yang jelas.

---

## 2. Rujukan Protokol & Standar Terkait

Setiap sesi kerja agen juga wajib mematuhi dokumen pendamping berikut:
- [AI-AGENT-PROTOCOL.md](AI-AGENT-PROTOCOL.md) — Protokol Handshake 5-baris, Aturan 3-Strike, manajemen konteks, dan larangan keras.
- [DOCS-STANDARD.md](DOCS-STANDARD.md) — Aturan Zero Hallucination, format Log Sesi, dan Definition of Done (DoD).
- [TESTING-QA-STANDARD.md](TESTING-QA-STANDARD.md) — Standar pemeriksaan kode (`./vendor/bin/pint`), eksekusi test (`php artisan test`), serta larangan penggunaan database produksi.
- [MEMORY.md](MEMORY.md) — Catatan status terkini proyek dan langkah selanjutnya yang harus dibaca di awal sesi serta diperbarui di akhir sesi.
