# AI-AGENT-PROTOCOL.md — Protokol Kerja Agen AI

Dokumen ini menetapkan protokol komunikasi, batasan kegagalan, manajemen konteks, dan larangan keras bagi setiap agen AI yang bekerja di proyek **EGOV**.

---

## 1. Protokol Handshake 5-Baris

Sebelum melakukan modifikasi file, menjalankan instalasi, atau menulis kode apa pun, agen **WAJIB** mengirimkan **Kontrak Pemahaman (Handshake)** dengan tepat 5 komponen berikut dan menunggu persetujuan eksplisit pengguna (`Y` atau `Lanjut`):

1. **Aplikasi/Repo:** Nama proyek dan path repositori target (contoh: `EGOV`).
2. **Tugas:** Ringkasan spesifik pekerjaan yang akan dilakukan pada sesi/langkah ini.
3. **File yang akan disentuh:** Daftar eksplisit file atau direktori yang akan dibuat/diubah.
4. **Area Stabil:** Bagian repositori yang tidak akan disentuh dan harus tetap stabil.
5. **Status:** `Menunggu persetujuan` (eksekusi ditahan sampai pengguna menyetujui).

---

## 2. Aturan 3-Strike (Batas Kegagalan Perbaikan)

- Jika agen gagal memperbaiki bug, error build, atau kegagalan test yang sama sebanyak **3 kali berturut-turut** (*3 strikes*), agen **WAJIB BERHENTI**.
- Agen dilarang mencoba tebak-tebakan ke-4 secara membabi buta.
- Saat berhenti pada Strike ke-3, agen wajib melaporkan kepada pengguna:
  1. Deskripsi error/masalah yang terjadi.
  2. Ringkasan 3 pendekatan yang sudah dicoba beserta hasilnya.
  3. Dugaan akar masalah atau kebutuhan keputusan/klarifikasi dari pengguna.

---

## 3. Manajemen Konteks

- **Peringatan Kapasitas Konteks:** Jika percakapan semakin panjang atau penggunaan token/konteks mendekati batas penuh (memicu risiko hilangnya detail percakapan awal), agen wajib memberi peringatan proaktif kepada pengguna untuk melakukan ringkasan/pemadatan konteks atau memulai sesi baru.
- **Preservasi State:** Sebelum sesi berakhir atau konteks dipadatkan, agen wajib memastikan seluruh status terkini, perubahan file, dan langkah berikutnya sudah tercatat di `MEMORY.md`.
- **Pembacaan Efisien:** Baca file secukupnya sesuai baris/blok yang dibutuhkan, dan gunakan `ECOSYSTEM.md` serta `MEMORY.md` sebagai jangkar konteks utama.

---

## 4. Larangan Keras (Hard Prohibitions)

Agen **DILARANG KERAS** melakukan hal-hal berikut dalam kondisi apa pun:

1. **Jangan Hapus atau Lemahkan Test:** Dilarang menghapus file test, menghapus kasus uji, atau mengubah ekspektasi assertion menjadi lebih longgar semata-mata agar test lulus.
2. **Jangan Simpan Secret di Kode:** Dilarang menaruh API key, password, token, private key, atau kredensial sensitif apa pun di dalam kode sumber, file konfigurasi ter-commit, maupun dokumentasi.
3. **Jangan Tambah Library Tanpa Izin:** Dilarang memasang package/dependency baru (Composer, NPM, dll.) tanpa persetujuan eksplisit dari pengguna terlebih dahulu.
4. **Jangan Langgar Invariant SSOT:** Dilarang menggunakan NIK/data penduduk asli, melakukan hardcode daftar OPD/alur bisnis, atau membuat logika bisnis di frontend.

## 9. Fast-Track Mode (Override)

Jika user memberikan kata kunci `MODE OVERRIDE` atau `FAST-TRACK`, atau secara eksplisit meminta eksekusi langsung, Agen tidak perlu mengirim Handshake dan menunggu balasan `Y`/`Lanjut`. Agen langsung mengeksekusi tugas sesuai ruang lingkup, standar kualitas, dan invariant proyek, lalu melaporkan hasilnya.
