# Rencana Pengembangan HafidzQuiz — Kursus Morse

> Dibuat: 8 Desember 2026. Status: seluruh rancangan awal (Section 1–4, unit 101–405; 24 unit, 144 level) sudah selesai dan lulus uji otomatis. Daftar di bawah adalah saran lanjutan, belum dikerjakan.

## Prioritas tinggi

### 1. Uji di perangkat nyata
Semua uji sejauh ini memakai audio tiruan dan mouse virtual. Yang perlu dicoba langsung:
- Kenyamanan nada 650 Hz di speaker dan earphone.
- Latensi ketukan di HP, terutama iOS Safari (audio kadang tertunda sampai ada sentuhan pertama) dan multitouch.
- Apakah ambang jeda unit 402–405 terasa pas (402: 2 / 2,5 / 8 satuan; 403: 2 / 2,3 / 6; 404 dan 405: 2 / 2,2 / 5). Nilai mudah disesuaikan di `mrLevelInfo` (`courses/morse/units.php`).
- Hasil uji menentukan apakah ambang dan nada perlu diubah sebelum menambah fitur baru.

### 2. Pengerasan sebelum rilis
- Matikan `DEV_MODE` di `src/bootstrap.php` (masih `true`, seperti semula).
- Tambahkan pembatasan laju (rate limit) pada API.
- Siapkan cadangan (backup) database SQLite secara berkala.

## Prioritas menengah

### 3. Mode senyap
Pilihan menjawab dengan ketuk atau ketik tanpa suara, untuk pemakaian di tempat umum.

### 4. Jawab dengan kunci pada soal ketik Section 1–3
Soal bertipe `type` boleh dijawab dengan kunci sebagai alternatif. Opsional; sudah tercatat di Rancangan.

### 5. Kontrol kecepatan dan nada
Pengaturan wpm dan frekuensi nada per pengguna. Fondasinya sudah ada lewat kalibrasi satuan waktu di unit 402.

### 6. Latihan harian atau mode acak
Satu sesi campur dari semua materi yang sudah dipelajari, termasuk pengulangan huruf yang sering salah.

## Prioritas rendah

### 7. Unit tambahan (Section 4 lanjutan atau Section 5)
- Kata Inggris dan kode Q.
- Percakapan dua arah (QSO).
- Tempo lebih tinggi (20 wpm ke atas).

### 8. Lencana dan statistik
- Grafik kecepatan.
- Akurasi per huruf dan peta huruf lemah.
- Tambah pencapaian (saat ini baru empat: Pendengar Pertama, Alfabet Lengkap, Penyalin Angka, Penyampai Pesan).

## Keputusan terbuka (dari dokumen rancangan)
Urutan huruf, 18 atau 15 wpm, kata Inggris, syarat tes lompat, batas putar ulang, dan mode senyap masih tercantum sebagai keputusan terbuka di Claude Doc "Rancangan Course Morse".

## Catatan lain
- Kursus Tuḥfatulaṭfāl masih draf; data ayat Tahfidz tidak ada di lingkungan pengujian, jadi belum teruji di sana.
- Alur kerja setiap perubahan: uji generator (`courses/morse/tools/uji_soal.php`), uji integrasi API, uji UI, perbarui `README.md` dan `knowledge.md` (baris P-nomor), bangun zip, sertakan commit message.
