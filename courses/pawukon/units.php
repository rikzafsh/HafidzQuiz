<?php
// Struktur belajar Pawukon: section, unit, level, lesson, buka-kunci, chest, tes lompat, dan penerapan hasil sesi (XP, bintang, progres).
// ID unit = nomor section x 100 + nomor unit. Section 1: 101 Hitung Sisa (modulo), 102 Saptawara, 103 Pancawara, 104 Weton, 105 Sadwara (unit inti), 106 Ulasan (opsional).
// Section 2: 201 Wuku 1-15, 202 Wuku 16-30, 203 Menghitung Wuku (unit inti), 204 Ulasan (opsional). Section 2 terbuka setelah semua unit inti Section 1 selesai.
// Kunci progres (tabel progress, kolom node): V{level}.{lesson} lesson selesai | C{level} chest terbuka (dirham di kolom stars) | JUMP unit dilompati | I{level} pengantar sudah dilihat.
function pwProgress($uid): array { return courseProgress((int)$uid, PW); }

function pwSections(): array { return [1 => ['name' => 'Hari, Pasaran, dan Paringkelan'], 2 => ['name' => 'Mengenal Wuku']]; }
function pwUnits(): array {
    return [
        101 => ['kind' => 'mod', 'name' => 'Hitung Sisa', 'levels' => 6, 'sub' => 'Kelipatan, pembagian, dan mod'],
        102 => ['kind' => 'sapta', 'name' => 'Saptawara', 'levels' => 8, 'sub' => '7 hari: Ahad sampai Sabtu'],
        103 => ['kind' => 'panca', 'name' => 'Pancawara', 'levels' => 8, 'sub' => '5 pasaran: Lĕgi sampai Kliwon'],
        104 => ['kind' => 'weton', 'name' => 'Weton', 'levels' => 10, 'sub' => 'Hari dan pasaran, neptu, selapan'],
        105 => ['kind' => 'sad', 'name' => 'Sadwara', 'levels' => 8, 'sub' => '6 paringkelan: Tuṅlé sampai Mawulu'],
        106 => ['kind' => 'ulasan', 'name' => 'Ulasan Section 1', 'levels' => 4, 'sub' => 'Opsional: campuran semua unit'],
        201 => ['kind' => 'wuku1', 'name' => 'Wuku 1–15', 'levels' => 8, 'sub' => 'Sintå sampai Juluṅpujut'],
        202 => ['kind' => 'wuku2', 'name' => 'Wuku 16–30', 'levels' => 8, 'sub' => 'Pahaṅ sampai Watugunuṅ'],
        203 => ['kind' => 'hwuku', 'name' => 'Menghitung Wuku', 'levels' => 8, 'sub' => 'Pekan, hari, dan siklus 210 hari'],
        204 => ['kind' => 'ulasan2', 'name' => 'Ulasan Section 2', 'levels' => 4, 'sub' => 'Opsional: campuran semua unit'],
    ];
}
function pwUnitMeta(int $u): array {
    $U = pwUnits(); if (!isset($U[$u])) throw new InvalidArgumentException("Unit tidak dikenal: $u");
    return $U[$u] + ['id' => $u, 'section' => intdiv($u, 100), 'exam' => $U[$u]['levels'], 'core' => !str_starts_with($U[$u]['kind'], 'ulasan')];
}
function pwCoreUnits(int $section): array { return array_values(array_filter(array_keys(pwUnits()), fn($u) => intdiv($u, 100) === $section && pwUnitMeta($u)['core'])); }
function pwLevelInfo(string $kind, int $lv): array {   // [judul, penjelasan]
    $cyc = [1 => ['Mengenal nama', 'Nama, urutan, jumlah, serta yang setelah dan sebelumnya.'], 2 => ['Mengenal nama', 'Ditambah menjodohkan nama dengan yang sesudahnya.'],
        3 => ['Menghafal urutan', 'Nama ke-n dan menjodohkan nama dengan urutannya.'], 4 => ['Menghafal urutan', 'Ditambah menebak nomor urut dan soal setelah/sebelum.'],
        5 => ['Hitung dekat', 'Selumbari, kemarin, besok, lusa, tulat, dan tubin.'], 6 => ['Hitung H-7 sampai H+7', 'Semua patokan dan selisih sampai tujuh hari.'],
        7 => ['Hitung jauh', 'Buang kelipatan siklus, geser sisanya; juga soal tanggal.'], 8 => ['Hitung jauh (mahir)', 'Selisih lebih besar, patokan istilah, dan soal tanggal.']];
    $mod = [1 => ['Kelipatan', 'Perkalian dan kelipatan 5, 6, dan 7.'], 2 => ['Bagi dan sisa', 'Hasil bagi, sisa, dan kelipatan terdekat.'],
        3 => ['Mod 7', 'Sisa bagi 7 dengan trik kelipatan terdekat.'], 4 => ['Mod 5', 'Sisa bagi 5.'], 5 => ['Mod 6', 'Sisa bagi 6.'], 6 => ['Campuran mod', 'Mod 5, 6, dan 7 bercampur.']];
    $wet = [1 => ['Pergeseran pekan', 'Pasaran bergeser dua langkah tiap pekan.'], 2 => ['Pergeseran pekan (lanjut)', 'Sampai empat pekan, ke depan dan ke belakang.'],
        3 => ['Hitung weton dekat', 'Hari dan pasaran digabung, sampai 10 hari.'], 4 => ['Hitung weton jauh', 'Hari dan pasaran digabung, sampai 31 hari.'],
        5 => ['Neptu saptawara', 'Menghafal neptu tiap hari.'], 6 => ['Neptu pancawara', 'Menghafal neptu tiap pasaran.'],
        7 => ['Neptu weton', 'Neptu hari ditambah neptu pasaran.'], 8 => ['Neptu weton (mahir)', 'Ditambah menjodohkan weton dengan neptunya.'],
        9 => ['Selapan', 'Weton berulang tiap 35 hari; kelipatan 35 dibuang.'], 10 => ['Selapan (mahir)', 'Sampai tiga selapan, ke belakang, dan jarak antar weton.']];
    $ul = [1 => ['Ulasan nama dan urutan', 'Campuran semua unit.'], 2 => ['Ulasan hitung dekat dan pekan', 'Campuran semua unit.'],
        3 => ['Ulasan mod dan neptu', 'Campuran semua unit.'], 4 => ['Ulasan akhir', 'Seluruh materi section ini.']];
    $wk = [1 => ['Mengenal 5 wuku', 'Lima wuku pertama: nama, urutan, serta yang setelah dan sebelumnya.'], 2 => ['Menghafal 5 wuku', 'Nama ke-n, nomor urut, dan menjodohkan.'],
        3 => ['Mengenal 5 wuku berikutnya', 'Lima wuku kedua: nama, urutan, setelah dan sebelum.'], 4 => ['Menghafal 5 wuku berikutnya', 'Nama ke-n, nomor urut, dan menjodohkan.'],
        5 => ['Mengenal 5 wuku terakhir', 'Lima wuku ketiga: nama, urutan, setelah dan sebelum.'], 6 => ['Menghafal 5 wuku terakhir', 'Nama ke-n, nomor urut, dan menjodohkan.'],
        7 => ['Lima belas wuku', 'Ketiga kelompok digabung.'], 8 => ['Ujian lima belas wuku', 'Seluruh wuku unit ini; ujian akhir unit.']];
    $hw = [1 => ['Wuku dalam satu pekan', 'Wuku tetap dari Ahad sampai Sabtu.'], 2 => ['Wuku berganti di Ahad', 'Hitung dekat yang melewati hari Ahad.'],
        3 => ['Pekan demi pekan', 'Sampai 12 pekan ke depan dan ke belakang.'], 4 => ['Pekan jauh', 'Sampai 30 pekan; kurangi atau tambah 30.'],
        5 => ['Hari dan wuku', 'Selisih sampai 17 hari: pekan penuh dan sisa hari.'], 6 => ['Hari dan wuku (lanjut)', 'Selisih sampai 31 hari, ke depan dan ke belakang.'],
        7 => ['Siklus 210 hari', 'Hari, pasaran, dan wuku kembali sama tiap 210 hari.'], 8 => ['Campuran wuku', 'Semua jenis hitungan; ujian akhir unit.']];
    $ul2 = [1 => ['Ulasan nama wuku', 'Seluruh 30 wuku.'], 2 => ['Ulasan wuku dan pekan', 'Hitung dekat dan pekan demi pekan.'], 3 => ['Ulasan pekan jauh dan hari', 'Pekan jauh serta hari dan wuku.'], 4 => ['Ulasan akhir', 'Seluruh materi section ini.']];
    $T = ['weton' => $wet, 'ulasan' => $ul, 'mod' => $mod, 'wuku1' => $wk, 'wuku2' => $wk, 'hwuku' => $hw, 'ulasan2' => $ul2];
    return ($T[$kind] ?? $cyc)[$lv];
}
function pwIntroLevels(string $kind): array { return $kind === 'weton' ? [1, 3, 5, 6, 7, 9] : (in_array($kind, ['ulasan', 'ulasan2'], true) ? [1] : ($kind === 'mod' ? [1, 2, 3, 4, 5] : [1, 3, 5, 7])); }
function pwChestLevels(array $m): array { $o = []; if ($m['core']) for ($l = 4; $l <= $m['levels']; $l += 3) $o[] = $l; return $o; }   // setelah level 4, 7, 10, ... selama levelnya ada

