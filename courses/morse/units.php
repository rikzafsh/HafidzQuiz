<?php
// Struktur belajar Morse: section, unit, level, lesson, buka-kunci, chest, tes lompat, dan penerapan hasil sesi (XP, bintang, progres).
// ID unit = nomor section x 100 + nomor unit. Section 1 Huruf = 101-107 (unit inti: 4+4+4+4+4+3+3 huruf) dan 108 Ulasan (opsional).
// Section 2 Angka dan tanda baca = 201 (angka 1-5), 202 (angka 6-0), 203 (jam, tanggal, nomor), 204 (tanda baca) dan 205 Ulasan (opsional); terbuka setelah semua unit inti Section 1 selesai.
// Section 3 Kata dan pesan = 301 kata pendek (8 level), 302 kata panjang dan nama (8), 303 prosign (6), 304 singkatan (6), 305 pesan (8), 306 Ulasan (4, opsional); terbuka setelah unit inti Section 2 selesai.
// Section 4 Kirim Morse (terbuka setelah unit inti Section 1 selesai): 401 Dua Tombol (6 level) sudah ada; 402 Kunci Tunggal (kalibrasi), 403 Kirim Kata, 404 Kirim Pesan (angka, tanda baca, prosign), dan 405 Ulasan (opsional).
// fungsi buka-kunci di bawah sudah bekerja lintas section.
// Kunci progres (tabel progress, kolom node): V{level}.{lesson} lesson selesai | C{level} chest terbuka (dirham di kolom stars) | JUMP unit dilompati | I{level} pengantar sudah dilihat.
function mrProgress($uid): array { return courseProgress((int)$uid, MR); }

