<?php
// Mesin abugida (dipakai bersama kursus aksara Jawa, dan nanti Kawi, Bali, dll.): struktur belajar yang digerakkan oleh paket data data/abugida/<paket>.json.
// Folder ini tanpa course.php sehingga tidak terdaftar sebagai course; tiap course (mis. courses/aksarajawa) memanggil abInit(id, paket) lalu memuat boot.php ini.
// ID unit = nomor section x 100 + nomor unit. Kunci progres (tabel progress, kolom node): V{level}.{lesson} | C{level} chest (dirham di kolom stars) | JUMP | I{level} pengantar dilihat.
function abInit(string $id, string $pack): void { $GLOBALS['AB'] = ['id' => $id, 'pack' => $pack]; }
function abId(): string { return $GLOBALS['AB']['id']; }
function abPack(): array {
    static $P = []; $k = $GLOBALS['AB']['pack'];
    return $P[$k] ??= json_decode(file_get_contents(ROOT . '/data/abugida/' . $k . '.json'), true, 512, JSON_THROW_ON_ERROR);
}
function abProgress($uid): array { return courseProgress((int)$uid, abId()); }

function abSections(): array { $o = []; foreach (abPack()['sections'] as $n => $s) $o[(int)$n] = $s + ['after' => null]; return $o; }
function abUnits(): array { $o = []; foreach (abPack()['units'] as $id => $u) $o[(int)$id] = $u; ksort($o); return $o; }
function abUnitMeta(int $u): array {
    $U = abUnits(); if (!isset($U[$u])) throw new InvalidArgumentException("Unit tidak dikenal: $u");
    return $U[$u] + ['id' => $u, 'section' => intdiv($u, 100), 'exam' => $U[$u]['levels'], 'core' => $U[$u]['kind'] !== 'ulasan'];
}
function abCoreUnits(int $section): array { return array_values(array_filter(array_keys(abUnits()), fn($u) => intdiv($u, 100) === $section && abUnitMeta($u)['core'])); }
function abLevelInfo(string $kind, int $lv, int $levels): array {   // [judul, penjelasan]
    $T = [
        'baris' => [1 => ['Kenali aksara baru', 'Lihat aksara baru bersama bacaannya, lalu pilih bacaan yang benar.'], 2 => ['Aksara ke bacaan', 'Pilih bacaan aksara; pengecoh diambil dari aksara yang mirip.'],
            3 => ['Bacaan ke aksara', 'Pilih aksara dari bacaan yang disebut.'], 4 => ['Ketik bacaannya', 'Lihat aksara, lalu ketik bacaannya.']],
        'mirip' => [1 => ['Aksara yang mirip', 'Bedakan aksara yang bentuknya berdekatan; pilih bacaannya.'], 2 => ['Pilih aksaranya', 'Dari bacaan, pilih aksara yang tepat di antara yang mirip.'],
            3 => ['Ketik yang mirip', 'Ketik bacaan aksara yang mudah tertukar.']],
        'kata' => [1 => ['Baca kata', 'Lihat kata dalam aksara, lalu pilih bacaannya.'], 2 => ['Tulis kata', 'Dari bacaan, pilih kata dalam aksara.'], 3 => ['Ketik kata', 'Lihat kata dalam aksara, lalu ketik bacaannya.'],
            4 => ['Kata dan aksara bersama', 'Kata dan aksara tunggal bercampur.']],
        'ulasan' => [1 => ['Ulasan aksara ke bacaan', 'Seluruh aksara dasar.'], 2 => ['Ulasan bacaan ke aksara', 'Seluruh aksara dasar.'], 3 => ['Ulasan ketik dan kata', 'Aksara tunggal dan kata.']],
    ];
    if ($lv === $levels) return ['Ujian unit', 'Campuran semua jenis soal; ujian akhir unit.'];
    return $T[$kind][$lv];
}
function abIntroLevels(int $u): array { return [1]; }   // level yang punya layar pengantar
function abChestLevels(array $m): array { $o = []; if ($m['core']) for ($l = 4; $l <= $m['levels']; $l += 3) $o[] = $l; return $o; }

