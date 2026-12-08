<?php
// Pembuat soal mesin abugida. Semua data (aksara, bacaan, kata, kelompok yang mirip) dari paket data/abugida/<paket>.json.
// Tipe soal platform: 'choice' (mode 'num' untuk bacaan, 'aks' untuk pilihan aksara), 'match', dan 'type' (dengan 'accept' dan 'keys').
// Setiap pembuat mengembalikan [soal, kunciKeunikan]. Aksara tampil besar lewat 'cls' => 'big' pada konteks.
function abShuffle(array $a): array { shuffle($a); return $a; }
function abPick(array $a) { return $a[array_rand($a)]; }
function abGlyph(string $tr): string { static $M; $M ??= array_column(abPack()['aksara'], 'c', 't'); return $M[$tr]; }
function abTrOf(string $glyph): string { static $M; $M ??= array_column(abPack()['aksara'], 't', 'c'); return $M[$glyph]; }
function abAllItems(): array { return array_column(abPack()['aksara'], 't'); }
function abNfd(string $s): string { return class_exists('Normalizer') ? Normalizer::normalize($s, Normalizer::FORM_D) : $s; }
function abAccept(string $tr): array {   // penulisan lain yang diterima untuk jawaban ketik: padanan ASCII dan bentuk huruf terurai
    $A = abPack()['alias'][$tr] ?? []; $o = $A; foreach (array_merge([$tr], $A) as $x) if (abNfd($x) !== $x) $o[] = abNfd($x); return array_values(array_unique($o));
}
function abLearned(int $unit): array {   // aksara yang sudah dipelajari sampai unit ini; unit non-baris (ulasan, mirip, kata) memakai semuanya
    $o = []; foreach (abUnits() as $id => $u) if ($u['kind'] === 'baris' && $id <= $unit) $o = array_merge($o, $u['items']); return $o;
}
function abNew(int $unit): array { return abUnits()[$unit]['items'] ?? []; }
function abNear(string $a, array $pool, int $k, ?array $group = null): array {   // pengecoh: anggota kelompok yang mirip lebih dulu, selebihnya acak dari kolam
    $cand = [];
    foreach (($group ? [$group] : abPack()['mirip']) as $g) if (in_array($a, $g, true)) foreach ($g as $x) if ($x !== $a && in_array($x, $pool, true)) $cand[] = $x;
    $cand = array_values(array_unique($cand)); shuffle($cand); $rest = array_values(array_diff($pool, $cand, [$a])); shuffle($rest);
    return array_slice(array_merge($cand, $rest), 0, $k);
}
function abPickItem(array $pool, array $prefer, float $p = 0.6): string { return ($prefer && mt_rand(0, 99) < $p * 100) ? abPick($prefer) : abPick($pool); }
function abInfo(string $tr): string { return abGlyph($tr) . ' dibaca ' . $tr; }