function mrSections(): array { return [1 => ['name' => 'Huruf'], 2 => ['name' => 'Angka dan tanda baca'], 3 => ['name' => 'Kata dan pesan'], 4 => ['name' => 'Kirim Morse']]; }
function mrUnits(): array {
    return [
        101 => ['kind' => 'huruf', 'name' => 'E T A N', 'levels' => 6, 'sub' => 'Empat huruf pertama'],
        102 => ['kind' => 'huruf', 'name' => 'M I O R', 'levels' => 6, 'sub' => 'Pendek, panjang, dan berirama'],
        103 => ['kind' => 'huruf', 'name' => 'S U D K', 'levels' => 6, 'sub' => 'Tiga bunyi pertama'],
        104 => ['kind' => 'huruf', 'name' => 'G W H L', 'levels' => 6, 'sub' => 'H dan S dibedakan jumlah titik'],
        105 => ['kind' => 'huruf', 'name' => 'F B P V', 'levels' => 6, 'sub' => 'Empat bunyi sekaligus'],
        106 => ['kind' => 'huruf', 'name' => 'C J Q', 'levels' => 6, 'sub' => 'Huruf yang jarang dipakai'],
        107 => ['kind' => 'huruf', 'name' => 'X Y Z', 'levels' => 6, 'sub' => 'Tiga huruf terakhir'],
        108 => ['kind' => 'ulasan', 'name' => 'Ulasan Huruf', 'levels' => 4, 'sub' => 'Opsional: seluruh abjad'],
        201 => ['kind' => 'angka', 'name' => 'Angka 1–5', 'levels' => 6, 'sub' => 'Jumlah titik di depan'],
        202 => ['kind' => 'angka', 'name' => 'Angka 6–0', 'levels' => 6, 'sub' => 'Jumlah garis di depan'],
        203 => ['kind' => 'jamtel', 'name' => 'Angka Campur', 'levels' => 6, 'sub' => 'Jam, tanggal, nomor telepon'],
        204 => ['kind' => 'tanda', 'name' => 'Tanda Baca', 'levels' => 6, 'sub' => 'Titik, koma, tanya, miring, sama dengan'],
        205 => ['kind' => 'ulasan2', 'name' => 'Ulasan Angka dan Tanda', 'levels' => 4, 'sub' => 'Opsional: angka, tanda, dan huruf'],
        301 => ['kind' => 'kata1', 'name' => 'Kata Pendek', 'levels' => 8, 'sub' => 'Kata 2–4 huruf sebagai satu irama'],
        302 => ['kind' => 'kata2', 'name' => 'Kata Panjang dan Nama', 'levels' => 8, 'sub' => 'Kata 5–8 huruf, kota, dan nama orang'],
        303 => ['kind' => 'prosign', 'name' => 'Prosign', 'levels' => 6, 'sub' => 'AR, SK, K, BT, AS, SOS'],
        304 => ['kind' => 'singkatan', 'name' => 'Singkatan Umum', 'levels' => 6, 'sub' => 'CQ, DE, QTH, QSL, TNX, 73, 88'],
        305 => ['kind' => 'pesan', 'name' => 'Pesan Lengkap', 'levels' => 8, 'sub' => 'Kalimat dengan angka dan tanda baca'],
        306 => ['kind' => 'ulasan3', 'name' => 'Ulasan Kata dan Pesan', 'levels' => 4, 'sub' => 'Opsional: kata, kode, dan pesan'],
        401 => ['kind' => 'kirim2', 'name' => 'Dua Tombol', 'levels' => 6, 'sub' => 'Kirim huruf dan kata dengan tombol di dan dah'],
        402 => ['kind' => 'kunci', 'name' => 'Kunci Tunggal', 'levels' => 6, 'sub' => 'Satu area ketuk: pendek = di, panjang = dah'],
        403 => ['kind' => 'kirimk', 'name' => 'Kirim Kata', 'levels' => 6, 'sub' => 'Jeda antarhuruf mulai dinilai'],
        404 => ['kind' => 'kirimp', 'name' => 'Kirim Pesan', 'levels' => 8, 'sub' => 'Angka, tanda baca, dan prosign'],
        405 => ['kind' => 'ulasan4', 'name' => 'Ulasan Kirim', 'levels' => 4, 'sub' => 'Opsional: kirim huruf, kata, dan pesan'],
    ];
}
function mrUnitMeta(int $u): array {
    $U = mrUnits(); if (!isset($U[$u])) throw new InvalidArgumentException("Unit tidak dikenal: $u");
    return $U[$u] + ['id' => $u, 'section' => intdiv($u, 100), 'exam' => $U[$u]['levels'], 'core' => !str_starts_with($U[$u]['kind'], 'ulasan')];
}
function mrCoreUnits(int $section): array { return array_values(array_filter(array_keys(mrUnits()), fn($u) => intdiv($u, 100) === $section && mrUnitMeta($u)['core'])); }
function mrLevelInfo(string $kind, int $lv): array {   // [judul, penjelasan]
    $T = [
        'huruf' => [1 => ['Kenali huruf baru', 'Dengar bunyi huruf baru, lalu pilih hurufnya.'], 2 => ['Huruf dan ritmenya', 'Pasangkan huruf dengan ritme "di-dah" dan pilih bunyi yang benar.'],
            3 => ['Baru dan lama bersama', 'Huruf baru bercampur huruf lama; pengecoh yang bunyinya mirip.'], 4 => ['Kelompok huruf', 'Dengar 2–3 huruf berurutan; pilih atau ketik.'],
            5 => ['Kelompok dan kata', 'Kelompok 3–5 huruf dan kata nyata; jeda lebih rapat.'], 6 => ['Ujian unit', 'Campuran semua jenis soal; ujian akhir unit.']],
        'ulasan' => [1 => ['Ulasan huruf awal', 'Huruf dari unit 101 sampai 103.'], 2 => ['Ulasan huruf tengah', 'Huruf dari unit 101 sampai 105.'],
            3 => ['Ulasan seluruh abjad', 'Seluruh 26 huruf.'], 4 => ['Ulasan akhir', 'Seluruh abjad dengan jeda lebih rapat.']],
        'angka' => [1 => ['Kenali angka baru', 'Dengar bunyi angka baru, lalu pilih angkanya.'], 2 => ['Angka dan ritmenya', 'Pasangkan angka dengan ritmenya dan pilih bunyi yang benar.'],
            3 => ['Baru dan lama bersama', 'Angka baru bercampur angka lama.'], 4 => ['Kelompok angka', 'Dengar 2–3 angka berurutan; pilih atau ketik.'],
            5 => ['Kelompok angka dan huruf', 'Kelompok 3–5 angka, dan campuran huruf dengan angka.'], 6 => ['Ujian unit', 'Campuran semua jenis soal; ujian akhir unit.']],
        'jamtel' => [1 => ['Jam', 'Dengar jam (empat angka) lalu pilih atau ketik.'], 2 => ['Tanggal', 'Dengar tanggal (hari, bulan, tahun) lalu pilih atau ketik.'],
            3 => ['Nomor telepon', 'Dengar nomor 6–8 angka lalu pilih atau ketik.'], 4 => ['Jam, tanggal, dan nomor', 'Ketiga bentuk bercampur.'],
            5 => ['Lebih cepat', 'Ketiga bentuk dan kelompok angka, jeda lebih rapat.'], 6 => ['Ujian unit', 'Campuran semua jenis soal; ujian akhir unit.']],
        'tanda' => [1 => ['Kenali tanda baca', 'Dengar bunyi tanda baca, lalu pilih tandanya.'], 2 => ['Tanda dan ritmenya', 'Pasangkan tanda dengan ritmenya dan pilih bunyi yang benar.'],
            3 => ['Tanda bersama', 'Semua tanda bercampur; pengecoh yang bunyinya mirip.'], 4 => ['Kata dengan tanda', 'Dengar satu kata dengan tanda di ujungnya, lalu ketik.'],
            5 => ['Kalimat pendek', 'Dua kata dengan tanda di tengah dan di ujung.'], 6 => ['Ujian unit', 'Campuran semua jenis soal; ujian akhir unit.']],
        'ulasan2' => [1 => ['Ulasan angka', 'Kesepuluh angka.'], 2 => ['Ulasan angka dan tanda', 'Angka bercampur tanda baca.'],
            3 => ['Ulasan jam, tanggal, dan tanda', 'Bentuk angka dan kalimat dengan tanda baca.'], 4 => ['Ulasan akhir', 'Huruf, angka, dan tanda dengan jeda lebih rapat.']],
        'kata1' => [1 => ['Kenali kata pendek', 'Dengar kata 2–3 huruf, lalu pilih katanya.'], 2 => ['Pilih dan ketik', 'Kata 2–4 huruf: pilih, lalu ketik.'], 3 => ['Lebih banyak kata', 'Kata 3–4 huruf; lebih banyak mengetik.'],
            4 => ['Dengar sebagai irama', 'Ketik kata yang diputar; sesekali dua kata.'], 5 => ['Dua kata', 'Dua kata berurutan; jeda lebih rapat.'], 6 => ['Dua sampai tiga kata', 'Rangkaian kata pendek.'],
            7 => ['Rangkaian cepat', 'Tiga kata dan kata tunggal bercampur.'], 8 => ['Ujian unit', 'Campuran semua jenis soal; ujian akhir unit.']],
        'kata2' => [1 => ['Kata 5–6 huruf', 'Dengar kata lebih panjang, lalu pilih katanya.'], 2 => ['Pilih dan ketik', 'Kata 5–6 huruf: pilih, lalu ketik.'], 3 => ['Kata 5–8 huruf', 'Kata makin panjang; lebih banyak mengetik.'],
            4 => ['Nama kota dan orang', 'Dengar nama, lalu pilih atau ketik.'], 5 => ['Kata panjang dan nama', 'Kata 7–8 huruf dan nama; jeda lebih rapat.'], 6 => ['Kata dan nama berpasangan', 'Dua kata, termasuk nama.'],
            7 => ['Rangkaian panjang', 'Dua sampai tiga kata dan nama.'], 8 => ['Ujian unit', 'Campuran semua jenis soal; ujian akhir unit.']],
        'prosign' => [1 => ['Kenali tiga prosign', 'Dengar AR, SK, dan K; pilih artinya.'], 2 => ['Prosign dan artinya', 'Pasangkan prosign dengan artinya; pilih bunyi yang benar.'], 3 => ['Keenam prosign', 'Semua prosign bercampur.'],
            4 => ['Ketik kodenya', 'Dengar prosign, lalu ketik kodenya.'], 5 => ['Prosign di ujung pesan', 'Dengar pesan, pilih prosign penutupnya.'], 6 => ['Ujian unit', 'Campuran semua jenis soal; ujian akhir unit.']],
        'singkatan' => [1 => ['Lima singkatan pertama', 'CQ, DE, QTH, QSL, dan TNX: dengar lalu pilih artinya.'], 2 => ['Singkatan dan artinya', 'Pasangkan singkatan dengan artinya.'], 3 => ['Kesepuluh singkatan', 'Semua singkatan bercampur.'],
            4 => ['Ketik singkatannya', 'Dengar singkatan, lalu ketik.'], 5 => ['Percakapan singkat', 'Ketik pertukaran pesan radio yang singkat.'], 6 => ['Ujian unit', 'Campuran semua jenis soal; ujian akhir unit.']],
        'pesan' => [1 => ['Pesan pendek', 'Pesan 3–4 kata; pilih salinan yang benar.'], 2 => ['Pilih dan ketik', 'Pesan pendek: pilih, lalu ketik.'], 3 => ['Mengetik pesan', 'Salin pesan 3–5 kata.'],
            4 => ['Pesan dengan angka', 'Jam, tanggal, dan jumlah di dalam pesan.'], 5 => ['Pesan lebih panjang', 'Pesan 5–7 kata.'], 6 => ['Pesan dengan tanda baca', 'Koma dan tanda tanya ikut disalin.'],
            7 => ['Tempo penuh', 'Pesan panjang pada kecepatan hampir normal.'], 8 => ['Ujian unit', 'Campuran semua jenis soal; ujian akhir unit.']],
        'kirim2' => [1 => ['Kirim huruf dengan pola', 'Tekan di dan dah sesuai pola yang ditampilkan.'], 2 => ['Kirim huruf dari ingatan', 'Huruf ditampilkan tanpa pola; kirim dengan tombol.'],
            3 => ['Dengar lalu kirim', 'Dengar satu huruf, lalu kirim kembali dengan tombol.'], 4 => ['Kirim kata pendek', 'Kata 2–3 huruf; gunakan Huruf berikut di antara huruf.'],
            5 => ['Dengar lalu kirim kata', 'Dengar kata, lalu kirim huruf demi huruf.'], 6 => ['Ujian unit', 'Campuran semua jenis soal; ujian akhir unit.']],
        'kunci' => [1 => ['Kalibrasi dan huruf dengan pola', 'Ketuk lima kali untuk kalibrasi, lalu kirim huruf dengan satu kunci.'], 2 => ['Kirim huruf dari ingatan', 'Huruf ditampilkan tanpa pola.'],
            3 => ['Dengar lalu ketuk', 'Dengar satu huruf, lalu kirim dengan kunci.'], 4 => ['Kirim kata pendek', 'Kata 2–3 huruf; beri jeda antarhuruf.'],
            5 => ['Dengar lalu ketuk kata', 'Dengar kata, lalu kirim huruf demi huruf.'], 6 => ['Ujian unit', 'Campuran semua jenis soal; ujian akhir unit.']],
        'kirimk' => [1 => ['Kata pendek dengan kunci', 'Kata 2–3 huruf; jeda antarhuruf mulai dinilai.'], 2 => ['Kata 3–5 huruf', 'Kirim kata yang ditampilkan.'], 3 => ['Dengar lalu kirim kata', 'Dengar kata 3–5 huruf, lalu kirim dengan kunci.'],
            4 => ['Kata dan nama panjang', 'Kata 5–7 huruf dan nama.'], 5 => ['Dengar lalu kirim kata panjang', 'Dengar kata 4–6 huruf, lalu kirim.'], 6 => ['Ujian unit', 'Campuran semua jenis soal; ujian akhir unit.']],
        'kirimp' => [1 => ['Kirim angka', 'Kirim 1–3 angka yang ditampilkan.'], 2 => ['Dengar lalu kirim angka', 'Dengar 2–4 angka, lalu kirim.'], 3 => ['Jam', 'Kirim jam (empat angka).'], 4 => ['Kata dengan tanda baca', 'Kata dengan titik, koma, atau tanda tanya.'],
            5 => ['Dua kata', 'Dua kata dengan jeda kata yang jelas.'], 6 => ['Prosign', 'Kata ditutup prosign (AR, SK, AS): kirim tanpa jeda antarhuruf.'], 7 => ['Pesan pendek', 'Dengar pesan, lalu kirim kembali.'], 8 => ['Ujian unit', 'Campuran semua jenis soal; ujian akhir unit.']],
        'ulasan4' => [1 => ['Ulasan huruf dan angka', 'Kirim huruf dan angka bercampur.'], 2 => ['Ulasan kata', 'Dengar kata, lalu kirim.'], 3 => ['Ulasan pesan', 'Kirim pesan yang ditampilkan.'], 4 => ['Ulasan akhir', 'Dengar pesan (kadang berprosign), lalu kirim.']],
        'ulasan3' => [1 => ['Ulasan kata', 'Kata pendek, kata panjang, dan nama.'], 2 => ['Ulasan prosign dan singkatan', 'Arti dan kode.'], 3 => ['Ulasan pesan', 'Pesan lengkap.'], 4 => ['Ulasan akhir', 'Semuanya, dengan jeda lebih rapat.']],
    ];
    return $T[$kind][$lv];
}
function mrIntroLevels(int $u): array { return $u === 101 ? [1, 3, 5] : [1]; }   // level yang punya layar pengantar
function mrEff(int $u, int $lv): int {
    if ($u >= 400) return $lv >= 5 ? 12 : 10;   // Section 4: tempo bunyi soal dengar-lalu-kirim
    if ($u >= 300) {   // Section 3: 301-302 12/14 wpm; 303-306 14/15; pesan level 7-8 hingga 18 wpm (tanpa pelebaran jeda)
        if ($u === 305 && $lv >= 7) return 18; if ($u <= 302) return $lv >= 5 ? 14 : 12; return ($u === 306 ? $lv >= 4 : $lv >= 5) ? 15 : 14;
    }   // kecepatan efektif (wpm): jeda dilebarkan di awal (Farnsworth) lalu dirapatkan; kecepatan huruf tetap 18 wpm
    $t = [101 => [5, 7], 102 => [5, 7], 103 => [5, 7], 104 => [7, 9], 105 => [7, 9], 106 => [9, 11], 107 => [9, 11], 108 => [9, 11], 201 => [10, 12], 202 => [10, 12], 203 => [10, 12], 204 => [10, 12], 205 => [10, 12]];
    return $t[$u][(in_array($u, [108, 205], true) ? $lv >= 4 : $lv >= 5) ? 1 : 0];
}
function mrChestLevels(array $m): array { $o = []; if ($m['core']) for ($l = 4; $l <= $m['levels']; $l += 3) $o[] = $l; return $o; }   // setelah level 4, 7, 10, ... selama levelnya ada