// ----- buka-kunci -----
function abUnitDone(array $pr, int $u): bool { $m = abUnitMeta($u); return isset($pr["$u:V{$m['exam']}.4"]) || isset($pr["$u:JUMP"]); }
function abSectionDone(array $pr, int $s): bool { foreach (abCoreUnits($s) as $c) if (!abUnitDone($pr, $c)) return false; return true; }
function abSectionOpen(array $pr, int $s): bool {   // section terbuka setelah section prasyaratnya (kunci 'after' pada paket; bawaan: section sebelumnya) selesai
    if ($s <= 1) return true; $S = abSections(); $prev = $S[$s]['after'] ?? $s - 1; return isset($S[$prev]) && abSectionDone($pr, $prev);
}
function abUnitOpen(array $pr, int $u): bool {
    $m = abUnitMeta($u); $s = $m['section']; if (!abSectionOpen($pr, $s)) return false;
    if (!$m['core']) return abSectionDone($pr, $s);
    $core = abCoreUnits($s); $i = array_search($u, $core, true);
    return $i === 0 || abUnitDone($pr, $core[$i - 1]);
}
function abSkipUnits(array $pr, int $u): array {   // unit inti sebelumnya yang belum selesai (dilewati tes lompat); kosong bila tidak boleh lompat
    $m = abUnitMeta($u); if (!$m['core'] || !abSectionOpen($pr, $m['section'])) return [];
    $core = abCoreUnits($m['section']); $i = array_search($u, $core, true); if ($i === 0 || abUnitOpen($pr, $u)) return [];
    return array_values(array_filter(array_slice($core, 0, $i), fn($c) => !abUnitDone($pr, $c)));
}
function abLevelNodes(array $pr, int $u, bool $open): array {
    $m = abUnitMeta($u); $N = 4; $jump = isset($pr["$u:JUMP"]); $nodes = []; $prev = true; $iv = abIntroLevels($u);
    for ($l = 1; $l <= $m['levels']; $l++) {
        $d = $sum = 0; for ($j = 1; $j <= $N; $j++) if (isset($pr["$u:V$l.$j"])) { $d++; $sum += $pr["$u:V$l.$j"]; }
        $full = $d >= $N; $les = $full ? $N : $d + 1; $exam = $l === $m['exam'] && $les === $N; $isDone = $full || $jump; [$title, $desc] = abLevelInfo($m['kind'], $l, $m['levels']);
        $st = !$open ? 'locked' : ($isDone ? 'done' : ($prev ? 'open' : 'locked'));
        $nodes[] = ['id' => "V$l", 'level' => $l, 'levels' => $m['levels'], 'phase' => $title, 'desc' => $desc, 'review' => false, 'final' => $l === $m['exam'], 'lessons' => $N, 'done' => $d, 'lesson' => $les,
                    'exam' => $exam, 'skipped' => $jump && !$full, 'state' => $st, 'stars' => $d ? (int)round($sum / $d) : 0, 'xp' => $exam ? ($full ? 10 : 20) : ($full ? 5 : 10), 'bonus' => $exam ? 10 : 5,
                    'intro' => in_array($l, $iv, true), 'introSeen' => isset($pr["$u:I$l"])];
        $prev = $isDone;
    }
    return $nodes;
}
function abChests(array $pr, int $u, array $nodes, bool $open): array {
    $out = [];
    foreach (abChestLevels(abUnitMeta($u)) as $lv) {
        $n = $nodes[$lv - 1]; $got = $pr["$u:C$lv"] ?? null;
        $out[] = ['id' => "C$lv", 'after' => $lv, 'state' => $got ? 'opened' : ($open && $n['done'] >= $n['lessons'] ? 'ready' : 'locked'), 'amount' => $got ?: null];
    }
    return $out;
}

// ----- hasil sesi kuis -----
function abApplyLesson(array $u, int $un, int $lv, int $les, int $c, int $tot): array {   // $c = jumlah soal benar pada percobaan pertama (dihitung server)
    $m = abUnitMeta($un); $key = "V$lv.$les"; $exam = $lv === $m['exam'] && $les === 4;
    $pct = (int)round(100 * $c / $tot); $passed = $exam ? $pct >= 80 : true; $stars = $pct >= 100 ? 3 : ($pct >= 85 ? 2 : 1);
    $q = db()->prepare('SELECT 1 FROM progress WHERE user_id=? AND course=? AND unit=? AND node=?'); $q->execute([$u['id'], abId(), $un, $key]); $first = !$q->fetch();
    $base = $exam ? ($first ? 20 : 10) : ($first ? 10 : 5); $bonus = $c === $tot ? ($exam ? 10 : 5) : 0; $gain = $passed ? $base + $bonus : 0;
    if ($passed) db()->prepare('INSERT INTO progress(user_id,course,unit,node,stars,best) VALUES(?,?,?,?,?,?) ON CONFLICT(user_id,course,unit,node) DO UPDATE SET stars=MAX(stars,excluded.stars), best=MAX(best,excluded.best)')->execute([$u['id'], abId(), $un, $key, $stars, $pct]);
    $levelDone = false;
    if ($passed) { $pr = abProgress($u['id']); $levelDone = true; for ($j = 1; $j <= 4; $j++) if (!isset($pr["$un:V$lv.$j"])) $levelDone = false; }
    $aw = award($u, abId(), $gain);
    return ['passed' => $passed, 'pct' => $pct, 'stars' => $passed ? $stars : 0, 'gain' => $gain, 'bonus' => $passed ? $bonus : 0, 'xp' => (int)$u['xp'] + $gain, 'streak' => $aw['streak'], 'courseXp' => $aw['courseXp'],
            'level' => $lv, 'lesson' => $les, 'lessons' => 4, 'levelDone' => $levelDone, 'unitDone' => $passed && $exam];
}
function abApplyJump(array $u, int $un, int $c, int $tot): array {   // tes lompat: 25 soal, semuanya benar pada percobaan pertama
    $skip = abSkipUnits(abProgress($u['id']), $un); if (!$skip) fail('Tidak ada unit yang perlu dilewati.');
    $passed = $tot === 25 && $c === 25; $gain = $passed ? 20 : 0;
    if ($passed) { $s = db()->prepare('INSERT OR IGNORE INTO progress(user_id,course,unit,node,stars,best) VALUES(?,?,?,?,1,100)'); foreach ($skip as $k) $s->execute([$u['id'], abId(), $k, 'JUMP']); }
    $aw = award($u, abId(), $gain);
    return ['passed' => $passed, 'pct' => $passed ? 100 : 0, 'gain' => $gain, 'bonus' => 0, 'xp' => (int)$u['xp'] + $gain, 'streak' => $aw['streak'], 'courseXp' => $aw['courseXp'], 'skipped' => count($skip), 'skipLabel' => 'unit'];
}