// ---------- jenis soal ----------
function abQA2L(array $p): array {   // aksara -> pilih bacaan
    $a = abPickItem($p['pool'], $p['new'], $p['pn'] ?? 0.6); $opts = abShuffle(array_merge([$a], abNear($a, $p['dist'] ?? $p['pool'], 3, $p['group'] ?? null)));
    return [['t' => 'choice', 'mode' => 'num', 'ltr' => true, 'kind' => 'a2l', 'title' => 'Bagaimana membaca aksara ini?', 'show' => abGlyph($a), 'cls' => 'big', 'opts' => $opts, 'ans' => $a, 'full' => abInfo($a) . '.'], "a2l|$a"];
}
function abQL2A(array $p): array {   // bacaan -> pilih aksara
    $a = abPickItem($p['pool'], $p['new'], $p['pn'] ?? 0.6); $opts = abShuffle(array_map('abGlyph', array_merge([$a], abNear($a, $p['dist'] ?? $p['pool'], 3, $p['group'] ?? null))));
    return [['t' => 'choice', 'mode' => 'aks', 'ltr' => true, 'kind' => 'l2a', 'title' => 'Pilih aksara yang dibaca:', 'show' => $a, 'opts' => $opts, 'ans' => abGlyph($a), 'full' => abInfo($a) . '.'], "l2a|$a"];
}
function abQKetik(array $p): array {   // aksara -> ketik bacaan
    $a = abPickItem($p['pool'], $p['new'], $p['pn'] ?? 0.6);
    return [['t' => 'type', 'ltr' => true, 'kind' => 'ketik', 'title' => 'Ketik bacaan aksara ini:', 'show' => abGlyph($a), 'cls' => 'big', 'ans' => $a, 'accept' => abAccept($a), 'keys' => abPack()['keys'], 'full' => abInfo($a) . '.'], "k|$a"];
}
function abQPasang(array $p): array {   // cocokkan aksara dengan bacaan (3-4 pasang)
    $k = min(4, count($p['pool'])); $S = array_slice(abShuffle($p['pool']), 0, $k);
    if ($p['new'] && !array_intersect($S, $p['new'])) $S[0] = abPick($p['new']);
    $S = array_values(array_unique($S)); sort($S); $L = $R = [];
    foreach ($S as $i => $t) { $L[] = ['id' => $i, 'text' => abGlyph($t)]; $R[] = ['id' => $i, 'text' => $t]; } shuffle($L); shuffle($R);
    return [['t' => 'match', 'rmode' => 'num', 'ltr' => true, 'kind' => 'pasang', 'title' => 'Cocokkan aksara dengan bacaannya:', 'left' => $L, 'right' => $R, 'full' => implode('; ', array_map('abInfo', $S)) . '.'], 'p|' . implode('', $S)];
}
function abWords(): array { return abPack()['kata']; }
function abQKata(array $p, string $mode): array {   // kata: 'a2l' (aksara -> pilih bacaan), 'l2a' (bacaan -> pilih aksara), 'ketik'
    $W = abWords(); $w = abPick($W); [$lat, $aks] = $w;
    $others = array_values(array_filter($W, fn($x) => $x[0] !== $lat)); usort($others, fn($x, $y) => abWordDist($lat, $x[0]) <=> abWordDist($lat, $y[0]) ?: mt_rand(-1, 1));
    $dist = array_slice($others, 0, 6); shuffle($dist); $dist = array_slice($dist, 0, 3); $full = "$aks dibaca $lat.";
    if ($mode === 'ketik') return [['t' => 'type', 'ltr' => true, 'kind' => 'kata-ketik', 'title' => 'Ketik bacaan kata ini:', 'show' => $aks, 'cls' => 'big', 'ans' => $lat, 'full' => $full], "kk|$lat"];
    if ($mode === 'a2l') return [['t' => 'choice', 'mode' => 'num', 'ltr' => true, 'kind' => 'kata-a2l', 'title' => 'Bagaimana membaca kata ini?', 'show' => $aks, 'cls' => 'big', 'opts' => abShuffle(array_merge([$lat], array_column($dist, 0))), 'ans' => $lat, 'full' => $full], "ka|$lat"];
    return [['t' => 'choice', 'mode' => 'aks', 'ltr' => true, 'kind' => 'kata-l2a', 'title' => 'Pilih tulisan kata ini dalam aksara:', 'show' => $lat, 'opts' => abShuffle(array_merge([$aks], array_column($dist, 1))), 'ans' => $aks, 'full' => $full], "kl|$lat"];
}
function abWordDist(string $a, string $b): int { return levenshtein($a, $b) + abs(strlen($a) - strlen($b)); }   // makin kecil makin mirip: pengecoh yang masuk akal