// ----- buka-kunci -----
function mrUnitDone(array $pr, int $u): bool { $m = mrUnitMeta($u); return isset($pr["$u:V{$m['exam']}.4"]) || isset($pr["$u:JUMP"]); }
function mrSectionDone(array $pr, int $s): bool { foreach (mrCoreUnits($s) as $c) if (!mrUnitDone($pr, $c)) return false; return true; }
function mrSectionOpen(array $pr, int $s): bool {   // Section 4 (kirim) hanya butuh huruf: terbuka setelah unit inti Section 1 selesai; selebihnya setelah section sebelumnya
    if ($s <= 1) return true; $prev = $s === 4 ? 1 : $s - 1; return isset(mrSections()[$prev]) && mrSectionDone($pr, $prev);
}
function mrUnitOpen(array $pr, int $u): bool {
    $m = mrUnitMeta($u); $s = $m['section']; if (!mrSectionOpen($pr, $s)) return false;
    if (!$m['core']) return mrSectionDone($pr, $s);                 // ulasan: terbuka setelah semua unit inti section selesai (tidak menahan apa pun)
    $core = mrCoreUnits($s); $i = array_search($u, $core, true);
    return $i === 0 || mrUnitDone($pr, $core[$i - 1]);              // unit pertama section terbuka (bila section-nya terbuka); selebihnya menunggu unit sebelumnya
}
function mrSkipUnits(array $pr, int $u): array {   // unit inti sebelumnya di section yang sama yang belum selesai (dilewati oleh tes lompat); kosong bila tidak boleh lompat
    $m = mrUnitMeta($u); if (!$m['core'] || !mrSectionOpen($pr, $m['section'])) return [];
    $core = mrCoreUnits($m['section']); $i = array_search($u, $core, true); if ($i === 0 || mrUnitOpen($pr, $u)) return [];
    return array_values(array_filter(array_slice($core, 0, $i), fn($c) => !mrUnitDone($pr, $c)));
}
function mrLevelNodes(array $pr, int $u, bool $open): array {
    $m = mrUnitMeta($u); $N = 4; $jump = isset($pr["$u:JUMP"]); $nodes = []; $prev = true; $iv = mrIntroLevels($u);
    for ($l = 1; $l <= $m['levels']; $l++) {
        $d = $sum = 0; for ($j = 1; $j <= $N; $j++) if (isset($pr["$u:V$l.$j"])) { $d++; $sum += $pr["$u:V$l.$j"]; }
        $full = $d >= $N; $les = $full ? $N : $d + 1; $exam = $l === $m['exam'] && $les === $N; $isDone = $full || $jump; [$title, $desc] = mrLevelInfo($m['kind'], $l);
        $st = !$open ? 'locked' : ($isDone ? 'done' : ($prev ? 'open' : 'locked'));
        $nodes[] = ['id' => "V$l", 'level' => $l, 'levels' => $m['levels'], 'phase' => $title, 'desc' => $desc, 'review' => false, 'final' => $l === $m['exam'], 'lessons' => $N, 'done' => $d, 'lesson' => $les,
                    'exam' => $exam, 'skipped' => $jump && !$full, 'state' => $st, 'stars' => $d ? (int)round($sum / $d) : 0, 'xp' => $exam ? ($full ? 10 : 20) : ($full ? 5 : 10), 'bonus' => $exam ? 10 : 5,
                    'intro' => in_array($l, $iv, true), 'introSeen' => isset($pr["$u:I$l"])];
        $prev = $isDone;
    }
    return $nodes;
}
function mrChests(array $pr, int $u, array $nodes, bool $open): array {
    $out = [];
    foreach (mrChestLevels(mrUnitMeta($u)) as $lv) {
        $n = $nodes[$lv - 1]; $got = $pr["$u:C$lv"] ?? null;
        $out[] = ['id' => "C$lv", 'after' => $lv, 'state' => $got ? 'opened' : ($open && $n['done'] >= $n['lessons'] ? 'ready' : 'locked'), 'amount' => $got ?: null];
    }
    return $out;
}

