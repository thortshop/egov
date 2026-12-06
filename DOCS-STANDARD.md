# DOCS-STANDARD.md — Standar Dokumentasi & Pelaporan

Dokumen ini mengatur akurasi pelaporan, format pencatatan sesi, dan kriteria penyelesaian pekerjaan (**Definition of Done**) pada proyek **EGOV**.

---

## 1. Aturan Zero Hallucination

Setiap agen dan kontributor wajib menjaga akurasi faktual 100% dalam dokumentasi, komentar kode, dan laporan sesi:

1. **Klaim Wajib Disertai Bukti:**
   Setiap pernyataan mengenai keberadaan file, nama simbol/kelas/fungsi, perilaku sistem, status perbaikan, atau hasil eksekusi perintah **wajib** merujuk pada bukti konkret yang benar-benar terlihat pada sesi aktif, seperti:
   - Path file dan rentang baris (contoh: `app/Modules/Opd/Models/Opd.php`),
   - Output aktual dari perintah terminal (`php artisan test`, `./vendor/bin/pint`), atau
   - Hash/referensi commit Git yang terverifikasi.
2. **Dilarang Mengarang atau Mengisi Celah dengan Asumsi:**
   Jika suatu file belum dibaca atau suatu perintah belum dijalankan setelah perubahan terakhir, dilarang mengklaim file tersebut berisi simbol tertentu atau mengklaim test telah lulus.
3. **Asumsi Regulasi Wajib Eksplisit:**
   Dalam dokumentasi domain pemerintahan, setiap poin yang tidak ditemukan langsung pada dokumen resmi (misalnya Perda Kabupaten Kuningan No. 6 Tahun 2024) wajib diberi penanda eksplisit `is_assumption: true` beserta alasannya.

---

## 2. Format Penulisan Log Sesi

Setiap pencatatan Log Sesi di [MEMORY.md](MEMORY.md) atau laporan progres wajib menggunakan format standar berikut:

```markdown
### Sesi YYYY-MM-DD — [Judul Singkat Sesi]
- **Tujuan:** [Ringkasan tugas yang disetujui dalam Handshake]
- **Perubahan:** [Daftar path file yang dibuat atau dimodifikasi]
- **Verifikasi:** [Perintah yang dijalankan beserta hasil aktualnya, atau catatan jika belum ada kode yang dieksekusi]
- **Referensi/Commit:** [Hash commit atau bukti file terkait, jika ada]
- **Status:** [Selesai / Terhenti / Menunggu Keputusan] — [Langkah berikutnya]
```

---

## 3. Definition of Done (DoD) Saat Sesi Selesai

Suatu sesi kerja baru boleh dinyatakan **Selesai** apabila seluruh kriteria di bawah ini terpenuhi:

1. **Ruang Lingkup Selesai:** Semua tugas yang disepakati pada Kontrak Pemahaman (Handshake) telah dikerjakan sesuai invarian di [ECOSYSTEM.md](ECOSYSTEM.md).
2. **Test & Quality Check Lulus:** Seluruh pemeriksaan gaya kode (`./vendor/bin/pint`) dan seluruh suite pengujian (`php artisan test`) telah dijalankan setelah perubahan terakhir dan lulus sepenuhnya tanpa error atau test yang dilewati/dihapus (khusus sesi penulisan kode).
3. **`MEMORY.md` Diperbarui:** Status terkini, perubahan file, hasil verifikasi, Log Sesi terbaru, serta **Langkah Berikutnya** sudah diperbarui di [MEMORY.md](MEMORY.md).