// ---------- rencana per unit dan level: daftar [jenis, parameter] berbobot ----------
function abPlan(int $unit, int $lv): array {
    $m = abUnitMeta($unit); $k = $m['kind']; $exam = $lv === $m['exam']; $S = [];
    $add = function (string $kind, array $p, int $w = 1) use (&$S) { for ($i = 0; $i < $w; $i++) $S[] = [$kind, $p]; };
    if ($k === 'baris') {
        $pool = abLearned($unit); $new = abNew($unit); $b = ['pool' => $pool, 'new' => $new]; $five = $m['levels'] === 5;
        if ($exam) { $add('a2l', $b, 3); $add('l2a', $b, 3); $add('ketik', $b, 3); $add('pasang', $b, 1); }
        elseif ($lv === 1) { $add('a2l', ['pool' => $new, 'new' => $new, 'dist' => $pool, 'pn' => 1.0], 3); $add('l2a', ['pool' => $new, 'new' => $new, 'dist' => $pool, 'pn' => 1.0], 2); $add('pasang', $b, 1); }
        elseif ($lv === 2) { $add('a2l', $b, 4); $add('pasang', $b, 1); }
        elseif ($lv === 3) { $add('l2a', $b, 4); $add('a2l', $b, 1); }
        else { $add('ketik', $b, 4); $add('a2l', $b, 1); }   // level 4 pada unit 5 level
    } else {
        $all = abAllItems(); $b = ['pool' => $all, 'new' => []];
        if ($k === 'mirip') {
            foreach (abPack()['mirip'] as $g) {
                $gp = ['pool' => $g, 'new' => [], 'group' => $g, 'dist' => $all, 'pn' => 0.0];
                if ($exam) { $add('a2l', $gp); $add('l2a', $gp); $add('ketik', $gp); } elseif ($lv === 1) $add('a2l', $gp, 2); elseif ($lv === 2) $add('l2a', $gp, 2); else { $add('ketik', $gp, 2); $add('a2l', $gp); }
            }
            if ($exam) $add('pasang', $b, 2);
        } elseif ($k === 'kata') {
            if ($exam) { $add('kata-a2l', [], 3); $add('kata-l2a', [], 3); $add('kata-ketik', [], 3); $add('a2l', $b, 1); }
            elseif ($lv === 1) $add('kata-a2l', [], 1); elseif ($lv === 2) $add('kata-l2a', [], 1); elseif ($lv === 3) $add('kata-ketik', [], 1);
            else { $add('kata-a2l', [], 2); $add('kata-l2a', [], 2); $add('kata-ketik', [], 2); $add('a2l', $b, 1); $add('l2a', $b, 1); }
        } else {   // ulasan
            if ($exam) { $add('a2l', $b, 2); $add('l2a', $b, 2); $add('ketik', $b, 2); $add('kata-a2l', [], 1); $add('kata-ketik', [], 1); $add('pasang', $b, 1); }
            elseif ($lv === 1) { $add('a2l', $b, 3); $add('pasang', $b, 1); } elseif ($lv === 2) { $add('l2a', $b, 3); $add('pasang', $b, 1); } else { $add('ketik', $b, 3); $add('kata-a2l', [], 1); }
        }
    }
    return $S;
}
function abSlotQuestion(array $slot): array {
    [$kind, $p] = $slot;
    return match ($kind) { 'a2l' => abQA2L($p), 'l2a' => abQL2A($p), 'ketik' => abQKetik($p), 'pasang' => abQPasang($p), 'kata-a2l' => abQKata($p, 'a2l'), 'kata-l2a' => abQKata($p, 'l2a'), 'kata-ketik' => abQKata($p, 'ketik') };
}
function abGenQuestions(int $unit, int $level, int $n): array {
    $slots = abPlan($unit, $level); $out = []; $seen = []; $cnt = [];
    for ($t = 0; $t < $n * 80 && count($out) < $n; $t++) {
        [$q, $key] = abSlotQuestion(abPick($slots)); if (isset($seen[$key]) || ($q['kind'] === 'pasang' && ($cnt['pasang'] ?? 0) >= 2)) continue;   // soal pencocokan dibatasi 2 per lesson
        $seen[$key] = 1; $cnt[$q['kind']] = ($cnt[$q['kind']] ?? 0) + 1; $out[] = $q;
    }
    $free = array_values(array_filter($slots, fn($x) => $x[0] !== 'pasang')) ?: $slots;   // cadangan bila ruang soal unik habis (mis. unit 101 hanya punya 3 aksara): ulang soal tunggal, bukan pencocokan
    while (count($out) < $n) { $q = abSlotQuestion(abPick(($cnt['pasang'] ?? 0) >= 2 ? $free : $slots))[0]; if ($q['kind'] === 'pasang') $cnt['pasang'] = ($cnt['pasang'] ?? 0) + 1; $out[] = $q; }
    return $out;
}
function abJumpQuestions(array $units): array {   // 25 soal dibagi rata dari unit yang dilewati, dari setengah level teratas
    $out = []; $seen = []; $i = 0;
    for ($t = 0; $t < 25 * 80 && count($out) < 25; $t++) {
        $u = $units[$i++ % count($units)]; $m = abUnitMeta($u); $lv = random_int((int)ceil($m['levels'] / 2), $m['levels']);
        [$q, $key] = abSlotQuestion(abPick(abPlan($u, $lv))); if (isset($seen["$u|$key"])) continue; $seen["$u|$key"] = 1; $out[] = $q;
    }
    shuffle($out); return $out;
}
