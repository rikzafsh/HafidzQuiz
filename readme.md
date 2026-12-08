# HafidzQuiz

Aplikasi web berbentuk kuis ala Duolingo untuk **menghafal Al-Qur'an**. Responsif (PC dan HP), memakai akun pengguna untuk menyimpan XP dan capaian, dan dirancang agar course lain (hafalan matan manzumah, syair, belajar aksara) bisa ditambahkan nanti. Aplikasi bersifat **multi-kursus**: pengguna dapat mengikuti beberapa kursus sekaligus dan berpindah di antaranya. Saat ini ada tiga kursus: **Tahfidz** (hafalan Al-Qur'an, siap dipelajari), **Pawukon** (kalender Jawa: saptawara, pancawara, weton, sadwara, wuku; siap dipelajari), dan **Tuḥfatulaṭfāl** (hafalan matan manzumah, masih berstatus *segera hadir*).

> Dokumen ini dan `knowledge.md` diperbarui setiap ada permintaan baru.
> Terakhir diperbarui: 7 Desember 2026.

---

## Daftar isi

1. [Fitur](#fitur)
2. [Kursus (multi-course)](#kursus-multi-course) — termasuk [Pawukon](#kursus-pawukon), [Morse](#kursus-morse), [Aksara Jawa](#kursus-aksara-jawa), dan pencapaian lintas kursus
3. [Struktur belajar](#struktur-belajar) — kursus Tahfidz
4. [Jenis soal](#jenis-soal)
5. [Hadiah, nyawa, dan aturan skor](#hadiah-nyawa-dan-aturan-skor)
6. [Mushaf](#mushaf)
7. [Profil dan administrator](#profil-dan-administrator)
8. [Teknologi dan struktur proyek](#teknologi-dan-struktur-proyek)
9. [Instalasi dan menjalankan](#instalasi-dan-menjalankan)
10. [Konfigurasi](#konfigurasi)
11. [Data](#data)
12. [API](#api)
13. [Basis data](#basis-data)
14. [Keamanan dan penilaian di server](#keamanan-dan-penilaian-di-server)
15. [Pengujian](#pengujian)
16. [Batasan dan rencana](#batasan-dan-rencana)

---

## Fitur

- **Multi-kursus**: pilih kursus lewat tombol di bilah atas (ikon kursus + XP kursus), tambah kursus baru lewat katalog, dan berpindah kapan saja. Progres tiap kursus terpisah.
- **Belajar bertingkat** (kursus Tahfidz): Juz → Hizb → Thumn (480 thumn). Setiap thumn punya 8 level × 4 lesson, bukan sekadar daftar soal.
- **Peta belajar** dengan tombol berbentuk oktagon, warna pelangi per thumn (merah = thumn 1 … ungu = thumn 8), cincin progres, dan popup "Lesson x dari y + XP" sebelum mulai.
- **Soal acak yang beragam** (11 tipe), selalu dibuat dari ayat dalam cakupan unitnya, makin sulit seiring level.
- **Unit ulasan**: ulasan Hizb (4 level) dan ulasan Juz (8 level), serta level ulasan Rub/Nisf pada Thumn 2, 4, dan 6.
- **Lompat ke sini**: lewati thumn yang terkunci dengan tes 25 soal yang semuanya harus benar.
- **Nyawa, XP, streak harian, bintang, chest berisi dirham**, dan indikator jawaban benar beruntun.
- **Menu Mushaf**: ayat disusun seperti halaman mushaf (5 bagian berwarna, tanda ۞ di awal thumn, keterangan pembagian di margin), mode 1 atau 2 halaman, navigasi ke surah/ayat/juz/hizb/thumn/halaman.
- **Profil**: statistik dan pencapaian bertingkat.
- **Masukan pengguna** ("terlalu mudah", "terlalu sulit", "laporkan") yang tersimpan dan tampil di halaman admin (`admin.php`).
- **Ramah PC**: semua soal bisa dijawab dengan keyboard; soal lengkapi ayat mendukung seret-lepas.
- **Ikon SVG flat design** (tanpa emoji), mode gelap otomatis mengikuti sistem.
- **Penilaian di server**: browser tidak pernah menerima kunci jawaban dan tidak bisa melaporkan skornya sendiri.

---

## Kursus (multi-course)

| Kursus | Id | Status | Isi |
|---|---|---|---|
| **Tahfidz** | `tahfidz` | siap | Hafalan Al-Qur'an per thumn (lihat bagian berikutnya sampai Mushaf) |
| **Pawukon** | `pawukon` | siap | Kalender Jawa: 2 section, 10 unit, 72 level (lihat [Kursus Pawukon](#kursus-pawukon)). Berkategori `kalender` dan `budaya` |
| **Tuḥfatulaṭfāl** | `tuhfatulatfal` | draft | Hafalan matan manzumah Tuḥfatulaṭfāl. Bisa diikuti, tetapi materi dan format belajarnya belum dibuat (menampilkan halaman "segera hadir"); detail teknisnya menyusul |

**Cara kerja untuk pengguna**

- Pengguna baru **otomatis mengikuti Tahfidz**. Pengguna lama (sebelum fitur ini) juga otomatis mengikuti Tahfidz dan seluruh progres serta XP-nya menjadi milik Tahfidz.
- Tombol kursus di bilah atas menampilkan ikon kursus aktif, **XP kursus itu**, dan panah. Mengkliknya membuka dropdown **"KURSUS SAYA"** (daftar kursus yang diikuti, tanda centang pada kursus aktif) dengan tombol **"Tambah kursus baru"** di bawahnya.
- **Tambah kursus baru** membuka katalog berisi kursus yang belum pernah diikuti; **"Mulai belajar"** langsung mendaftarkan pengguna dan membuka kursus itu. Kursus yang belum siap diberi lencana "Segera hadir".
- Menu (Belajar, Mushaf, Profil) menyesuaikan kursus aktif: Mushaf hanya ada di Tahfidz.
- Profil menampilkan XP total, daftar **"Kursus saya"** beserta ringkasan dan XP masing-masing, serta pencapaian.

**Cakupan data**

| Data | Cakupan |
|---|---|
| XP | Global (`users.xp`, dasar pencapaian "Penuntut Ilmu") **dan** per kursus (`enrollments.xp`, tampil di tombol kursus) |
| Soal selesai | Per kursus (`enrollments.questions`); dijumlahkan per kategori untuk pencapaian "Penghitung Waktu" |
| Streak, dirham, rekor streak, total dirham | Global (lintas kursus) |
| Progres, sesi kuis, masukan pengguna | Per kursus |

**Untuk pengembang**: course baru ditambahkan tanpa mengubah kode platform. Panduan langkah demi langkah ada di [`courses/README.md`](courses/README.md). Panduan itu **mandiri**: berisi kontrak soal, hook `finish`, fungsi bantu PHP/JS, contoh lengkap yang sudah diuji, dan templat perintah, sehingga setiap course dapat dibuat di percakapan terpisah hanya dengan mengunggah berkas itu (menguji tetap perlu proyeknya).

---

## Kursus Pawukon

Belajar kalender Jawa lewat soal pendek. Section 1 ("Hari, Pasaran, dan Paringkelan") berisi 6 unit, 44 level, 176 lesson. Section 2 ("Mengenal Wuku") berisi 4 unit, 28 level, 112 lesson. Section berikutnya akan ditambahkan.

| ID | Unit | Level | Isi |
|---|---|---|---|
| 101 | Hitung Sisa | 6 | Kelipatan 5, 6, 7 (L1), bagi dan sisa (L2), mod 7 (L3), mod 5 (L4), mod 6 (L5), campuran (L6). Soal mod berbentuk x = n·a ± b (a ≤ 4, b ≤ n/2) agar bisa dihitung di kepala |
| 102 | Saptawara | 8 | Nama dan urutan (L1–4), hitung H-7 sampai H+7 (L5–6), hitung jauh: buang kelipatan 7, geser sisanya (L7–8; selisih sampai 31 hari) |
| 103 | Pancawara | 8 | Sama seperti 102 untuk 5 pasaran (selisih sampai 22 hari) |
| 104 | Weton | 10 | Pergeseran pekan (L1–2), hitung gabungan hari+pasaran (L3 sampai 10 hari, L4 sampai 31 hari), neptu hari (L5), neptu pasaran (L6), neptu weton (L7–8), selapan: 35a ± b dengan b ≤ 5 (L9–10) |
| 105 | Sadwara | 8 | Sama seperti 102 untuk 6 paringkelan (selisih sampai 27 hari) |
| 106 | Ulasan Section 1 | 4 | Campuran semua unit; **opsional**, tidak menahan unit atau section berikutnya |

**Section 2 "Mengenal Wuku"** (terbuka setelah semua unit inti Section 1 selesai; ulasan tidak diperlukan):

| ID | Unit | Level | Isi |
|---|---|---|---|
| 201 | Wuku 1–15 | 8 | Tiga kelompok lima wuku, tiap kelompok dua level (L1/3/5 mengenal nama dan urutan, L2/4/6 menghafal), L7 gabungan 15 wuku, L8 ujian |
| 202 | Wuku 16–30 | 8 | Sama untuk wuku 16–30; ujian L8 memuat seluruh 30 wuku, termasuk putaran Watugunuṅ ke Sintå |
| 203 | Menghitung Wuku | 8 | Wuku tetap dalam satu pekan (L1), berganti di Ahad (L2), pekan demi pekan sampai 12 (L3) dan 30 (L4), hari+wuku sampai 17 hari (L5) dan 31 hari (L6), siklus 210 hari = 6 selapan: selisih 210a ± b dengan b ≤ 7 (L7), campuran dan ujian (L8) |
| 204 | Ulasan Section 2 | 4 | Campuran semua unit; **opsional** |

- **Wuku**: 30 nama, tiap wuku berjalan 7 hari dari Ahad sampai Sabtu dan berganti tiap Ahad; satu siklus 210 hari. Data di `pwCycles()['wuku']`; aturan geser di `pwWukuMove()` (wuku maju satu tiap melewati batas Ahad).
- **Soal nama dan urutan** memakai generator siklus yang sama dengan Saptawara tetapi dibatasi ke satu *jendela* lima wuku (`win`), sehingga soal, pilihan, dan pengecoh tidak memuat wuku yang belum dipelajari.
- **Soal hitung wuku**: `wk_dekat`, `wk_pekan`, `wk_hari`, `wk_210`, `wk_fakta` (lihat `gen.php`). Penjelasan jawaban memuat pekan penuh, sisa hari, dan apakah hitungan melewati batas Ahad.
- Lompat, ujian, chest, dan pengantar mengikuti aturan Section 1.

- **Buka-kunci**: hanya Section 1 dan Unit 101 (Hitung Sisa) terbuka di awal; unit inti (101–105) berurutan menurut penyelesaian; ulasan terbuka setelah semua unit inti selesai; section berikutnya terbuka setelah semua unit inti section sebelumnya selesai. Ditegakkan di server.
- **Lompat ke sini**: hanya untuk unit inti yang terkunci di section yang sama (bukan unit pertama dan bukan ulasan); siswa yang sudah mahir bisa melewati Hitung Sisa dengan melompat ke Saptawara: 25 soal dari unit yang dilewati, semua benar, satu nyawa, +20 XP, unit yang dilewati ditandai selesai tanpa chest.
- **Ujian akhir**: lesson 4 pada level terakhir tiap unit, 15 soal, lulus ≥ 80%. Lesson biasa 10 soal. XP, nyawa, dan bintang sama dengan Tahfidz.
- **Chest**: setelah level 4, lalu tiap 3 level berikutnya selama ada (4, 7, 10); unit ulasan tanpa chest.
- **Soal**: hanya tipe `choice` dan `match` (teks Latin: `ltr: true`). Hitungan selalu dari hari ini. Istilah relatif hanya selumbari, kemarin, hari ini, besok, lusa, tulat, tubin; selebihnya "n hari yang lalu/lagi". Penjelasan jawaban selalu memuat langkah hitung.
- **Pengantar** tampil sekali per level (level pertama tiap segmen: 1, 3, 5, 7 pada unit siklus; 1, 3, 5, 6, 7, 9 pada Weton; 1–5 pada Hitung Sisa) dan bisa dibuka lagi lewat popup level. Penanda terlihat disimpan sebagai `I{level}` di tabel `progress`.
- **Hint**: istilah ditulis `[[istilah]]` pada judul soal, konteks, penjelasan, dan pengantar; klien menampilkannya bergaris bawah putus-putus dengan balon penjelasan (hover, fokus keyboard, atau ketuk) dari `data/pawukon/kamus.json`. Tidak dipasang pada opsi jawaban.
- **Kategori**: `kalender` dan `budaya`; lihat pencapaian lintas kursus di bagian Profil.

---

## Kursus Morse

Kursus `morse` (id `morse`, kategori `sandi` dan `keterampilan`) melatih **telinga dan refleks**, bukan hafalan titik-garis. Rancangannya ada di dokumen "Rancangan Course Morse"; yang sudah diimplementasikan baru **tahap 1 (Section 1: Huruf), tahap 2 (Section 2: Angka dan tanda baca), tahap 3 (Section 3: Kata dan pesan), dan awal tahap 4 (Section 4: Kirim Morse, unit 401 dan 402)**. Bagian lain tercantum di "Batasan dan rencana".

- **Metode**: bunyi dulu, bentuk kemudian; huruf selalu dibunyikan 18 wpm, jeda antarhuruf dilebarkan di awal (Farnsworth, kecepatan efektif 5 sampai 11 wpm pada huruf, 10 sampai 12 wpm pada angka dan tanda) lalu dirapatkan bertahap. Ritme dilafalkan "di-dah" (titik terakhir "dit"), bukan "titik garis".
- **Section 1 "Huruf"**: unit inti 101 E T A N · 102 M I O R · 103 S U D K · 104 G W H L · 105 F B P V · 106 C J Q · 107 X Y Z (masing-masing 6 level) dan 108 Ulasan Huruf (4 level, opsional). Total 8 unit, 46 level. Urutan huruf mengikuti kontras bunyi, bukan abjad; huruf yang mudah tertukar dipisah ke unit berbeda.
- **Section 2 "Angka dan tanda baca"** (terbuka setelah semua unit inti Section 1 selesai): 201 Angka 1–5 · 202 Angka 6–0 · 203 Angka Campur (jam, tanggal, nomor telepon) · 204 Tanda Baca (. , ? / =), masing-masing 6 level, dan 205 Ulasan Angka dan Tanda (4 level, opsional). Total Section 2: 5 unit, 28 level; seluruh kursus pada tahap 2 adalah 13 unit, 74 level. Angka diajarkan lewat aturannya (1–5: jumlah di di depan = nilai; 6–9: jumlah dah di depan = nilai − 5; 0 = lima dah).
- **Section 3 "Kata dan pesan"** (terbuka setelah unit inti Section 2 selesai): 301 Kata Pendek (kata 2–4 huruf, 8 level) · 302 Kata Panjang dan Nama (5–8 huruf, kota, nama orang, 8 level) · 303 Prosign (AR, SK, K, BT, AS, SOS; 6 level) · 304 Singkatan Umum (CQ, DE, QTH, QSL, TNX, OK, 73, 88, PSE, ES; 6 level) · 305 Pesan Lengkap (kalimat dengan angka dan tanda baca, 8 level) · 306 Ulasan Kata dan Pesan (4 level, opsional). Total Section 3: 6 unit, 40 level; seluruh kursus sekarang **19 unit, 114 level**. Kecepatan efektif: 301–302 12/14 wpm, 303–306 14/15 wpm, 305 level 7–8 18 wpm (tanpa pelebaran jeda). Chest setelah level 4 dan 7 pada unit 8 level.
- **Section 4 "Kirim Morse"** (terbuka setelah unit inti **Section 1** selesai; Section 2–3 tidak wajib): **401 Dua Tombol** (6 level), 402–405 di bawah: murid mengirim huruf dan kata dengan tombol **di** dan **dah**, **Huruf berikut**, dan **Hapus** (PC: `.`/`Z` = di, `-`/`X` = dah, Spasi = huruf berikut, Backspace = hapus, Enter = periksa); tiap tekan berbunyi nada pengiring. Level: 1 kirim huruf dengan pola ditampilkan · 2 tanpa pola · 3 dengar lalu kirim huruf · 4 kirim kata 2–3 huruf · 5 dengar lalu kirim kata · 6 ujian. Tidak ada waktu yang dinilai. - **402 Kunci Tunggal** (6 level): satu area ketuk (di PC: tahan Spasi); ketukan pendek = di, panjang = dah, dengan nada pengiring selama ditekan. **Kalibrasi**: lesson 1 level 1 selalu dimulai dengan soal kalibrasi (ketuk pendek lima kali); median lama ketukan disimpan sebagai satuan waktu pengguna (`progress`: unit 402, node `CAL`, kolom `best` dalam ms; bawaan 100 ms). Kalibrasi yang gagal (bukan 5 ketukan, di luar 15–450 ms, atau tidak rata: terpanjang > 2,2× terpendek) **tidak mengurangi nyawa**. Klien hanya mengirim waktu tekan dan lepas mentah (dari `event.timeStamp`); **server** membaca: tekanan ≥ 2 satuan = dah, jeda ≥ 2,5 satuan = huruf baru, ≥ 8 satuan = kata baru (toleransi lebar). Pratinjau bacaan di layar memakai aturan yang sama, tetapi hanya pratinjau. Umpan balik salah menampilkan kiriman, hasil bacaan, satuan, dan rata-rata dah. Level: 1 kalibrasi + huruf dengan pola · 2 huruf tanpa pola · 3 dengar lalu ketuk huruf · 4 kata 2–3 huruf · 5 dengar lalu ketuk kata · 6 ujian.
- **403 Kirim Kata** (6 level; ambang 2 / 2,3 / 6 satuan): kata dikirim dengan kunci dan jeda antarhuruf lebih ketat. Level: 1 kata 2–3 huruf · 2 kata 3–5 huruf · 3 dengar lalu kirim · 4 kata 5–7 huruf dan nama · 5 dengar lalu kirim kata 4–6 huruf · 6 ujian campur.
- **404 Kirim Pesan** (8 level; ambang 2 / 2,2 / 5): angka, jam, kata bertanda baca, dua kata, kata + **prosign** (`<AR>`, `<SK>`, `<AS>`; dikirim tanpa jeda huruf, ditampilkan ⟨AR⟩; server mengenalinya dari pola persis `.-.-.`, `...-.-`, `.-...`), pesan pendek. Level 8 ujian campur.
- **405 Ulasan Kirim** (4 level, opsional): huruf/angka, kata dengar, pesan, campuran. Jenis soal `kuncit` (tampil) dan `kuncitd` (dengar); jawaban teks berisi spasi = jeda kata.
- Seluruh kursus sekarang **24 unit, 144 level**. Unit 403–405 (kirim kata dengan jeda dinilai lebih ketat, kirim pesan, ulasan) menyusul.
- **Tipe soal `key` dan `calib`** (platform): jawaban berupa ketukan mentah `[[tekan_ms, lepas_ms], ...]` (relatif terhadap ketukan pertama, ≤ 80 ketukan, tiap tekanan ≤ 5 detik, urut waktu; selain itu 400). Penilaian lewat hook manifest `judge` (`morse_judge`); hasilnya boleh memuat `free` (kegagalan teknis tanpa kurang nyawa), `label`, `prefix` (diawalkan pada umpan balik) dan `extra` (diteruskan ke klien).
- **Tipe soal `send`** (platform): jawaban berupa kejadian mentah dari klien (Morse: pola per huruf dipisah spasi, kata dipisah `/`, mis. `.- -...`); **server** yang menerjemahkannya lewat hook manifest `decode` (`morse_decode`) dan menilai, sehingga jawaban tidak bisa dipalsukan. Karakter selain `.`, `-`, spasi, `/` atau panjang > 200 ditolak (400). Umpan balik memuat apa yang diterima server ("Kamu kirim ·− (terbaca: A)"). Soal heard-kirim (`kirimd`) membawa jadwal bunyi seperti soal dengar biasa.
- **Prosign** dikirim sebagai satu "huruf" panjang tanpa jeda antarhuruf: di teks bunyi ditulis `<AR>` (`mrSchedule` memahami token `<...>`; `mrTokens`, `mrTokPat` di `data.php`). Singkatan dikirim huruf demi huruf. BT berpola sama dengan tanda `=`.
- **Bank data Section 3** (`data/morse/`): `kata.json` (kata), `nama.json` (kota dan orang), `pesan.json` (73 pesan), `istilah.json` (prosign, singkatan, dan cetakan percakapan radio `tukar` dengan tanda panggilan acak). Semua huruf besar dan hanya memakai simbol yang sudah dipelajari.
- **Jenis soal Section 3**: `katap` (bunyi kata → pilih kata), `kata` (ketik), `frase` (2–3 kata, ketik), `arti` (bunyi prosign/singkatan → pilih artinya), `sandi` (kode → pilih bunyi), `pasangarti` (kode ↔ arti), `tulis` (bunyi → ketik kode), `akhir` (pesan berakhir prosign → pilih prosignnya), `tukar` (percakapan radio singkat, ketik), `pesan` (pilih salinan; pengecoh berbeda satu kata, satu angka, atau urutan) dan `pesank` (ketik pesan). Pencapaian "Penyampai Pesan" (statistik `kataDone`).
- **Level unit angka dan tanda**: 201/202 seperti unit huruf (dengar, ritme dan pasangan, kelompok 2–5 angka, huruf dan angka bercampur) · 203 level 1 jam (4 angka) · 2 tanggal (6 angka) · 3 nomor telepon (6–8 angka) · 4 ketiganya bercampur · 5 ketik semua · 6 ujian · 204 level 4 satu kata + tanda, level 5 dua kata dengan tanda (ketik sertakan tanda baca; spasi diabaikan) · 205 ulasan: angka, tanda, lalu format dan kalimat. Pilihan jawaban format memakai bentuk baca (14.32, 07-12-26, 0812-3456) tetapi pada soal ketik yang diketik hanya angkanya; pengecoh menjaga format tetap sah (jam ≤ 23.59, tanggal nyata).
- **Level unit huruf**: 1 kenali huruf baru (dengar → pilih) · 2 huruf dan ritmenya (pilih bunyi, pasangkan) · 3 huruf baru dan lama · 4 kelompok 2–3 huruf (pilih, ketik) · 5 kelompok 3–5 huruf dan kata nyata, jeda lebih rapat · 6 ujian 15 soal (≥80%).
- **Soal** (`courses/morse/gen.php`): `dengar` (bunyi → pilih huruf), `ritme` (huruf → pilih salah satu dari tiga bunyi), `pasang` (huruf ↔ "di-dah"), `grup` (bunyi beberapa huruf → pilih urutan), `salin` (bunyi → **ketik**), `kata` (bunyi kata → ketik; kata dari `data/morse/kata.json`, hanya yang hurufnya sudah dipelajari). Section 2 menambah `jam`/`tanggal`/`telp` (pilih) dan `jamk`/`tanggalk`/`telpk` (ketik) serta `tanda` (kata atau dua kata + tanda baca, ketik). Pengecoh dipilih dari huruf yang sudah dipelajari dan bunyinya paling dekat (jarak edit pola + tabel pasangan rawan S/H, U/V, B/D, G/Q, K/R, A/N, M/O).
- **Bunyi**: server mengirim jadwal `[[mulai_ms, durasi_ms], ...]` (bukan teks huruf); klien membangkitkan nada sinus 650 Hz dengan Web Audio dan menjadwalkannya pada jam `AudioContext`. Tombol **Putar** dan **Lambat** (×1,6, tersimpan di `localStorage`); soal diputar otomatis sekali. **Ujian dan tes lompat**: bunyi utama paling banyak 3 putaran (putar pertama + 2 ulang).
- **Mengetik jawaban**: tipe soal `type`; server menormalkan (huruf besar, spasi diabaikan). Enter memeriksa; Enter pada kolom kosong memutar ulang bunyi.
- **Pengantar**: tampil sekali per level (unit 101: level 1, 3, 5; unit lain: level 1; ulasan: level 1), dengan tombol contoh bunyi. Hint `[[istilah]]` dari `data/morse/kamus.json` (morse, di, dah, wpm, farnsworth, ...).
- **Aturan umum** sama dengan Pawukon: 4 lesson per level, buka-kunci berurutan, chest setelah level 4, tes lompat 25 soal semua benar (hanya di dalam section, tidak ke unit pertama dan tidak ke ulasan), ulasan opsional.
- **Pencapaian course**: Pendengar Pertama (level selesai), Alfabet Lengkap (unit huruf selesai), Penyalin Angka (unit inti Section 2 selesai; statistik profil `angkaDone`).
- **Perubahan platform** untuk Morse: tipe soal `type` (`src/quiz.php`: `quiz_norm`, `quiz_check`), bidang `audio` dan `optAudio` pada soal `choice` serta tombol putar dan kolom ketik di `assets/js/quiz.js`, gaya `.abar` `.abtn` `.tin` di `assets/css/app.css`. Pemutar bunyi disediakan modul course lewat `Courses.<id>.audio = { play(spec, {slow}), stop(), ready() }`.

---

## Kursus Aksara Jawa

Kursus `aksarajawa` (id `aksarajawa`, kategori `budaya` dan `keterampilan`, warna #c8553d) mengajarkan aksara Hanacaraka. Dibangun di atas **mesin abugida** yang dipakai ulang (`courses/_abugida/`, tanpa `course.php` sehingga tidak terdaftar sebagai kursus): data aksara, unit, kata, alias, dan papan huruf ada di `data/abugida/<paket>.json`; kursus baru (Kawi, Bali, dll.) cukup membuat manifest kecil, pembungkus `abInit('<id>','<paket>')`, dan konfigurasi JS `abugidaCourse({...})`.

- **Tahap 1 (Section 1 "Aksara Nglegena")**: 10 unit, 43 level, 23 aksara urut varga (ka ga ṅa · ca ja ña · ta da na · ṭa ḍa ṇa · pa ba ma · ya ra la wa · ša ṣa sa ha, tanpa mahaprana). Unit inti 101–107 (baris), 108 Mirip tapi Beda (pasangan aksara serupa), 109 Kata Nglegena (29 kata, perlu ditinjau pemilik), 110 Ulasan Aksara (opsional).
- **Transliterasi** sesuai arahan pemilik (ṅ ñ ṭ ḍ ṇ š ṣ). Jawaban ketik juga menerima alias ASCII (nga, nya, tha, dha). Soal ketik menampilkan papan huruf khusus.
- **Soal**: `a2l` (aksara → pilih bacaan), `l2a` (bacaan → pilih aksara), `ketik`, `pasang`, soal kata. Aturan umum sama dengan kursus lain (4 lesson per level, ujian 15 soal ≥80%, tes lompat 25 soal, chest).
- **Font**: Noto Sans Javanese (berkas woff2 400 dan 700 di `assets/fonts/`, lisensi OFL disertakan), dimuat hanya untuk rentang U+A980–A9DF. Bila ada masalah tampilan, pemilik akan menyediakan fon khusus.
- **Menyusul**: Section 2 sandangan (tipe soal `tile` baru), Section 4 angka, Section 3 pasangan dan tanda baca (ditunda), aksara swara/murda/rékan, paugeran. Pembedaan ŏ (kĕrĕt taruṅ dan dirgamutak) belum dilakukan (krŏ hanya ꦏꦽꦴ).

## Struktur belajar

> Bagian ini sampai **Mushaf** menjelaskan kursus **Tahfidz**.

Setiap juz berisi **19 unit**, berurutan:

```
[ Thumn 1 … Thumn 8 (hizb ganjil) ]  →  Ulasan Hizb
[ Thumn 1 … Thumn 8 (hizb genap)  ]  →  Ulasan Hizb
Ulasan Juz
```

| Unit | Level | Lesson per level | Cakupan soal |
|---|---|---|---|
| **Thumn** | 8 (+ level 9 "Ulasan" pada Thumn 2, 4, 6) | 4 | Ayat dalam thumn itu |
| **Level 9: Ulasan Rub / Nisf** | 1 (di akhir) | 4 | Dari awal hizb sampai thumn itu (kumulatif). Thumn 2 dan 6 = "Ulasan Rub", Thumn 4 = "Ulasan Nisf". Thumn 8 tidak punya level ini karena sudah ada Ulasan Hizb |
| **Ulasan Hizb** | 4 | 4 | Seluruh ayat dalam satu hizb |
| **Ulasan Juz** | 8 | 4 | Seluruh ayat dalam satu juz |

Tingkat kesulitan per level thumn:

| Level | Fase | Isi |
|---|---|---|
| 1–3 | Dasar | Melengkapi ayat, menyambung ayat, menebak ayat sesudahnya |
| 4–5 | Menengah | + ayat sebelumnya, nomor ayat, harakat akhir kata |
| 6–8 | Mahir | + pencocokan awal–akhir ayat, pencocokan awal ayat–nomor, i'rab, kata yang mirip, kata terakhir ayat |

Pemetaan kesulitan lain: Ulasan Hizb (level 1–4) memakai tingkat 3, 5, 7, 8. Level 9 (ulasan) memakai tingkat 4, 6, 7, 8 per lesson.

### Ujian akhir dan penyelesaian unit

- **Ujian akhir** = lesson ke-4 pada level terakhir unit (Thumn dan Juz: level 8, Hizb: level 4): **15 soal, lulus dengan skor ≥ 80%**.
- Unit dianggap **selesai** bila ujian akhir lulus, atau dilewati lewat tes lompat.
- Lesson lain otomatis lulus asal diselesaikan sebelum nyawa habis.

### Aturan buka-kunci

- Level terbuka berurutan; level berikutnya terbuka setelah keempat lesson level sebelumnya selesai.
- **Thumn pertama tiap juz selalu terbuka**; thumn berikutnya terbuka setelah thumn sebelumnya selesai. Pengguna bebas memilih juz mana pun, tidak harus urut dari juz 1.
- Thumn yang tidak punya ayat atau titik awalnya tidak konsisten tidak memblokir thumn berikutnya.
- Ulasan Hizb terbuka setelah 8 thumn hizb itu selesai. Ulasan Juz terbuka setelah kedua Ulasan Hizb selesai. Ulasan **tidak menahan** thumn berikutnya, dan level 9 juga tidak menahan thumn berikutnya.

### Lompat ke sini

Setiap thumn yang terkunci punya tombol biru "LOMPAT KE SINI?". Tesnya:

- 25 soal dari thumn yang akan dilewati (thumn sebelumnya di juz yang sama yang belum selesai).
- **Semua harus benar.** Satu salah langsung gagal (tanpa nyawa).
- Jika berhasil: thumn yang dilewati ditandai selesai (tanpa bintang, **tanpa chest**), thumn tujuan terbuka, dan pengguna mendapat 20 XP.

---

## Jenis soal

Semua soal Tahfidz dibuat acak di `courses/tahfidz/gen.php`. Bobot kemunculan per level ada di konstanta `LEVEL_TYPES`.

| Kode | Tipe | Deskripsi | Mulai level |
|---|---|---|---|
| `lengkapi` | Lengkapi ayat | Isi 1–3 rumpang dengan kata (ketuk, angka keyboard, atau seret-lepas). Level 1: 1 rumpang, level 2: maks 2, level 3+: maks 3 | 1 |
| `sambung` | Sambung ayat | Lanjutkan ayat dari potongan awal; titik potong di waqaf terdekat dari tengah ayat (cadangan: kata tengah) | 1 |
| `sesudah` | Ayat sesudahnya | Pilih ayat setelah ayat yang ditampilkan | 2 |
| `sebelum` | Ayat sebelumnya | Pilih ayat sebelum ayat yang ditampilkan | 4 |
| `nomor` | Nomor ayat | Ayat → nomor, atau nomor → bunyi ayat | 4 |
| `ikrab` | Harakat akhir | Pilih harakat akhir kata yang ditandai | 4 |
| `match_ends` | Pencocokan awal–akhir | Cocokkan 3–5 awal ayat dengan akhir ayatnya | 6 |
| `match_nomor` | Pencocokan awal–nomor | Cocokkan awal ayat dengan nomor ayatnya (satu surah) | 6 |
| `terakhir` | Kata terakhir | Tebak kata terakhir ayat; pengecoh = kata terakhir ayat lain yang berima mirip | 6 |
| `irab` | I'rab | Kata dengan damir, mis. رَبِّهِمْ / رَبُّهُمْ / رَبَّهُمْ (harakat damir harus menyesuaikan) | 6 |
| `mirip` | Kata mirip | Awalan و/ف, awalan kata kerja ي/ت, dan damir (هم/كم/هن/ها), mis. يعملون / تعملون, مِنْهُمْ / مِنْكُمْ, وَمَا / فَمَا | 6 |

Catatan:

- Kata yang memuat tanda khusus di luar harakat standar dilewati oleh soal `irab` dan `mirip`. Bila tidak ada kata yang cocok, soal otomatis diganti tipe lain.
- Jumlah soal per lesson: `8 + floor(jumlah_ayat/10)`, maksimal 12. Ujian akhir dan lesson ke-4 level ulasan: 15 soal.
- Soal yang dijawab salah diulang di akhir sesi dan tidak mendapat kredit percobaan pertama.

### Tipe soal tambahan (course Morse)

Selain `choice`, `fill`, dan `match`, platform mengenal:

- **`type`**: jawaban diketik. Server membandingkan `quiz_norm(jawaban)` (huruf besar, semua spasi dibuang) dengan `quiz_norm(ans)`. Klien menampilkan kolom ketik besar; Enter memeriksa.
- **Soal bersuara**: `choice` dan `type` boleh memuat `audio: {ev: [[mulai_ms, durasi_ms], ...], total, max?}`. Klien menampilkan tombol Putar dan Lambat (dan sisa putaran bila `max` ada) dan memutar bunyinya lewat `Courses.<id>.audio.play`. `choice` boleh memuat `optAudio` (satu jadwal per opsi): memilih opsi memutar bunyinya.

### Tambahan soal untuk abugida (course Aksara Jawa)

- **`type` dengan `accept`**: larik jawaban alternatif yang diterima (setelah `quiz_norm`); larik dibuang sebelum dikirim ke klien. Bentuk NFD dari jawaban baku ikut diterima.
- **`keys`**: larik huruf khusus yang ditampilkan sebagai papan huruf di bawah kolom ketik; **`cls`**: kelas CSS pada konteks (mis. `big` untuk aksara besar).
- **`choice` mode `aks`**: opsi berupa aksara (`.opts.aks`).

### Keyboard

| Layar | Tombol |
|---|---|
| Soal pilihan | `1`–`9` atau tombol panah memilih, `Enter` memeriksa lalu lanjut |
| Lengkapi ayat | Angka mengisi kotak kosong berikutnya, `Backspace` menghapus, `Enter` memeriksa |
| Pencocokan | `1`–`5` (kolom kiri: akhir/nomor), `Q W E R T` (kolom kanan: awal ayat) |
| Peta belajar | `Enter` memulai dari popup, `Esc` menutup popup |
| Mushaf | `←` halaman berikutnya, `→` halaman sebelumnya (arah baca mushaf) |

---

## Hadiah, nyawa, dan aturan skor

| Hal | Aturan |
|---|---|
| Nyawa | 5 per sesi. Tes lompat: 1 |
| XP lesson | 10 (ulang: 5), bonus +5 bila semua benar di percobaan pertama |
| XP ujian akhir | 20 (ulang: 10), bonus +10. Ujian yang gagal: 0 XP |
| XP tes lompat | +20 bila berhasil |
| Bintang | 100% = 3, ≥ 85% = 2, selainnya = 1 |
| Streak | Naik bila belajar di hari berurutan. Bila kemarin dan hari ini belum belajar, streak yang tampil **hangus (0)** dan mulai lagi dari 1 saat belajar. **Streak terpanjang** tetap tersimpan dan dipakai untuk pencapaian |
| Beruntun | Label "N BERTURUT-TURUT" muncul mulai 2 benar beruntun; bar menjadi oranye mulai 3 |
| Chest | Dua per unit thumn: setelah level 4 dan level 7 selesai. Isi acak **10–20 dirham**, sekali per chest. Hanya terbuka bila lesson level itu benar-benar dikerjakan (bukan lewat lompat) |
| Waktu | Dihitung server dari sesi dimulai sampai selesai, ditampilkan di layar "Lesson selesai" |

Layar "Lesson selesai" menampilkan tiga kartu: Total XP, Waktu, Akurasi, ditambah bintang dan streak.

---

## Mushaf

Menu **Mushaf** (di bawah Belajar) menampilkan ayat seperti halaman mushaf:

- Data pembagian halaman dari `data/mushaf.json` (hasil konversi Excel). Data mencakup **seluruh mushaf: 604 halaman, 3.012 bagian** (132 di antaranya terpotong di tengah ayat).
- Satu halaman = **15 baris** (format Madani). Pemenggalan baris pada ayat dan indeks kata tertentu akan ditambahkan nanti; saat ini tiap bagian mengalir bebas di dalam baris.
- Satu halaman terbagi **5 bagian** (halaman 1–2: 1 bagian) dengan latar **merah, kuning, hijau, biru muda, ungu**. Bagian mengalir di dalam baris, dan pembagiannya boleh jatuh di tengah ayat (diatur kolom `Word_Count`).
- Penanda akhir ayat berbentuk lingkaran bernomor. Spanduk surah (dengan basmalah, kecuali Al-Fatihah dan At-Taubah) muncul di awal surah.
- Tanda **۞** disisipkan di awal tiap thumn bila teks ayat belum memilikinya.
- **Keterangan pembagian** di margin luar halaman, sejajar dengan baris tanda ۞: `1/8 Hizb 1`, `1/4`, `3/8`, `1/2`, `5/8`, `3/4`, `7/8`, dan `Awal Hizb N` untuk thumn pertama. Rumusnya: thumn ke-t dimulai pada (t−1)/8 hizb.
- **1 atau 2 halaman**: mode dua halaman tampil seperti mushaf terbuka (halaman ganjil di kanan, genap di kiri) dan hanya tersedia di layar selebar ≥ 760px.
- **Satu halaman penuh dalam satu layar tanpa scroll**: tinggi halaman dihitung dari ruang layar, ukuran huruf dicari otomatis (pencarian biner, jarak baris dirapatkan bila perlu). Berlaku untuk layar dari 1366×768 sampai 320×568.
- **Navigasi**: tombol "Navigasi" membuka panel dengan tab Surah (+ayat), Juz, Hizb, Thumn, dan Halaman. Ayat tujuan disorot. Tujuan di luar data memberi pesan yang jelas.

---

## Profil dan administrator

### Menu utama

Sidebar kiri (PC, berlabel), sidebar ikon (tablet ≤ 1000px), atau tab bawah (HP ≤ 700px). Isinya mengikuti kursus aktif ditambah **Profil**: untuk Tahfidz **Belajar**, **Mushaf**, **Profil**; untuk Tuḥfatulaṭfāl **Belajar**, **Profil**. Layar kuis dan layar hasil tampil penuh tanpa menu.

### Profil

Banner dan avatar, nama, tanggal bergabung, kartu statistik (streak dengan keterangan "Terpanjang", XP, dirham dengan keterangan "Total didapat", thumn selesai), dan **pencapaian bertingkat**. Pencapaian selalu dihitung dari **nilai tertinggi yang pernah diraih**: streak terpanjang (bukan streak saat ini, yang bisa hangus) dan total dirham yang pernah didapat (tidak berkurang bila dirham kelak dibelanjakan). XP tidak pernah berkurang.


| Pencapaian | Ambang level |
|---|---|
| Api Semangat (streak terpanjang) | 3, 7, 14, 30, 100, 365 hari |
| Penuntut Ilmu (XP) | 100, 500, 1.000, 5.000, 10.000, 30.000 |
| Penghafal (thumn selesai; khusus Tahfidz, disediakan modul kursus) | 1, 4, 8, 16, 48, 160, 480 |
| Pengumpul Dirham (total dirham yang pernah didapat) | 20, 100, 300, 1.000 |
| Pakar Kalender (level selesai, lintas kursus berkategori `kalender`) | 5, 15, 40, 100, 250, 500 |
| Penghitung Waktu (soal selesai, kategori `kalender`) | 100, 500, 1.000, 5.000, 10.000, 30.000 |
| Penjaga Budaya (unit selesai, kategori `budaya`) | 1, 3, 5, 10, 25, 50 |

Tiga pencapaian terakhir dihitung server per **kategori kursus** (manifest `categories`) dan hanya tampil bila pengguna mengikuti kursus berkategori itu. Level selesai = keempat lesson lulus; unit selesai = ujian akhir lulus atau dilompati (unit yang dilompati dihitung, level di dalamnya tidak); soal selesai = soal yang akhirnya terjawab benar dalam sesi yang selesai (tes lompat tidak dihitung).

Tombol di profil: Muroja'ah bebas (kuis lama; hanya saat kursus aktif Tahfidz), Laporan masukan (khusus admin), Keluar. Kartu statistik, pencapaian, dan tombol khusus kursus disediakan modul klien masing-masing kursus.

### Halaman admin: `admin.php`

Hanya untuk akun yang namanya tercantum di `ADMIN_USERS` (`src/bootstrap.php`). Isi: ringkasan jumlah masukan, rekap per tipe soal, 10 lesson paling bermasalah, daftar masukan dengan filter (**kursus**, jenis, tipe soal, status, ID unit), tombol "Selesai" untuk menandai sudah ditangani, dan ekspor CSV. Soal dan jawaban pengguna diambil server dari catatan sesi, bukan dari kiriman browser.

---

## Teknologi dan struktur proyek

**PHP** (tanpa framework) · **SQLite** via PDO · **JavaScript** vanilla · **CSS** biasa. Tidak ada langkah build.

Arsitekturnya **platform + course**: platform mengurus akun, XP, streak, dirham, pendaftaran kursus, dan mesin sesi kuis; setiap kursus berisi materi dan aturan belajarnya sendiri.

```
HafidzQuiz/
├── app.php                     Halaman utama (shell HTML; memuat skrip JS otomatis, versi aset otomatis)
├── api.php                     Router API tipis: aksi platform + meneruskan aksi kursus ke modul kursus
├── admin.php                   Laporan masukan pengguna (lintas kursus)
├── quran_json_parser.php       Parser ayat & pemotong ayat (dipakai Tahfidz dan kuis lama)
├── README.md · knowledge.md    Dokumentasi
│
├── src/                        PLATFORM (kode bersama semua kursus)
│   ├── bootstrap.php           Sesi, zona waktu, konstanta (DEV_MODE, ADMIN_USERS, DEFAULT_COURSE), out()/fail()
│   ├── db.php                  Koneksi SQLite, skema, migrasi otomatis
│   ├── courses.php             Registry kursus, pendaftaran (enroll), progres per kursus
│   ├── users.php               Pengguna, streak, award() (pemberian XP)
│   └── quiz.php                Mesin sesi kuis generik: newAttempt, check, finish, feedback
│
├── courses/                    KURSUS (satu folder per kursus)
│   ├── README.md               Panduan menambah kursus baru
│   ├── tahfidz/                Kursus Tahfidz
│   │   ├── course.php          Manifest
│   │   ├── boot.php            Memuat kode kursus
│   │   ├── data.php            Data Al-Qur'an: surah(), thumns(), thumnAyat(), ...
│   │   ├── gen.php             Pembuat soal
│   │   ├── units.php           Unit/level/lesson, chest, lompat, penerapan hasil sesi
│   │   ├── mushaf.php          Logika halaman mushaf
│   │   ├── handlers.php        Aksi API kursus + hook finish & profile
│   │   └── tools/              Alat CLI: csv_ke_thumn.php, xlsx_ke_mushaf.php, cek_thumn.php
│   ├── pawukon/                Kursus Pawukon (kalender Jawa)
│   │   ├── course.php          Manifest (categories: kalender, budaya)
│   │   ├── data.php            Siklus, neptu, istilah hari relatif, pembantu mod
│   │   ├── gen.php             Pembuat soal (choice dan match; 21 kode soal)
│   │   ├── intro.php           Isi layar pengantar per level
│   │   ├── units.php           Section/unit/level, buka-kunci, chest, lompat, hasil sesi
│   │   ├── handlers.php        Aksi API + hook finish, profile, stats
│   │   └── tools/uji_soal.php  Uji otomatis generator (jawaban diperiksa dengan simulasi hari demi hari)
│   ├── morse/                  Kursus Morse (tahap 1–4b: huruf, angka dan tanda, kata dan pesan, kirim dua tombol dan kunci tunggal)
│   │   ├── course.php          Manifest (categories: sandi, keterampilan)
│   │   ├── data.php            Pola ITU, lafal "di-dah", huruf tiap unit, pengecoh, jadwal bunyi (Farnsworth), bank kata
│   │   ├── gen.php             Pembuat soal: dengar, ritme, pasang, grup, salin, kata
│   │   ├── intro.php           Pengantar per unit dan level (dengan contoh bunyi)
│   │   ├── units.php           Section/unit/level, buka-kunci, chest, lompat, kecepatan efektif, hasil sesi
│   │   ├── handlers.php        Aksi API + hook finish, profile, stats
│   │   └── tools/uji_soal.php  Uji otomatis generator (bunyi diterjemahkan balik oleh dekoder bebas)
│   └── tuhfatulatfal/
│       └── course.php          Manifest (status draft)
│
├── assets/
│   ├── css/app.css             Gaya
│   └── js/
│       ├── core.js             Pembantu DOM, panggilan API, state, keyboard, registry Courses
│       ├── icons.js            Ikon SVG flat
│       ├── quiz.js             Mesin sesi kuis klien
│       ├── shell.js            Menu, bilah atas, pemilih kursus, katalog, layar masuk, profil
│       ├── boot.js             Titik masuk
│       └── courses/
│           ├── morse.js        Modul klien Morse (peta, pengantar, pemutar bunyi Web Audio)
│           ├── pawukon.js      Modul klien Pawukon (peta bersection, pengantar); memakai nodeSvg/chestSvg dari tahfidz.js
│           ├── tahfidz.js      Modul klien Tahfidz (daftar juz, peta belajar, Mushaf)
│           └── tuhfatulatfal.js  Modul klien Tuḥfatulaṭfāl ("segera hadir")
│
├── data/
│   ├── {1..114}.json           Teks ayat per surah (dari repo asli)
│   ├── thumn.json · thumn.csv  Titik awal 480 thumn (dibaca aplikasi · sumber yang diedit)
│   ├── mushaf.json · Mushaf_Page_Division.xlsx   Pembagian halaman mushaf (dibaca aplikasi · sumber yang diedit)
│   ├── morse/kata.json · kamus.json   Bank kata Indonesia (huruf besar) untuk soal kata · penjelasan istilah hint Morse
│   └── pawukon/kamus.json      Penjelasan istilah untuk hint (selumbari, tulat, tubin, modulo, neptu, selapan, ...)
└── storage/                    Dibuat otomatis: hafidz.sqlite, surah_names.json, .htaccess
```

Urutan pemuatan skrip klien: `core → icons → quiz → shell → courses/* → boot`. Kode PHP kursus hanya dimuat saat kursus itu dipakai.

File dari repo asli yang tetap dipakai: `index.php`, `quiz.php`, `generate.php` (kuis lama, kini "Muroja'ah bebas"), dan `assets/js/script.js` serta `assets/css/style.css` milik kuis lama; semuanya tetap di tempatnya.

---

## Instalasi dan menjalankan

**Kebutuhan**: PHP 8.1 atau lebih baru (diuji dengan 8.3) dengan ekstensi `pdo_sqlite`, `mbstring`, `json`, dan sesi. Ekstensi `zip` hanya diperlukan untuk `courses/tahfidz/tools/xlsx_ke_mushaf.php` (tidak diperlukan bila memakai CSV).

```bash
# dari folder proyek
php -S localhost:8080
# lalu buka http://localhost:8080/app.php
```

Di hosting Apache/Nginx: letakkan proyek di folder web, pastikan folder `storage/` dapat ditulis oleh PHP. `storage/.htaccess` menolak akses langsung (Apache); untuk Nginx tambahkan aturan yang menolak `/storage/`.

Langkah pertama:

1. Buka `app.php`, pilih **Daftar**, buat akun (nama pengguna 3–30 karakter: huruf, angka, `_ . -`; kata sandi minimal 6 karakter).
2. Untuk membuka halaman admin, daftar dengan nama pengguna `admin` atau ubah `ADMIN_USERS` di `src/bootstrap.php`.
3. Database SQLite dan tabelnya dibuat otomatis saat pertama kali dipakai. Database lama dimigrasi otomatis, tanpa kehilangan data (lihat di bawah).

Setelah mengubah berkas di `assets/`, `app.php` otomatis menambahkan nomor versi aset (waktu ubah berkas) sehingga browser mengambil berkas terbaru.

### Memperbarui dari versi sebelum multi-kursus

1. **Hapus berkas lama** yang sudah dipindahkan (kalau dibiarkan tidak berbahaya, tetapi membingungkan): `core.php`, `gen.php`, `mushaf.php`, `cek_thumn.php`, `csv_ke_thumn.php`, `xlsx_ke_mushaf.php`, `thumn_cek.csv`, dan `assets/js/app.js`.
2. Unggah seluruh struktur baru (`src/`, `courses/`, `assets/js/*.js` dan `assets/js/courses/`, `api.php`, `admin.php`, `app.php`, `assets/css/app.css`).
3. **Jangan hapus `storage/`**. Saat pertama dibuka, database dimigrasi otomatis: tabel `progress` diubah ke skema per-kursus (kolom `thumn` → `unit` + `course`), semua pengguna lama didaftarkan ke Tahfidz dengan XP lamanya sebagai XP Tahfidz, dan `attempts`/`feedback` lama diberi kursus `tahfidz`. Progres, chest, XP, streak, dan dirham tetap utuh (diuji dengan database format lama).
4. Tekan Ctrl+F5 di browser.

---

## Konfigurasi

Di `src/bootstrap.php`:

| Konstanta | Fungsi |
|---|---|
| `DEV_MODE` (`true`/`false`) | **Mode developer sementara.** Saat `true`, muncul tombol DEV di bilah atas: membuka level terkunci untuk pengetesan, serta tombol "Tandai selesai s.d. level ini" dan "Reset unit" di popup. **Ubah ke `false` sebelum dipakai pengguna sebenarnya**: tombol hilang dan endpoint `dev_*` menolak dengan 403 |
| `ADMIN_USERS` | Daftar nama pengguna yang boleh membuka `admin.php` |
| `DEFAULT_COURSE` | Kursus yang otomatis diikuti pengguna baru (`tahfidz`) |
| `date_default_timezone_set('Asia/Jakarta')` | Zona waktu untuk streak harian |

Di `courses/tahfidz/data.php`: `AYAT_COUNT` (jumlah ayat 114 surah, untuk validasi data thumn).

---

## Data

### Teks ayat: `data/{nomor surah}.json`

Larik objek ayat. Bidang yang dipakai:

```json
{
  "id": 1, "surah_id": 1, "ayah": 1, "page": 1,
  "arabic": "بِسْمِ اللّٰهِ الرَّحْمٰنِ الرَّحِيْمِ",
  "arabic_words": ["بِسْمِ", "اللّٰهِ", "الرَّحْمٰنِ", "الرَّحِيْمِ"],
  "surah": { "transliteration": "Al-Fatihah", "num_ayah": 7, "arabic": " الفاتحة" }
}
```

`arabic_words` boleh kosong (diganti pemecahan berdasarkan spasi). "Kata" dihitung hanya token yang memuat ≥ 2 huruf dasar; tanda waqaf yang berdiri sendiri bukan kata dan ikut kata sebelumnya.

### Thumn: `data/thumn.json`

480 entri, **urutan file = urutan hizb/thumn**. Kunci: `hizb_number`, `thumn`, `sura_number`, `starting_aya`, `startingPage` (+ `juz`, `nisf`, `rub`). Rentang ayat sebuah thumn = dari titik awalnya sampai sebelum titik awal thumn berikutnya yang valid. Entri yang ayatnya tidak ada atau urutannya melanggar dikecualikan (algoritma rantai naik terpanjang) dan ditandai di peta; ayatnya digabung ke thumn sebelumnya.

Cara memperbarui: edit `data/thumn.csv` (pemisah `;` atau `,`; kolom `No;Juz;Hizb;Nisf;Rub;Thumn;No_Surah;Ayat_Awal`), lalu:

```bash
php courses/tahfidz/tools/csv_ke_thumn.php        # validasi dulu; tidak menimpa thumn.json bila ada kesalahan
php courses/tahfidz/tools/cek_thumn.php           # diagnostik tambahan (opsional)
```

### Mushaf: `data/mushaf.json`

Dibuat dari Excel. Format Excel (`data/Mushaf_Page_Division.xlsx`), satu baris = satu bagian:

| Kolom | Arti |
|---|---|
| `No` | Nomor urut |
| `Page` | Nomor halaman (boleh rumus) |
| `Section` | Nomor bagian di halaman (boleh rumus) |
| `Surah`, `Ayat_End` | Ujung bagian itu |
| `Word_Count` | Opsional. Bagian berakhir **setelah kata ke-N** ayat `Ayat_End`, dihitung **kumulatif dari awal ayat**. Kosong = berakhir di akhir ayat |

Contoh: ayat 2:102 terpotong tiga → baris dengan `Word_Count` 23, baris dengan 51, lalu baris tanpa `Word_Count`.

Berkas Excel pengguna memiliki **3 sheet**; konverter hanya membaca **sheet pertama** (Sheet1: pembagian halaman, kini lengkap 604 halaman). **Sheet2** (topik/subtopik per ayat, baru 2:6–5:110) dan **Sheet3** (tema per ayat, baru 2:6–5:119) disiapkan untuk fitur berikutnya dan **belum dipakai aplikasi**.

```bash
php courses/tahfidz/tools/xlsx_ke_mushaf.php                 # membaca data/Mushaf_Page_Division.xlsx
php courses/tahfidz/tools/xlsx_ke_mushaf.php data/file.csv   # atau CSV
```

Skrip memvalidasi: halaman berurutan tanpa lubang, bagian berurutan, ayat ada, posisi tidak mundur, `Word_Count` kumulatif dan kurang dari jumlah kata ayat. Hasilnya mencetak ringkasan dan daftar bagian yang terpotong di tengah ayat untuk dicek ulang.

---

## API

Semua lewat `api.php?a=<aksi>`; kecuali `register`/`login`, semuanya butuh login. Aksi **platform** ditangani `api.php`; aksi **khusus kursus** diteruskan ke modul kursus lewat manifestnya dan menerima parameter `?course=<id>` (klien otomatis mengirim kursus aktif). Pengguna yang belum bergabung di kursus itu ditolak (403). Respons JSON; kesalahan berbentuk `{"error": "..."}` dengan kode HTTP yang sesuai.

| Aksi | Metode | Fungsi |
|---|---|---|
**Aksi platform**

| Aksi | Metode | Fungsi |
|---|---|---|
| `register`, `login`, `logout`, `me` | POST/GET | Akun dan sesi (`me`/`login` memuat `course`, `courses`, `xp` tiap kursus) |
| `courses` | GET | Kursus yang diikuti (`mine`), yang tersedia (`available`), dan kursus aktif (`current`) |
| `course_enroll` | POST | Bergabung ke kursus (`course`); langsung menjadi kursus aktif. 404 bila tak dikenal, 409 bila sudah bergabung |
| `course_switch` | POST | Pindah ke kursus yang sudah diikuti (`course`). 403 bila belum bergabung |
| `check` | POST | Memeriksa satu jawaban (atau satu pasangan) di server |
| `finish` | POST | Menutup sesi; skor dan waktu dihitung server, hasil diterapkan oleh kursus pemilik sesi (hook `finish`) |
| `feedback` | POST | Menyimpan masukan (soal diambil dari sesi di server; tersimpan dengan kursusnya) |
| `profile` | GET | Statistik profil + daftar kursus beserta statistiknya (hook `profile`) |

**Aksi kursus Tahfidz** (`courses/tahfidz/handlers.php`)

| Aksi | Metode | Fungsi |
|---|---|---|
| `juz` | GET | Daftar 30 juz dan progresnya |
| `units&juz=N` | GET | Unit, level, chest, tombol lompat untuk satu juz |
| `quiz&unit=U&level=L&lesson=S` | GET | Membuat sesi kuis; mengirim soal **tanpa kunci** dan token `attempt` |
| `quiz&unit=U&jump=1` | GET | Sesi tes lompat 25 soal |
| `claim` | POST | Membuka chest (`unit`, `chest` = 4 atau 7) |
| `mushaf_meta`, `mushaf&page=N`, `mushaf_find` | GET | Data dan navigasi mushaf |
| `dev_mark`, `dev_reset` | POST | Alat developer (hanya bila `DEV_MODE` = true) |

ID unit Tahfidz: `0–479` = thumn · `1001–1060` = Ulasan Hizb (1000 + nomor hizb) · `2001–2030` = Ulasan Juz (2000 + nomor juz).

**Aksi kursus Pawukon** (`courses/pawukon/handlers.php`)

| Aksi | Metode | Fungsi |
|---|---|---|
| `glossary` | GET | Kamus istilah untuk hint |
| `sections` | GET | Ringkasan section dan unit (terbuka/selesai) |
| `units&section=N` | GET | Unit, level, chest, dan tombol lompat satu section |
| `quiz&unit=U&level=L&lesson=S` | GET | Sesi kuis tanpa kunci; unit dan level terkunci ditolak (403) bila `DEV_MODE` mati |
| `quiz&unit=U&jump=1` | GET | Tes lompat 25 soal (hanya unit inti di section yang sama) |
| `claim` | POST | Buka chest (`unit`, `chest` = 4, 7, 10) |
| `intro&unit=U&level=L` | GET | Isi pengantar dan status "sudah dilihat" |
| `intro_seen` | POST | Tandai pengantar sudah dilihat |
| `dev_mark`, `dev_reset` | POST | Alat developer (hanya bila `DEV_MODE` = true) |

ID unit Pawukon: nomor section × 100 + nomor unit (`101` Hitung Sisa, `102` Saptawara, `103` Pancawara, `104` Weton, `105` Sadwara, `106` Ulasan Section 1; Section 2: `201` Wuku 1–15, `202` Wuku 16–30, `203` Menghitung Wuku, `204` Ulasan Section 2). Aksi platform `profile` kini juga mengembalikan `categories` (total per kategori).

---

## Basis data

SQLite di `storage/hafidz.sqlite`:

| Tabel | Isi |
|---|---|
| `users` | `id, username, hash, xp, streak, last_day, dirham, created_at, streak_peak, dirham_total, course` (kursus aktif) |
| `enrollments` | `user_id, course, xp, enrolled_at, last_active, questions`: kursus yang diikuti, XP per kursus, dan jumlah soal yang diselesaikan |
| `progress` | `user_id, course, unit (= ID unit di dalam kursus), node, stars, best`. Kunci `node` (Tahfidz): `V{level}.{lesson}` (lesson selesai), `C4`/`C7` (chest terbuka; jumlah dirham di kolom `stars`), `JUMP` (unit dilewati) |
| `attempts` | Sesi kuis aktif (dengan `course`): soal beserta kunci jawaban, status tiap soal, nyawa, waktu mulai. Dibersihkan setelah 24 jam |
| `feedback` | Masukan pengguna (dengan `course`): jenis, alasan, catatan, soal dan jawaban, status "selesai ditangani" |

---

## Keamanan dan penilaian di server

- Soal dikirim ke browser **tanpa** kunci jawaban, ayat lengkap, dan id pasangan. Tiap jawaban diperiksa lewat `check`; skor dihitung dari catatan server saat `finish`.
- Sesi hanya bisa diselesaikan sekali, tidak bisa dipakai pengguna lain, dan ditolak bila masih ada soal belum selesai atau nyawa habis.
- Kata sandi disimpan dengan `password_hash`. Cookie sesi `HttpOnly` dan `SameSite=Lax`. Halaman admin memakai token CSRF.
- `display_errors` dimatikan di API dan keluaran liar dibuang sebelum JSON dikirim.

Keterbatasan yang diketahui: tidak ada pembatasan laju (rate limiting) pada login; peran admin ditentukan lewat daftar nama pengguna; `DEV_MODE` harus dimatikan di produksi.

---

## Pengujian

Pengujian dilakukan otomatis dengan Chromium headless (Playwright) dan skrip API. Data thumn dan pembagian mushaf adalah data asli pengguna; teks ayat untuk uji berasal dari ayat tiruan atau dari paket npm `quran-json` (CC-BY-4.0, dipakai **hanya untuk pengujian lokal**, tidak termasuk dalam proyek). Yang sudah terbukti: seluruh alur kuis dan penilaian server (termasuk upaya curang), semua tipe soal, aturan buka-kunci, chest, tes lompat, masukan dan halaman admin, streak yang hangus dan nilai tertinggi untuk pencapaian, konverter Excel/CSV (termasuk data rusak), dan untuk Mushaf: seluruh 6.236 ayat muncul tepat sekali dan tersusun kembali persis, 6.234 ayat berhalaman sama dengan data mushaf Hafs (selisih di 2:48 dan 69:8 mengikuti datamu), 132 nilai `Word_Count` valid terhadap jumlah kata ayat, 480 label margin pembagian benar dan sejajar dengan baris ۞ (selisih ≤ 0,16px), serta **seluruh 604 halaman muat tanpa scroll** di 8 ukuran layar (1 halaman) dan 302 spread di 4 ukuran layar (2 halaman).

Multi-kursus diuji dengan database format lama (migrasi tanpa kehilangan data), pendaftaran dan perpindahan kursus (termasuk penolakan 403/404/409), isolasi progres antar kursus, XP per kursus, serta alur belajar lengkap di browser pada layar 1100px (dropdown, katalog, satu lesson sampai layar hasil, profil, Mushaf). Posisi dropdown kursus diuji di lima lebar layar (320–1100px) dan di tema terang maupun gelap.

Pawukon diuji dengan `courses/pawukon/tools/uji_soal.php` (±23.000 soal per putaran (termasuk uji jendela wuku); tiap jawaban dihitung ulang dengan simulasi hari demi hari; opsi dan pasangan tidak ganda; tidak ada soal kembar dalam satu sesi), uji API lengkap (buka-kunci berurutan dan ditegakkan di server, level 1 sampai ujian akhir semua unit, ujian <80% gagal, chest 4/7/10 sekali per chest, penguncian Section 2 sampai Section 1 selesai, tes lompat di Section 2, batas angka soal hari (selisih ≤ 4 siklus + sisa; selapan 35a ± b), tes lompat berhasil dan gagal, unit ulasan, penghitung kategori, migrasi dari database format lama), regresi Tahfidz (dengan ayat tiruan), dan alur browser di layar 390px dan 1100px (daftar, tambah kursus, peta, pengantar, soal, hasil, profil, hint hover dan ketuk).

Morse diuji dengan `courses/morse/tools/uji_soal.php` (±50.000 soal per putaran, termasuk Section 2 dan 3 (prosign diperiksa lewat tabel pola terpisah, pesan dan percakapan radio dibandingkan dengan bank): format jam/tanggal/telepon divalidasi ulang, kalimat bertanda baca, dekoder memahami jeda kata; **bunyi diterjemahkan balik** oleh dekoder bebas dari jadwal dan dibandingkan dengan jawaban; tabel pola ITU diketik ulang terpisah; kecepatan efektif Farnsworth dihitung ulang dari jadwal untuk 5, 7, 9, 11, dan 18 wpm; huruf soal hanya dari huruf yang sudah dipelajari; batas 3 putaran hanya pada ujian dan tes lompat); uji API (buka-kunci, 403/404 dari server, kunci jawaban tidak bocor, jawaban ketikan huruf kecil dan berspasi diterima, chest, ujian, tes lompat, ulasan, profil) dan uji browser (HP 390 px dan PC; `AudioContext` dipalsukan sehingga jadwal nada, tombol Putar/Lambat/spasi, batas putaran, dan kolom ketik terverifikasi). Belum diuji: bunyi di speaker atau earphone sungguhan (kenyamanan nada dan jeda) dan perangkat iOS.

Aksara Jawa diuji dengan `courses/aksarajawa/tools/uji_soal.php` (tabel acuan mandiri; keutuhan paket, semua jenis soal, alias dan NFD, batas pasangan per lesson), skrip API (`integrasi_aksara.py`: katalog, kunci, tes lompat, penyelesaian, profil, isolasi pengguna) dan uji UI Playwright (`ui_aksara.py`, 390 dan 1100 px, tampilan aksara dan papan huruf). Belum diuji: tampilan font di Android/iOS asli.

Belum diuji: data ayat asli lengkap (114 surah) di dalam aplikasi, seret-lepas di layar sentuh asli, Safari dan Firefox, serta hosting sebenarnya.

---

## Batasan dan rencana

- Pemenggalan baris mushaf (15 baris per halaman) dan perombakan aturan pembagian Hizb/Juz menunggu arahan pengguna; sheet topik dan tema di Excel belum dipakai.
- **Tuḥfatulaṭfāl** baru berupa kerangka (status draft, halaman "segera hadir"); materi dan format belajarnya menunggu detail teknis dari pengguna. Rencana kursus lain: syair dan aksara, dengan pembuat soalnya sendiri di atas kerangka kursus yang sama.
- **Morse**: tahap 1–3 (Section 1 Huruf, Section 2 Angka dan tanda baca, Section 3 Kata dan pesan) selesai, dan Section 4 (Kirim Morse) unit 401–405 lengkap (24 unit, 144 level). Berikutnya belum direncanakan (opsional: soal ketik di Section 1–3 boleh dijawab dengan kunci; mode senyap). Keputusan terbuka (urutan huruf, 18 atau 15 wpm, kata Inggris, prasyarat Section 4, syarat tes lompat, batas putar ulang, mode senyap) tercantum di dokumen rancangan.
- Ide berikutnya: mode review untuk ayat yang sering salah, audio murottal per ayat, tata letak peta di samping untuk PC, toko untuk membelanjakan dirham, papan peringkat.
