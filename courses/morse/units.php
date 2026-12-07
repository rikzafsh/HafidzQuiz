<?php
// Struktur belajar Morse: section, unit, level, lesson, buka-kunci, chest, tes lompat, dan penerapan hasil sesi (XP, bintang, progres).
// ID unit = nomor section x 100 + nomor unit. Tahap 1: Section 1 Huruf = 101-107 (unit inti: 4+4+4+4+4+3+3 huruf) dan 108 Ulasan (opsional).
// Section 2 (angka dan tanda), 3 (kata dan pesan), dan 4 (kirim Morse) menyusul; fungsi buka-kunci di bawah sudah bekerja lintas section.
// Kunci progres (tabel progress, kolom node): V{level}.{lesson} lesson selesai | C{level} chest terbuka (dirham di kolom stars) | JUMP unit dilompati | I{level} pengantar sudah dilihat.
function mrProgress($uid): array { return courseProgress((int)$uid, MR); }

function mrSections(): array { return [1 => ['name' => 'Huruf']]; }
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
    ];
}
function mrUnitMeta(int $u): array {
    $U = mrUnits(); if (!isset($U[$u])) throw new InvalidArgumentException("Unit tidak dikenal: $u");
    return $U[$u] + ['id' => $u, 'section' => intdiv($u, 100), 'exam' => $U[$u]['levels'], 'core' => !str_starts_with($U[$u]['kind'], 'ulasan')];
}
function mrCoreUnits(int $section): array { return array_values(array_filter(array_keys(mrUnits()), fn($u) => intdiv($u, 100) === $section && mrUnitMeta($u)['core'])); }
function mrLevelInfo(string $kind, int $lv): array {   // [judul, penjelasan]
    $h = [1 => ['Kenali huruf baru', 'Dengar bunyi huruf baru, lalu pilih hurufnya.'], 2 => ['Huruf dan ritmenya', 'Pasangkan huruf dengan ritme "di-dah" dan pilih bunyi yang benar.'],
        3 => ['Baru dan lama bersama', 'Huruf baru bercampur huruf lama; pengecoh yang bunyinya mirip.'], 4 => ['Kelompok huruf', 'Dengar 2–3 huruf berurutan; pilih atau ketik.'],
        5 => ['Kelompok dan kata', 'Kelompok 3–5 huruf dan kata nyata; jeda lebih rapat.'], 6 => ['Ujian unit', 'Campuran semua jenis soal; ujian akhir unit.']];
    $u = [1 => ['Ulasan huruf awal', 'Huruf dari unit 101 sampai 103.'], 2 => ['Ulasan huruf tengah', 'Huruf dari unit 101 sampai 105.'],
        3 => ['Ulasan seluruh abjad', 'Seluruh 26 huruf.'], 4 => ['Ulasan akhir', 'Seluruh abjad dengan jeda lebih rapat.']];
    return ($kind === 'ulasan' ? $u : $h)[$lv];
}
function mrIntroLevels(int $u): array { return $u === 101 ? [1, 3, 5] : [1]; }   // level yang punya layar pengantar
function mrEff(int $u, int $lv): int {   // kecepatan efektif (wpm): jeda dilebarkan di awal (Farnsworth) lalu dirapatkan; kecepatan huruf tetap 18 wpm
    $t = [101 => [5, 7], 102 => [5, 7], 103 => [5, 7], 104 => [7, 9], 105 => [7, 9], 106 => [9, 11], 107 => [9, 11], 108 => [9, 11]];
    return $t[$u][($u === 108 ? $lv >= 4 : $lv >= 5) ? 1 : 0];
}
function mrChestLevels(array $m): array { $o = []; if ($m['core']) for ($l = 4; $l <= $m['levels']; $l += 3) $o[] = $l; return $o; }   // setelah level 4, 7, 10, ... selama levelnya ada

// ----- buka-kunci -----
function mrUnitDone(array $pr, int $u): bool { $m = mrUnitMeta($u); return isset($pr["$u:V{$m['exam']}.4"]) || isset($pr["$u:JUMP"]); }
function mrSectionDone(array $pr, int $s): bool { foreach (mrCoreUnits($s) as $c) if (!mrUnitDone($pr, $c)) return false; return true; }
function mrSectionOpen(array $pr, int $s): bool { return $s <= 1 || (isset(mrSections()[$s - 1]) && mrSectionDone($pr, $s - 1)); }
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