// ----- hasil sesi kuis -----
function mrApplyLesson(array $u, int $un, int $lv, int $les, int $c, int $tot): array {   // $c = jumlah soal benar pada percobaan pertama (dihitung server)
    $m = mrUnitMeta($un); $key = "V$lv.$les"; $exam = $lv === $m['exam'] && $les === 4;
    $pct = (int)round(100 * $c / $tot); $passed = $exam ? $pct >= 80 : true; $stars = $pct >= 100 ? 3 : ($pct >= 85 ? 2 : 1);
    $q = db()->prepare('SELECT 1 FROM progress WHERE user_id=? AND course=? AND unit=? AND node=?'); $q->execute([$u['id'], MR, $un, $key]); $first = !$q->fetch();
    $base = $exam ? ($first ? 20 : 10) : ($first ? 10 : 5); $bonus = $c === $tot ? ($exam ? 10 : 5) : 0; $gain = $passed ? $base + $bonus : 0;
    if ($passed) db()->prepare('INSERT INTO progress(user_id,course,unit,node,stars,best) VALUES(?,?,?,?,?,?) ON CONFLICT(user_id,course,unit,node) DO UPDATE SET stars=MAX(stars,excluded.stars), best=MAX(best,excluded.best)')->execute([$u['id'], MR, $un, $key, $stars, $pct]);
    $levelDone = false;
    if ($passed) { $pr = mrProgress($u['id']); $levelDone = true; for ($j = 1; $j <= 4; $j++) if (!isset($pr["$un:V$lv.$j"])) $levelDone = false; }
    $aw = award($u, MR, $gain);
    return ['passed' => $passed, 'pct' => $pct, 'stars' => $passed ? $stars : 0, 'gain' => $gain, 'bonus' => $passed ? $bonus : 0, 'xp' => (int)$u['xp'] + $gain, 'streak' => $aw['streak'], 'courseXp' => $aw['courseXp'],
            'level' => $lv, 'lesson' => $les, 'lessons' => 4, 'levelDone' => $levelDone, 'unitDone' => $passed && $exam];
}
function mrApplyJump(array $u, int $un, int $c, int $tot): array {   // tes lompat: 25 soal, semuanya benar pada percobaan pertama; unit yang dilewati ditandai JUMP (tanpa chest)
    $skip = mrSkipUnits(mrProgress($u['id']), $un); if (!$skip) fail('Tidak ada unit yang perlu dilewati.');
    $passed = $tot === 25 && $c === 25; $gain = $passed ? 20 : 0;
    if ($passed) { $s = db()->prepare('INSERT OR IGNORE INTO progress(user_id,course,unit,node,stars,best) VALUES(?,?,?,?,1,100)'); foreach ($skip as $k) $s->execute([$u['id'], MR, $k, 'JUMP']); }
    $aw = award($u, MR, $gain);
    return ['passed' => $passed, 'pct' => $passed ? 100 : 0, 'gain' => $gain, 'bonus' => 0, 'xp' => (int)$u['xp'] + $gain, 'streak' => $aw['streak'], 'courseXp' => $aw['courseXp'], 'skipped' => count($skip), 'skipLabel' => 'unit'];
}