// ----- buka-kunci -----
function pwUnitDone(array $pr, int $u): bool { $m = pwUnitMeta($u); return isset($pr["$u:V{$m['exam']}.4"]) || isset($pr["$u:JUMP"]); }
function pwSectionDone(array $pr, int $s): bool { foreach (pwCoreUnits($s) as $c) if (!pwUnitDone($pr, $c)) return false; return true; }
function pwSectionOpen(array $pr, int $s): bool { return $s <= 1 || (isset(pwSections()[$s - 1]) && pwSectionDone($pr, $s - 1)); }
function pwUnitOpen(array $pr, int $u): bool {
    $m = pwUnitMeta($u); $s = $m['section']; if (!pwSectionOpen($pr, $s)) return false;
    if (!$m['core']) return pwSectionDone($pr, $s);                 // ulasan: terbuka setelah semua unit inti section selesai (tidak menahan apa pun)
    $core = pwCoreUnits($s); $i = array_search($u, $core, true);
    return $i === 0 || pwUnitDone($pr, $core[$i - 1]);              // unit pertama section terbuka (bila section-nya terbuka); selebihnya menunggu unit sebelumnya
}
function pwSkipUnits(array $pr, int $u): array {   // unit inti sebelumnya di section yang sama yang belum selesai (dilewati oleh tes lompat); kosong bila tidak boleh lompat
    $m = pwUnitMeta($u); if (!$m['core'] || !pwSectionOpen($pr, $m['section'])) return [];
    $core = pwCoreUnits($m['section']); $i = array_search($u, $core, true); if ($i === 0 || pwUnitOpen($pr, $u)) return [];
    return array_values(array_filter(array_slice($core, 0, $i), fn($c) => !pwUnitDone($pr, $c)));
}
function pwLevelNodes(array $pr, int $u, bool $open): array {
    $m = pwUnitMeta($u); $N = 4; $jump = isset($pr["$u:JUMP"]); $nodes = []; $prev = true; $iv = pwIntroLevels($m['kind']);
    for ($l = 1; $l <= $m['levels']; $l++) {
        $d = $sum = 0; for ($j = 1; $j <= $N; $j++) if (isset($pr["$u:V$l.$j"])) { $d++; $sum += $pr["$u:V$l.$j"]; }
        $full = $d >= $N; $les = $full ? $N : $d + 1; $exam = $l === $m['exam'] && $les === $N; $isDone = $full || $jump; [$title, $desc] = pwLevelInfo($m['kind'], $l);
        $st = !$open ? 'locked' : ($isDone ? 'done' : ($prev ? 'open' : 'locked'));
        $nodes[] = ['id' => "V$l", 'level' => $l, 'levels' => $m['levels'], 'phase' => $title, 'desc' => $desc, 'review' => false, 'final' => $l === $m['exam'], 'lessons' => $N, 'done' => $d, 'lesson' => $les,
                    'exam' => $exam, 'skipped' => $jump && !$full, 'state' => $st, 'stars' => $d ? (int)round($sum / $d) : 0, 'xp' => $exam ? ($full ? 10 : 20) : ($full ? 5 : 10), 'bonus' => $exam ? 10 : 5,
                    'intro' => in_array($l, $iv, true), 'introSeen' => isset($pr["$u:I$l"])];
        $prev = $isDone;
    }
    return $nodes;
}
function pwChests(array $pr, int $u, array $nodes, bool $open): array {
    $out = [];
    foreach (pwChestLevels(pwUnitMeta($u)) as $lv) {
        $n = $nodes[$lv - 1]; $got = $pr["$u:C$lv"] ?? null;
        $out[] = ['id' => "C$lv", 'after' => $lv, 'state' => $got ? 'opened' : ($open && $n['done'] >= $n['lessons'] ? 'ready' : 'locked'), 'amount' => $got ?: null];
    }
    return $out;
}

// ----- hasil sesi kuis -----
function pwApplyLesson(array $u, int $un, int $lv, int $les, int $c, int $tot): array {   // $c = jumlah soal benar pada percobaan pertama (dihitung server)
    $m = pwUnitMeta($un); $key = "V$lv.$les"; $exam = $lv === $m['exam'] && $les === 4;
    $pct = (int)round(100 * $c / $tot); $passed = $exam ? $pct >= 80 : true; $stars = $pct >= 100 ? 3 : ($pct >= 85 ? 2 : 1);
    $q = db()->prepare('SELECT 1 FROM progress WHERE user_id=? AND course=? AND unit=? AND node=?'); $q->execute([$u['id'], PW, $un, $key]); $first = !$q->fetch();
    $base = $exam ? ($first ? 20 : 10) : ($first ? 10 : 5); $bonus = $c === $tot ? ($exam ? 10 : 5) : 0; $gain = $passed ? $base + $bonus : 0;
    if ($passed) db()->prepare('INSERT INTO progress(user_id,course,unit,node,stars,best) VALUES(?,?,?,?,?,?) ON CONFLICT(user_id,course,unit,node) DO UPDATE SET stars=MAX(stars,excluded.stars), best=MAX(best,excluded.best)')->execute([$u['id'], PW, $un, $key, $stars, $pct]);
    $levelDone = false;
    if ($passed) { $pr = pwProgress($u['id']); $levelDone = true; for ($j = 1; $j <= 4; $j++) if (!isset($pr["$un:V$lv.$j"])) $levelDone = false; }
    $aw = award($u, PW, $gain);
    return ['passed' => $passed, 'pct' => $pct, 'stars' => $passed ? $stars : 0, 'gain' => $gain, 'bonus' => $passed ? $bonus : 0, 'xp' => (int)$u['xp'] + $gain, 'streak' => $aw['streak'], 'courseXp' => $aw['courseXp'],
            'level' => $lv, 'lesson' => $les, 'lessons' => 4, 'levelDone' => $levelDone, 'unitDone' => $passed && $exam];
}
function pwApplyJump(array $u, int $un, int $c, int $tot): array {   // tes lompat: 25 soal, semuanya benar pada percobaan pertama; unit yang dilewati ditandai JUMP (tanpa chest)
    $skip = pwSkipUnits(pwProgress($u['id']), $un); if (!$skip) fail('Tidak ada unit yang perlu dilewati.');
    $passed = $tot === 25 && $c === 25; $gain = $passed ? 20 : 0;
    if ($passed) { $s = db()->prepare('INSERT OR IGNORE INTO progress(user_id,course,unit,node,stars,best) VALUES(?,?,?,?,1,100)'); foreach ($skip as $k) $s->execute([$u['id'], PW, $k, 'JUMP']); }
    $aw = award($u, PW, $gain);
    return ['passed' => $passed, 'pct' => $passed ? 100 : 0, 'gain' => $gain, 'bonus' => 0, 'xp' => (int)$u['xp'] + $gain, 'streak' => $aw['streak'], 'courseXp' => $aw['courseXp'], 'skipped' => count($skip), 'skipLabel' => 'unit'];
}
