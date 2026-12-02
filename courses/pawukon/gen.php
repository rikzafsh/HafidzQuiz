<?php
// Pembuat soal Pawukon. Hanya memakai tipe soal platform 'choice' dan 'match' (teks Latin: 'ltr' => true).
// Setiap pembuat mengembalikan [soal, kunciKeunikan]; kunci dipakai agar tidak ada soal kembar dalam satu sesi.
// Aturan: tepat satu jawaban benar, opsi saling berbeda, sisi pasangan 'match' bernilai berbeda, dan penjelasan 'full' memuat langkah hitung.

function pwShuffle(array $a): array { shuffle($a); return $a; }
function pwPick(array $a) { return $a[array_rand($a)]; }

// ---------- pembangun soal ----------
function pwChoice(string $kind, string $title, string $ans, array $prefer, array $pool, string $full, string $show = ''): array {
    $opts = [$ans];
    foreach (array_merge($prefer, pwShuffle($pool)) as $x) { if (count($opts) >= 4) break; $x = (string)$x; if (!in_array($x, $opts, true)) $opts[] = $x; }
    shuffle($opts);
    return ['t' => 'choice', 'mode' => 'num', 'ltr' => true, 'kind' => $kind, 'title' => $title, 'show' => $show, 'opts' => $opts, 'ans' => $ans, 'full' => $full];
}
function pwMatch(string $kind, string $title, array $pairs, string $full): array {   // $pairs: [[prompt, jawaban], ...]; teks tiap sisi harus berbeda
    $L = $R = [];
    foreach ($pairs as $i => [$p, $a]) { $L[] = ['id' => $i, 'text' => (string)$a]; $R[] = ['id' => $i, 'text' => (string)$p]; }   // R = kolom kiri layar (1-5, soal), L = kolom kanan (Q-T, jawaban)
    shuffle($L); shuffle($R);
    return ['t' => 'match', 'rmode' => 'num', 'ltr' => true, 'kind' => $kind, 'title' => $title, 'left' => $L, 'right' => $R, 'full' => $full];
}
function pwDecomp(int $m, int $n): array {   // m = n x A + r dengan r sedekat mungkin ke 0 (kelipatan terdekat); mengembalikan [A, r]
    $A = (int)floor(($m + intdiv($n + 1, 2) - 1) / $n); return [$A, $m - $n * $A];
}
function pwChain(array $I, int $k, int $net): string { $n = count($I); $s = $net <=> 0; $o = []; for ($i = 1; $i <= abs($net); $i++) $o[] = $I[pwMod($k + $s * $i, $n)]; return implode(', ', $o); }
function pwStep(array $c, int $k, int $delta): string {   // penjelasan: buang kelipatan siklus, lalu geser sisanya (di bawah satu siklus: geser langsung)
    $n = count($c['items']); $I = $c['items']; $x = $I[$k]; $res = $I[pwMod($k + $delta, $n)];
    if ($delta === 0) return "$x tetap $res.";
    $m = abs($delta); $dir = $delta <=> 0; [$A, $r] = $m < $n ? [0, $m] : pwDecomp($m, $n); $net = $dir * $r; $verb = $dir > 0 ? 'Maju' : 'Mundur';
    $mv = $net === 0 ? "Jadi $x tetap $res." : sprintf('%s %s %d (%s) → %s.', $x, $net > 0 ? 'maju' : 'mundur', abs($net), pwChain($I, $k, $net), $res);
    if ($A === 0) return $mv;
    return sprintf('%s %d hari: %d = %d × %d%s. Kelipatan %d tidak mengubah %s. %s', $verb, $m, $m, $n, $A, $r === 0 ? '' : sprintf(' %s %d', $r < 0 ? '−' : '+', abs($r)), $n, $c['item'], $mv);
}
function pwH(int $o): string { return $o === 0 ? 'H' : ($o > 0 ? "H+$o" : "H$o"); }
function pwList(array $c): string { return implode(', ', $c['items']); }

// ---------- soal siklus (saptawara, pancawara, sadwara) ----------
function pwGenCycle(string $code, string $ck, array $p): array {
    $c = pwCycle($ck); $n = count($c['items']); $I = $c['items']; $item = $c['item']; $kk = fn($k) => $I[pwMod($k, $n)];
    // jendela: soal nama/urutan boleh dibatasi ke sebagian siklus (indeks inklusif); jendela penuh = siklus berputar, selainnya tidak melewati tepi jendela
    $W0 = $p['win'][0] ?? 0; $W1 = $p['win'][1] ?? $n - 1; $full = $W1 - $W0 + 1 >= $n; $win = array_slice($I, $W0, $W1 - $W0 + 1);
    $inw = fn(array $xs) => array_values(array_filter($xs, fn($x) => in_array($x, $win, true)));
    switch ($code) {
    case 'jumlah':
        $q = pwChoice('jumlah', sprintf('Ada berapa jumlah %s dalam siklus [[%s]]?', $item, $c['name']), (string)$n, array_filter([$n - 1, $n + 1, $n + 2, $n - 2], fn($x) => $x > 0), [3, 4, 5, 6, 7, 8, 9, 10, 12],
            sprintf('Siklus %s punya %d %s: %s.', $c['name'], $n, $item, pwList($c)));
        return [$q, 'jumlah'];
    case 'setelah': case 'sebelum':
        $d = $code === 'setelah' ? 1 : -1; $k = $full ? random_int(0, $n - 1) : ($d > 0 ? random_int($W0, $W1 - 1) : random_int($W0 + 1, $W1)); $ans = $kk($k + $d);
        $q = pwChoice($code, sprintf('%s %s adalah %s ...', $code === 'setelah' ? 'Setelah' : 'Sebelum', $I[$k], $item), $ans, $inw([$kk($k - $d), $kk($k + 2 * $d), $I[$k]]), $win,
            sprintf('%s %s adalah %s. Urutan: %s.', $code === 'setelah' ? 'Setelah' : 'Sebelum', $I[$k], $ans, $full ? pwList($c) : implode(', ', $win)));
        return [$q, "$code:$k"];
    case 'match_setelah':
        $ks = array_slice(pwShuffle(range($W0, $full ? $W1 : $W1 - 1)), 0, min(4, $n)); sort($ks); $pairs = array_map(fn($k) => [$I[$k], $kk($k + 1)], $ks);
        return [pwMatch('match_setelah', sprintf('Cocokkan setiap %s dengan %s setelahnya:', $item, $item), $pairs, implode("\n", array_map(fn($x) => "$x[0] → $x[1]", $pairs))), 'ms:' . implode(',', $ks)];
    case 'nama_ke_n':
        $j = random_int($W0 + 1, $W1 + 1); $ans = $I[$j - 1];
        $q = pwChoice('nama_ke_n', sprintf('Apa nama %s ke-%d?', $item, $j), $ans, $inw([$kk($j - 2), $kk($j)]), $win, sprintf('%s ke-%d adalah %s. Urutan: %s.', ucfirst($item), $j, $ans, $full ? pwList($c) : implode(', ', $win)));
        return [$q, "nk:$j"];
    case 'urutan_nama':
        $k = random_int($W0, $W1); $ans = (string)($k + 1);
        $q = pwChoice('urutan_nama', sprintf('%s adalah %s ke ...', $I[$k], $item), $ans, array_filter([$k, $k + 2], fn($x) => $x >= $W0 + 1 && $x <= $W1 + 1), range($W0 + 1, $W1 + 1), sprintf('%s adalah %s ke-%d. Urutan: %s.', $I[$k], $item, $k + 1, $full ? pwList($c) : implode(', ', $win)));
        return [$q, "un:$k"];
    case 'match_urutan':
        $ks = array_slice(pwShuffle(range($W0, $W1)), 0, min(4, $n)); sort($ks); $pairs = array_map(fn($k) => [$I[$k], (string)($k + 1)], $ks);
        return [pwMatch('match_urutan', sprintf('Cocokkan nama %s dengan urutannya:', $item), $pairs, implode("\n", array_map(fn($x) => "$x[0] = ke-$x[1]", $pairs))), 'mu:' . implode(',', $ks)];
    case 'relatif': case 'jauh':
        return pwGenRelative($code, $ck, $p);
    case 'tanggal':
        $k = random_int(0, $n - 1); $mx = $n * ($p['amax'] ?? 3) + intdiv($n, 2); $dl = random_int(1, $mx); $fw = (bool)random_int(0, 1);
        $lo = random_int(1, 31 - $dl); if ($fw) { $d1 = $lo; $d2 = $lo + $dl; } else { $d2 = $lo; $d1 = $lo + $dl; }
        $delta = $d2 - $d1; $ans = $kk($k + $delta);
        $q = pwChoice('tanggal', sprintf('Tanggal %d %s %s, tanggal %d adalah %s ...', $d1, $item, $I[$k], $d2, $item), $ans, [$kk($k - $delta), $kk($k + $delta + 1), $kk($k + $delta - 1), $I[$k]], $I,
            sprintf('Selisih tanggal %d → %d = %d hari. %s', $d1, $d2, $delta, pwStep($c, $k, $delta)));
        return [$q, "tg:$k:$d1:$d2"];
    }
    throw new InvalidArgumentException("Kode soal tidak dikenal: $code");
}

// Soal "relatif" (istilah selumbari ... tubin dan n hari) dan "jauh" (selisih besar). Hitungan selalu dari hari ini (H).
function pwGenRelative(string $code, string $ck, array $p): array {
    $c = pwCycle($ck); $n = count($c['items']); $I = $c['items']; $item = $c['item']; $terms = array_keys(pwTerms());
    $k = random_int(0, $n - 1); $kk = fn($x) => $I[pwMod($x, $n)];
    $mode = $p['mode'] ?? 'dekat';
    if ($code === 'jauh') {   // anchor hari ini atau istilah; target = n hari ke depan/belakang dari hari ini; n sampai (siklus x amax) + sisa kecil
        $lo = $p['lo'] ?? 8; $hi = $p['hi'] ?? $n * ($p['amax'] ?? 4) + intdiv($n, 2); $a = !empty($p['anchors']) ? pwPick($terms) : 0; $d = random_int($lo, $hi); $fw = (bool)random_int(0, 1); $t = $fw ? $d : -$d;
        if ($a === 0) $ph = $fw ? pwPick(["$d hari berikutnya", "$d hari lagi", "$d hari setelah hari ini"]) : pwPick(["$d hari yang lalu", "$d hari sebelum hari ini"]);
        else $ph = $fw ? "$d hari setelah hari ini" : "$d hari sebelum hari ini";
        $tp = $ph;
    } else {
        if ($mode === 'dekat') { $a = pwPick([-1, 0, 1]); do { $t = pwPick($terms); } while ($t === $a || abs($t - $a) > 4); $tp = pwTermMark($t); }
        else {   // 'jauh7' dan 'semua': semua anchor; target berupa istilah atau 3-7 hari dari hari ini
            $a = pwPick($terms);
            if (random_int(0, 2) === 0) { do { $t = pwPick($terms); } while ($t === $a); $tp = pwTermMark($t); }
            else { $m = random_int(3, 7); $t = random_int(0, 1) ? $m : -$m; $tp = pwWord($m) . ' hari ' . pwPick($t > 0 ? ['setelah hari ini', 'lagi'] : ['sebelum hari ini', 'yang lalu']); }
        }
    }
    $delta = $t - $a; $ans = $kk($k + $delta); $anchor = pwTermMark($a, true) . " $item " . $I[$k];
    if ($code === 'jauh' && $a !== 0) { $kh = pwMod($k - $a, $n); $why = sprintf('%s %s, jadi hari ini %s (%s). Dari hari ini: %s', pwCap(pwTerms()[$a]), $I[$k], $I[$kh], $a > 0 ? 'mundur ' . $a : 'maju ' . abs($a), pwStep($c, $kh, $t)); }
    else $why = sprintf('Patokan %s, tujuan %s, selisih %+d hari. %s', pwH($a), pwH($t), $delta, $delta === 0 ? "$I[$k] tetap $ans." : pwStep($c, $k, $delta));
    $q = pwChoice($code, sprintf('%s, %s adalah %s ...', $anchor, $tp, $item), $ans, [$kk($k - $delta), $kk($k + $delta + 1), $kk($k + $delta - 1), $I[$k]], $I, $why);
    return [$q, "$code:$ck:$a:$k:$t"];
}

// ---------- soal weton, neptu, selapan ----------
function pwAllWetons(): array { $o = []; for ($h = 0; $h < 7; $h++) for ($p = 0; $p < 5; $p++) $o[] = pwWetonName([$h, $p]); return $o; }
function pwDays(int $d): string { return abs($d) <= 10 ? pwWord(abs($d)) : (string)abs($d); }
function pwWekPhrase(int $w, string $hari): string {
    if ($w === 1) return "$hari depannya"; if ($w === -1) return "$hari pekan lalu";
    return $w > 0 ? pwWord($w) . ' pekan lagi' : pwWord(-$w) . ' pekan yang lalu';
}
function pwGenWeton(string $code, array $p): array {
    $S = pwCycle('sapta'); $P = pwCycle('panca'); $all = pwAllWetons();
    switch ($code) {
    case 'weton_pekan':
        $wmax = $p['wmax'] ?? 1; do { $w = random_int(-$wmax, $wmax); } while ($w === 0);
        $h = random_int(0, 6); $pa = random_int(0, 4); $form = random_int(0, 1) ? 'weton' : 'pasaran'; $shift = 2 * $w; $np = pwMod($pa + $shift, 5);
        $why = sprintf('Satu pekan menggeser pasaran 2 langkah (7 mod 5 = 2). %d pekan %s = %s%d langkah: %s → %s. Harinya tetap %s.', abs($w), $w > 0 ? 'ke depan' : 'ke belakang', $w > 0 ? '+' : '−', abs($shift), $P['items'][$pa], $P['items'][$np], $S['items'][$h]);
        if ($form === 'weton') {
            $why .= ' Jadi ' . pwWetonName([$h, $np]) . '.';
            $q = pwChoice('weton_pekan', sprintf('Hari ini %s, %s adalah ...', pwWetonName([$h, $pa]), pwWekPhrase($w, $S['items'][$h])), pwWetonName([$h, $np]),
                [pwWetonName([$h, pwMod($pa - $shift, 5)]), pwWetonName([$h, pwMod($pa + $w, 5)]), pwWetonName([$h, $pa])], array_map(fn($x) => pwWetonName([$h, $x]), range(0, 4)), $why);
        } else {
            $ph = $w === 1 ? 'Pekan depan' : ($w === -1 ? 'Pekan lalu' : pwCap(pwWekPhrase($w, '')));
            $q = pwChoice('weton_pekan', sprintf('Pasaran hari ini %s. %s, pasaran pada hari yang sama adalah ...', $P['items'][$pa], $ph), $P['items'][$np],
                [$P['items'][pwMod($pa - $shift, 5)], $P['items'][pwMod($pa + $w, 5)], $P['items'][$pa]], $P['items'], $why);
        }
        return [$q, $form === 'weton' ? "wp:$h:$pa:$w" : "wq:$pa:$w"];   // soal pasaran tidak menyebut hari, jadi hari tidak ikut kunci
    case 'match_pekan':
        $ws = array_slice(pwShuffle($all), 0, 4); $pairs = [];
        foreach ($ws as $nm) { [$hn, $pn] = explode(' ', $nm); $w = [array_search($hn, $S['items']), array_search($pn, $P['items'])]; $pairs[] = [$nm, pwWetonName(pwWetonShift($w, 7))]; }
        sort($ws);
        return [pwMatch('match_pekan', 'Cocokkan weton hari ini dengan weton pekan depan (hari yang sama):', $pairs, implode("\n", array_map(fn($x) => "$x[0] → $x[1]", $pairs))), 'mp:' . implode(',', $ws)];
    case 'weton_geser': case 'selapan_geser':
        $sel = $code === 'selapan_geser'; $back = !empty($p['back']) || !$sel;   // weton_geser selalu dua arah
        if (!empty($p['amax'])) { $d = 35 * random_int(1, $p['amax']) + (random_int(0, 1) ? 1 : -1) * random_int(1, 5); }   // selapan: 35a ± b, b sampai 5
        else $d = random_int($p['lo'] ?? 1, $p['hi'] ?? 10);
        $fw = $back ? (bool)random_int(0, 1) : true; $dd = $fw ? $d : -$d;
        $h = random_int(0, 6); $pa = random_int(0, 4); $w0 = [$h, $pa]; $ans = pwWetonShift($w0, $dd);
        $ph = $fw ? pwPick(["$d hari lagi", pwDays($d) . ' hari ke depan']) : pwPick([pwDays($d) . ' hari yang lalu', pwDays($d) . ' hari ke belakang']);
        if ($sel) $ph = $fw ? "$d hari lagi" : "$d hari yang lalu";
        $why = ''; $eff = $dd;
        if ($sel) { [$A, $r] = pwDecomp($d, 35); $eff = ($dd < 0 ? -1 : 1) * $r;
            $why = sprintf('%d = 35 × %d %s %d. Kelipatan 35 tidak mengubah weton, sisanya %s %d hari. ', $d, $A, $r < 0 ? '−' : '+', abs($r), $eff > 0 ? 'maju' : 'mundur', abs($eff)); }
        $why .= 'Hari: ' . pwStep($S, $h, $eff) . ' Pasaran: ' . pwStep($P, $pa, $eff) . ' Jadi ' . pwWetonName($ans) . '.';
        $q = pwChoice($code, sprintf('Hari ini %s, %s adalah ...', pwWetonName($w0), $ph), pwWetonName($ans),
            [pwWetonName([$ans[0], pwMod($ans[1] + 1, 5)]), pwWetonName([pwMod($ans[0] + 1, 7), $ans[1]]), pwWetonName(pwWetonShift($w0, -$dd)), pwWetonName([$ans[0], pwMod($ans[1] - 1, 5)])], $all, $why);
        return [$q, "$code:$h:$pa:$dd"];
    case 'neptu_nama': case 'neptu_dari': case 'match_neptu':
        $ck = $p['c']; $c = pwCycle($ck); $n = count($c['items']); $I = $c['items']; $N = $c['neptu']; $item = $c['item']; $tab = implode(', ', array_map(fn($i) => "$I[$i] $N[$i]", array_keys($I)));
        if ($code === 'match_neptu') {
            $ks = array_slice(pwShuffle(range(0, $n - 1)), 0, min(4, $n)); sort($ks); $pairs = array_map(fn($k) => [$I[$k], (string)$N[$k]], $ks);
            return [pwMatch('match_neptu', sprintf('Cocokkan %s dengan [[neptu]]nya:', $item), $pairs, implode("\n", array_map(fn($x) => "$x[0] = $x[1]", $pairs))), "mn:$ck:" . implode(',', $ks)];
        }
        $k = random_int(0, $n - 1);
        if ($code === 'neptu_nama') {
            $q = pwChoice('neptu_nama', sprintf('%s %s [[neptu]]nya ...', ucfirst($item), $I[$k]), (string)$N[$k], [], $N, "Neptu $I[$k] = $N[$k]. Daftar: $tab.");
            return [$q, "nn:$ck:$k"];
        }
        $q = pwChoice('neptu_dari', sprintf('%d adalah [[neptu]] dari %s ...', $N[$k], $item), $I[$k], [], $I, "Neptu $I[$k] = $N[$k]. Daftar: $tab.");
        return [$q, "nd:$ck:$k"];
    case 'neptu_weton':
        $h = random_int(0, 6); $pa = random_int(0, 4); $nh = $S['neptu'][$h]; $np = $P['neptu'][$pa]; $sum = $nh + $np;
        $q = pwChoice('neptu_weton', sprintf('%s [[neptu]]nya ...', pwWetonName([$h, $pa])), (string)$sum, [$sum - 1, $sum + 1, $nh, $np, $sum + 2, $sum - 2], range(7, 18),
            sprintf('Neptu %s = %d, neptu %s = %d. %d + %d = %d.', $S['items'][$h], $nh, $P['items'][$pa], $np, $nh, $np, $sum));
        return [$q, "nw:$h:$pa"];
    case 'match_neptu_weton':
        for ($try = 0; $try < 500; $try++) {
            $ws = []; $sums = []; $names = pwShuffle(range(0, 34));
            foreach ($names as $x) { $w = [intdiv($x, 5), $x % 5]; $s = pwNeptuWeton($w); if (isset($sums[$s])) continue; $sums[$s] = 1; $ws[] = $w; if (count($ws) === 4) break; }
            if (count($ws) === 4) break;
        }
        $pairs = array_map(fn($w) => [pwWetonName($w), (string)pwNeptuWeton($w)], $ws); $nm = array_column($pairs, 0); sort($nm);
        return [pwMatch('match_neptu_weton', 'Cocokkan weton dengan [[neptu]]nya (neptu hari + neptu pasaran):', $pairs,
            implode("\n", array_map(fn($w) => sprintf('%s = %d + %d = %d', pwWetonName($w), $S['neptu'][$w[0]], $P['neptu'][$w[1]], pwNeptuWeton($w)), $ws))), 'mw:' . implode(',', $nm)];
    case 'selapan_ulang':
        return [pwChoice('selapan_ulang', 'Satu [[selapan]] adalah siklus weton. Weton yang sama berulang setiap ... hari.', '35', [], [30, 28, 42, 36, 12, 70, 25, 40],
            'Pekan 7 hari dan pasaran 5 hari, KPK(7, 5) = 35. Jadi weton yang sama berulang setiap 35 hari.'), 'su'];
    case 'selapan_jarak':
        $h = random_int(0, 6); $pa = random_int(0, 4); $d0 = random_int(1, 21); $w0 = [$h, $pa]; $w1 = pwWetonShift($w0, $d0);
        $found = null; for ($d = 1; $d <= 35; $d++) if (pwWetonShift($w0, $d) === $w1) { $found = $d; break; }
        $ans = (string)$found; $x = pwMod($w1[0] - $h, 7); $y = pwMod($w1[1] - $pa, 5);
        $q = pwChoice('selapan_jarak', sprintf('Dalam satu [[selapan]], berapa hari paling cepat dari %s sampai %s?', pwWetonName($w0), pwWetonName($w1)), $ans,
            array_filter([$found - 1, $found + 1, 35 - $found, $found + 7, $found - 7, $found + 5], fn($v) => $v >= 1 && $v <= 35), range(1, 35),
            sprintf('Hari bergeser %d (mod 7): jaraknya %s. Pasaran bergeser %d (mod 5): jaraknya %s. Yang pertama sama: %d hari.', $x, implode(', ', array_filter(range($x ?: 7, $found, 7), fn($v) => $v > 0)), $y, implode(', ', range($y ?: 5, $found, 5)), $found));
        return [$q, "sj:$h:$pa:$found"];
    }
    throw new InvalidArgumentException("Kode soal tidak dikenal: $code");
}


// ---------- soal hitung sisa (kelipatan, pembagian, mod) ----------
// Bentuk soal mod: x = n·a ± b dengan a 1..4 dan b sampai n/2, supaya bisa dihitung di kepala.
function pwModList(int $n, int $upto): string { $o = []; for ($i = 1; $i <= $upto; $i++) $o[] = $n * $i; return implode(', ', $o); }
function pwModX(int $n, ?int $r = null): array {   // [x, sisa, penjelasan-singkat]; bila $r diberikan, sisanya dipaksa $r
    $a = random_int(1, 4); $bm = intdiv($n, 2);
    if ($r === null) { $b = random_int(0, $bm); $s = $b === 0 ? 0 : (($n % 2 === 0 && $b === $bm) ? 1 : (random_int(0, 1) ? 1 : -1)); }
    elseif ($r === 0) { $b = 0; $s = 0; }
    else { $s = $r <= $bm ? 1 : -1; $b = $s > 0 ? $r : $n - $r; }
    if ($s < 0 && $a === 1) $a = 2;   // hindari x < n (sudah sama dengan sisanya)
    $x = $n * $a + $s * $b; $rem = $s >= 0 ? $b : $n - $b;
    $why = $s === 0 ? sprintf('%d = %d × %d, habis dibagi %d. %d mod %d = 0.', $x, $n, $a, $n, $x, $n)
        : ($s > 0 ? sprintf('%d = %d × %d + %d. Jadi %d mod %d = %d.', $x, $n, $a, $b, $x, $n, $rem)
                  : sprintf('%d = %d × %d − %d. Kurang %d dari kelipatan %d, jadi sisanya %d − %d = %d.', $x, $n, $a, $b, $b, $n, $n, $b, $rem));
    return [$x, $rem, $why];
}
function pwGenMod(string $code, array $p): array {
    $n = $p['n'] ?? pwPick([5, 6, 7]);
    switch ($code) {
    case 'kali':
        $a = random_int(2, 9); $ans = $n * $a;
        return [pwChoice('kali', "$n × $a = ...", (string)$ans, [$ans + $n, $ans - $n, $ans + 1, $ans - 1], array_map(fn($i) => $n * $i, range(2, 10)), sprintf('%d × %d = %d. Kelipatan %d: %s.', $n, $a, $ans, $n, pwModList($n, $a))), "kali:$n:$a"];
    case 'match_kali':
        $as = array_slice(pwShuffle(range(2, 9)), 0, 4); sort($as); $pairs = array_map(fn($a) => ["$n × $a", (string)($n * $a)], $as);
        return [pwMatch('match_kali', "Cocokkan perkalian $n dengan hasilnya:", $pairs, implode("\n", array_map(fn($x) => "$x[0] = $x[1]", $pairs))), "mk:$n:" . implode(',', $as)];
    case 'kelipatan':
        $bm = intdiv($n - 1, 2); $a = random_int(1, 4); $b = random_int(1, $bm); $s = random_int(0, 1) ? 1 : -1; $x = $n * $a + $s * $b; $ans = $n * $a;
        return [pwChoice('kelipatan', "Kelipatan $n terdekat dari $x adalah ...", (string)$ans, array_filter([$n * ($a + 1), $n * ($a - 1), $x], fn($v) => $v > 0), array_map(fn($i) => $n * $i, range(1, 7)),
            sprintf('Kelipatan %d: %s. %d hanya berjarak %d dari %d, jadi yang terdekat %d.', $n, pwModList($n, $a + 1), $x, $b, $ans, $ans)), "kl:$n:$x"];
    case 'bagi': case 'bagi_sisa':
        $a = random_int(1, 4); $r = random_int(0, $n - 1); $x = $n * $a + $r;
        $why = sprintf('Kelipatan %d terbesar yang tidak melebihi %d adalah %d (%d × %d). Sisanya %d − %d = %d.', $n, $x, $n * $a, $n, $a, $x, $n * $a, $r);
        if ($code === 'bagi_sisa') return [pwChoice('bagi_sisa', "Sisa pembagian $x : $n adalah ...", (string)$r, array_filter([$n - $r, $a, $r + 1, $r - 1], fn($v) => $v >= 0 && $v < $n), range(0, $n - 1), $why), "bs:$n:$x"];
        $pool = []; for ($i = 1; $i <= 5; $i++) for ($j = 0; $j < $n; $j++) $pool[] = "$i sisa $j";
        return [pwChoice('bagi', "$x dibagi $n, hasilnya ...", "$a sisa $r", array_values(array_filter([($a + 1) . " sisa $r", $r > 0 ? "$a sisa " . ($n - $r) : '', $a > 1 ? ($a - 1) . " sisa $r" : '', "$r sisa $a"])), $pool, "$why Jadi $a sisa $r."), "bg:$n:$x"];
    case 'mod':
        [$x, $rem, $why] = pwModX($n);
        $b = $rem <= intdiv($n, 2) ? $rem : $n - $rem;
        return [pwChoice('mod', "$x [[mod]] $n = ...", (string)$rem, array_filter([$b, $n - $b, $rem + 1, $rem - 1], fn($v) => $v >= 0 && $v < $n), range(0, $n - 1), $why), "md:$n:$x"];
    case 'match_mod':
        $rs = array_slice(pwShuffle(range(0, $n - 1)), 0, 4); sort($rs); $pairs = []; $lines = [];
        foreach ($rs as $r) { [$x, $rem, $why] = pwModX($n, $r); $pairs[] = ["$x mod $n", (string)$rem]; $lines[] = "$x mod $n = $rem ($why)"; }
        return [pwMatch('match_mod', "Cocokkan setiap soal [[mod]] $n dengan sisanya:", $pairs, implode("\n", array_map(fn($x) => "$x[0] = $x[1]", $pairs))), "mm:$n:" . implode(',', array_column($pairs, 0))];
    }
    throw new InvalidArgumentException("Kode soal tidak dikenal: $code");
}


// ---------- soal wuku (menghitung wuku; nama dan urutan wuku memakai pwGenCycle dengan siklus 'wuku') ----------
// Aturan: wuku berganti tiap hari Ahad dan berjalan 7 hari; 30 wuku = 210 hari. Hari: indeks 0 (Ahad) sampai 6 (Sabtu).
function pwWukuWhy(int $h, int $w, int $delta): string {   // penjelasan: pekan penuh menggeser wuku, sisa hari diperiksa apakah melewati batas Ahad
    $H = pwCycle('sapta')['items']; $Wk = pwWukuNames(); $m = abs($delta); $dir = $delta <=> 0; [$A, $r] = $m < 7 ? [0, $m] : pwDecomp($m, 7); $e = $dir * $r;
    [$h2, $w2] = pwWukuMove($h, $w, $delta); $o = '';
    if ($A > 0) $o .= sprintf('%d = 7 × %d%s. %d pekan penuh %s: wuku %s %d, hari tetap %s. ', $m, $A, $r === 0 ? '' : sprintf(' %s %d', $r < 0 ? '−' : '+', abs($r)), $A, $dir > 0 ? 'ke depan' : 'ke belakang', $dir > 0 ? 'maju' : 'mundur', $A, $H[$h]);
    if ($e !== 0) {
        $o .= sprintf('Sisa: %s %d hari dari %s sampai %s. ', $e > 0 ? 'maju' : 'mundur', abs($e), $H[$h], $H[$h2]);
        $cross = (int)floor(($h + $e) / 7);
        $o .= $cross === 0 ? 'Tidak melewati batas Ahad, wuku tidak berubah. ' : ($cross > 0 ? 'Melewati batas Ahad, wuku maju 1. ' : 'Melewati batas Ahad ke belakang, wuku mundur 1. ');
    }
    return $o . sprintf('Jadi %s, wuku %s.', $H[$h2], $Wk[$w2]);
}
function pwNearWuku(array $xs, int $w): array { $Wk = pwWukuNames(); return array_map(fn($i) => $Wk[pwMod($w + $i, 30)], $xs); }
function pwGenWuku(string $code, array $p): array {
    $H = pwCycle('sapta')['items']; $Wk = pwWukuNames(); $terms = array_keys(pwTerms()); $P = pwCycle('panca')['items'];
    switch ($code) {
    case 'wk_fakta':
        $facts = [
            ['Ada berapa [[wuku]] dalam satu siklus [[pawukon]]?', '30', [29, 31, 28, 32, 7, 35, 12], 'Siklus pawukon terdiri dari 30 wuku.'],
            ['Satu [[wuku]] berlangsung berapa hari?', '7', [5, 6, 8, 10, 30, 35, 14], 'Satu wuku berjalan 7 hari, dari Ahad sampai Sabtu.'],
            ['Satu siklus [[pawukon]] berlangsung berapa hari?', '210', [30, 35, 180, 205, 215, 240, 365], '30 wuku × 7 hari = 210 hari.'],
            ['[[Wuku]] berganti pada hari ...', 'Ahad', null, 'Wuku berjalan dari Ahad sampai Sabtu; wuku berikutnya mulai hari Ahad.'],
            ['[[Wuku]] berakhir pada hari ...', 'Sabtu', null, 'Wuku berjalan dari Ahad sampai Sabtu; Sabtu adalah hari terakhirnya.'],
            ['Satu siklus [[pawukon]] (210 hari) sama dengan berapa [[selapan]]?', '6', [3, 4, 5, 7, 8, 10, 12], '210 : 35 = 6, jadi satu siklus pawukon sama dengan 6 selapan.'],
        ];
        $i = random_int(0, ($p['set'] ?? 'dasar') === 'semua' ? 5 : 3); [$t, $ans, $pref, $why] = $facts[$i];
        $pool = $pref ?? $H; if ($pref === null) $pref = [];
        return [pwChoice('wk_fakta', $t, $ans, $pref, $pool, $why), "wf:$i"];
    case 'wk_dekat':   // istilah relatif (hari ini, besok, ...) dengan hari dan wuku; cross: none | must | any
        $cross = $p['cross'] ?? 'any';
        for ($try = 0; $try < 300; $try++) {
            $a = !empty($p['anchors']) ? pwPick($terms) : 0; $t = pwPick($terms); if ($t === $a) continue; $h = random_int(0, 6); $w = random_int(0, 29); $delta = $t - $a;
            [$h2, $w2] = pwWukuMove($h, $w, $delta); $crossed = $w2 !== $w; if (($cross === 'none' && $crossed) || ($cross === 'must' && !$crossed)) continue; break;
        }
        $ans = $Wk[$w2];
        $why = sprintf('Patokan %s, tujuan %s, selisih %+d hari. %s', pwH($a), pwH($t), $delta, pwWukuWhy($h, $w, $delta));
        $q = pwChoice('wk_dekat', sprintf('%s hari %s wuku %s, %s adalah wuku ...', pwTermMark($a, true), $H[$h], $Wk[$w], pwTermMark($t)), $ans, array_merge(pwNearWuku([1, -1], $w2), [$Wk[$w]]), pwNearWuku([-3, -2, 2, 3, 1, -1], $w2), $why);
        return [$q, "wd:$a:$h:$w:$t"];
    case 'wk_pekan':
        $n = random_int($p['lo'] ?? 1, $p['hi'] ?? 12); $fw = (bool)random_int(0, 1); $w = random_int(0, 29); $dd = $fw ? $n : -$n; $w2 = pwMod($w + $dd, 30); $ans = $Wk[$w2];
        $raw = $w + 1 + $dd;
        $why = sprintf('%s adalah wuku ke-%d. %s %s: %d %s %d = %s%s. Wuku ke-%d adalah %s.', $Wk[$w], $w + 1, pwDays($n) . ' pekan', $fw ? 'lagi' : 'yang lalu', $w + 1, $fw ? '+' : '−', $n, $raw < 0 ? '−' . abs($raw) : $raw,
            $raw > 30 ? sprintf(', lebih dari 30 jadi dikurangi 30 = %d', $raw - 30) : ($raw < 1 ? sprintf(', kurang dari 1 jadi ditambah 30 = %d', $raw + 30) : ''), $w2 + 1, $ans);
        $q = pwChoice('wk_pekan', sprintf('Pekan ini wuku %s. %s pekan %s adalah wuku ...', $Wk[$w], pwDays($n), $fw ? 'lagi' : 'yang lalu'), $ans,
            array_merge([$Wk[pwMod($w - $dd, 30)]], pwNearWuku([1, -1], $w2), [$Wk[$w]]), pwNearWuku([-3, -2, 2, 3], $w2), $why);
        return [$q, "wp:$w:$dd"];
    case 'wk_hari':   // d hari ke depan/belakang dari hari ini (d = 7a ± b); ask: wuku | both
        $ask = $p['ask'] ?? 'wuku'; $d = random_int(8, 7 * ($p['amax'] ?? 2) + 3); $fw = !empty($p['back']) ? (bool)random_int(0, 1) : true; $dd = $fw ? $d : -$d;
        $h = random_int(0, 6); $w = random_int(0, 29); [$h2, $w2] = pwWukuMove($h, $w, $dd); $ph = $fw ? "$d hari lagi" : "$d hari yang lalu"; $why = pwWukuWhy($h, $w, $dd);
        if ($ask === 'wuku') {
            $naive = pwMod($w + (int)(intdiv($d, 7) * ($fw ? 1 : -1)), 30);
            $q = pwChoice('wk_hari', sprintf('Hari ini hari %s wuku %s, %s adalah wuku ...', $H[$h], $Wk[$w], $ph), $Wk[$w2], array_merge(pwNearWuku([1, -1], $w2), [$Wk[$naive]]), pwNearWuku([-2, 2, 3], $w2), $why);
        } else {
            $f = fn($hh, $ww) => $H[pwMod($hh, 7)] . ', wuku ' . $Wk[pwMod($ww, 30)];
            $q = pwChoice('wk_hari', sprintf('Hari ini hari %s wuku %s, %s adalah hari dan wuku ...', $H[$h], $Wk[$w], $ph), $f($h2, $w2),
                [$f($h2, $w2 + 1), $f($h2, $w2 - 1), $f($h2 + 1, $w2), $f($h2 - 1, $w2)], [$f($h, $w), $f($h2 + 2, $w2), $f($h2 - 2, $w2)], $why);
        }
        return [$q, "wh:$ask:$h:$w:$dd"];
    case 'wk_210':   // 210 = 30 pekan = 6 selapan: hari, pasaran, dan wuku kembali sama; selisih 210a ± b
        $a = random_int(1, 2); $b = random_int(1, 7); $sg = random_int(0, 1) ? 1 : -1; $d = 210 * $a + $sg * $b; $fw = (bool)random_int(0, 1); $dd = $fw ? $d : -$d; $eff = ($fw ? 1 : -1) * $sg * $b;
        $h = random_int(0, 6); $pa = random_int(0, 4); $w = random_int(0, 29); $w0 = [$h, $pa]; $ans = pwWetonShift($w0, $dd); [$h2, $w2] = pwWukuMove($h, $w, $dd);
        $f = fn($wt, $ww) => pwWetonName($wt) . ', wuku ' . $Wk[pwMod($ww, 30)];
        $why = sprintf('%d = 210 × %d %s %d. 210 hari = 30 pekan = 6 selapan, jadi hari, pasaran, dan wuku kembali sama. Tinggal %s %d hari. Weton jadi %s. %s', $d, $a, $sg < 0 ? '−' : '+', $b, $eff > 0 ? 'maju' : 'mundur', abs($eff), pwWetonName($ans), pwWukuWhy($h, $w, $eff));
        $q = pwChoice('wk_210', sprintf('Hari ini %s wuku %s. %d hari %s adalah ...', pwWetonName($w0), $Wk[$w], $d, $fw ? 'lagi' : 'yang lalu'), $f($ans, $w2),
            [$f($ans, $w2 + 1), $f($ans, $w2 - 1), $f($w0, $w), $f(pwWetonShift($w0, -$dd), $w2)], [$f(pwWetonShift($w0, $dd + 1), $w2), $f(pwWetonShift($w0, $dd - 1), $w2)], $why);
        return [$q, "w210:$h:$pa:$w:$dd"];
    }
    throw new InvalidArgumentException("Kode soal tidak dikenal: $code");
}

// ---------- rencana soal per unit dan level ----------
function pwS(string $code, ?string $ck = null, array $p = []): array { return ['code' => $code, 'c' => $ck, 'p' => $p]; }
function pwPlan(string $kind, int $lv): array {   // daftar "slot" berbobot (slot yang diulang lebih sering muncul)
    if (in_array($kind, ['sapta', 'panca', 'sad'], true)) { $c = $kind;
        switch ($lv) {
        case 1: return [pwS('jumlah', $c), pwS('setelah', $c), pwS('setelah', $c), pwS('sebelum', $c), pwS('sebelum', $c)];
        case 2: return [pwS('setelah', $c), pwS('sebelum', $c), pwS('match_setelah', $c), pwS('match_setelah', $c)];
        case 3: return [pwS('nama_ke_n', $c), pwS('nama_ke_n', $c), pwS('match_urutan', $c)];
        case 4: return [pwS('nama_ke_n', $c), pwS('urutan_nama', $c), pwS('urutan_nama', $c), pwS('match_urutan', $c), pwS('setelah', $c), pwS('sebelum', $c)];
        case 5: return [pwS('relatif', $c, ['mode' => 'dekat'])];
        case 6: return [pwS('relatif', $c, ['mode' => 'jauh7'])];
        case 7: return [pwS('jauh', $c, ['amax' => 3]), pwS('jauh', $c, ['amax' => 3]), pwS('jauh', $c, ['amax' => 3]), pwS('tanggal', $c, ['amax' => 2])];
        default: return [pwS('jauh', $c, ['amax' => 4, 'anchors' => true]), pwS('jauh', $c, ['amax' => 4, 'anchors' => true]), pwS('tanggal', $c, ['amax' => 3]), pwS('relatif', $c, ['mode' => 'semua'])];
        }
    }
    if ($kind === 'wuku1' || $kind === 'wuku2') {
        $b = $kind === 'wuku1' ? 0 : 15; $w = ['c' => 'wuku'];
        $S = fn($code, $win) => pwS($code, 'wuku', ['win' => $win]);
        if ($lv <= 6) { $s0 = $b + 5 * intdiv($lv - 1, 2); $win = [$s0, $s0 + 4];
            if ($lv % 2 === 1) return array_merge([$S('setelah', $win), $S('setelah', $win), $S('sebelum', $win), $S('sebelum', $win), $S('match_setelah', $win), $S('nama_ke_n', $win)], $kind === 'wuku1' && $lv === 1 ? [pwS('wk_fakta', null, ['set' => 'dasar']), pwS('wk_fakta', null, ['set' => 'dasar'])] : []);
            return [$S('nama_ke_n', $win), $S('nama_ke_n', $win), $S('urutan_nama', $win), $S('urutan_nama', $win), $S('match_urutan', $win), $S('setelah', $win), $S('sebelum', $win)];
        }
        $win = ($lv === 8 && $kind === 'wuku2') ? [0, 29] : [$b, $b + 14];   // ujian unit 202 memuat seluruh 30 wuku, termasuk putaran dari Watugunuṅ ke Sintå
        return [$S('setelah', $win), $S('sebelum', $win), $S('nama_ke_n', $win), $S('nama_ke_n', $win), $S('urutan_nama', $win), $S('urutan_nama', $win), $S('match_urutan', $win), $S('match_setelah', $win)];
    }
    if ($kind === 'hwuku') switch ($lv) {
    case 1: return [pwS('wk_dekat', null, ['cross' => 'none']), pwS('wk_dekat', null, ['cross' => 'none']), pwS('wk_dekat', null, ['cross' => 'none']), pwS('wk_fakta', null, ['set' => 'dasar'])];
    case 2: return [pwS('wk_dekat', null, ['cross' => 'must']), pwS('wk_dekat', null, ['cross' => 'must']), pwS('wk_dekat', null, ['cross' => 'any', 'anchors' => true]), pwS('wk_dekat', null, ['cross' => 'any', 'anchors' => true])];
    case 3: return [pwS('wk_pekan', null, ['lo' => 1, 'hi' => 12]), pwS('wk_pekan', null, ['lo' => 1, 'hi' => 12]), pwS('wk_pekan', null, ['lo' => 1, 'hi' => 12]), pwS('wk_dekat', null, ['cross' => 'any', 'anchors' => true])];
    case 4: return [pwS('wk_pekan', null, ['lo' => 13, 'hi' => 30]), pwS('wk_pekan', null, ['lo' => 13, 'hi' => 30]), pwS('wk_pekan', null, ['lo' => 13, 'hi' => 30]), pwS('wk_pekan', null, ['lo' => 1, 'hi' => 12])];
    case 5: return [pwS('wk_hari', null, ['amax' => 2, 'ask' => 'wuku']), pwS('wk_hari', null, ['amax' => 2, 'ask' => 'wuku']), pwS('wk_hari', null, ['amax' => 2, 'ask' => 'wuku', 'back' => true])];
    case 6: return [pwS('wk_hari', null, ['amax' => 4, 'ask' => 'wuku', 'back' => true]), pwS('wk_hari', null, ['amax' => 4, 'ask' => 'wuku', 'back' => true]), pwS('wk_hari', null, ['amax' => 4, 'ask' => 'both', 'back' => true]), pwS('wk_hari', null, ['amax' => 4, 'ask' => 'both', 'back' => true])];
    case 7: return [pwS('wk_210'), pwS('wk_210'), pwS('wk_210'), pwS('wk_fakta', null, ['set' => 'semua'])];
    default: return [pwS('wk_hari', null, ['amax' => 4, 'ask' => 'both', 'back' => true]), pwS('wk_hari', null, ['amax' => 4, 'ask' => 'wuku', 'back' => true]), pwS('wk_pekan', null, ['lo' => 1, 'hi' => 30]), pwS('wk_210'), pwS('wk_dekat', null, ['cross' => 'any', 'anchors' => true])];
    }
    if ($kind === 'mod') switch ($lv) {
    case 1: return [pwS('kali'), pwS('kali'), pwS('kali'), pwS('match_kali'), pwS('kelipatan')];
    case 2: return [pwS('bagi'), pwS('bagi'), pwS('bagi'), pwS('bagi_sisa'), pwS('bagi_sisa'), pwS('kelipatan')];
    case 3: return [pwS('mod', null, ['n' => 7]), pwS('mod', null, ['n' => 7]), pwS('mod', null, ['n' => 7]), pwS('match_mod', null, ['n' => 7])];
    case 4: return [pwS('mod', null, ['n' => 5]), pwS('mod', null, ['n' => 5]), pwS('mod', null, ['n' => 5]), pwS('match_mod', null, ['n' => 5])];
    case 5: return [pwS('mod', null, ['n' => 6]), pwS('mod', null, ['n' => 6]), pwS('mod', null, ['n' => 6]), pwS('match_mod', null, ['n' => 6])];
    default: $o = []; foreach ([7, 5, 6] as $n) { $o[] = pwS('mod', null, ['n' => $n]); $o[] = pwS('mod', null, ['n' => $n]); } $o[] = pwS('match_mod'); return $o;
    }
    switch ($lv) {   // weton
    case 1: return [pwS('weton_pekan', null, ['wmax' => 1])];
    case 2: return [pwS('weton_pekan', null, ['wmax' => 4]), pwS('weton_pekan', null, ['wmax' => 4]), pwS('match_pekan')];
    case 3: return [pwS('weton_geser', null, ['lo' => 1, 'hi' => 10])];
    case 4: return [pwS('weton_geser', null, ['lo' => 11, 'hi' => 31])];
    case 5: return [pwS('neptu_nama', null, ['c' => 'sapta']), pwS('neptu_dari', null, ['c' => 'sapta']), pwS('match_neptu', null, ['c' => 'sapta'])];
    case 6: return [pwS('neptu_nama', null, ['c' => 'panca']), pwS('neptu_dari', null, ['c' => 'panca']), pwS('match_neptu', null, ['c' => 'panca'])];
    case 7: return [pwS('neptu_weton')];
    case 8: return [pwS('neptu_weton'), pwS('neptu_weton'), pwS('match_neptu_weton')];
    case 9: return [pwS('selapan_ulang'), pwS('selapan_geser', null, ['amax' => 2]), pwS('selapan_geser', null, ['amax' => 2])];
    default: return [pwS('selapan_geser', null, ['amax' => 3, 'back' => true]), pwS('selapan_geser', null, ['amax' => 3, 'back' => true]), pwS('selapan_jarak')];
    }
}
function pwPlanFor(int $unit, int $lv): array {
    $m = pwUnitMeta($unit);
    if ($m['kind'] === 'ulasan2') {
        $nm = array_map(fn($c) => pwS($c, 'wuku'), ['setelah', 'sebelum', 'nama_ke_n', 'urutan_nama', 'match_urutan', 'match_setelah']);
        $spec = [1 => [[], 1], 2 => [[1, 2], 0], 3 => [[4, 5, 6], 0], 4 => [[5, 6, 7, 8], 1]][max(1, min(4, $lv))]; $out = $spec[1] ? $nm : [];
        if ($lv === 1) $out[] = pwS('wk_fakta', null, ['set' => 'semua']);
        foreach ($spec[0] as $l) $out = array_merge($out, pwPlan('hwuku', $l));
        return $out;
    }
    if ($m['kind'] !== 'ulasan') return pwPlan($m['kind'], $lv);
    $cy = ['sapta', 'panca', 'sad']; $out = [];
    $spec = [1 => [[1, 4], [null, null]], 2 => [[5, 6], [1, 2]], 3 => [[7, 8], [3, 6]], 4 => [[5, 8], [3, 10]]][max(1, min(4, $lv))];
    foreach ($cy as $c) for ($l = $spec[0][0]; $l <= $spec[0][1]; $l++) $out = array_merge($out, pwPlan($c, $l));
    $ms = [1 => [1, 2], 2 => [1, 2], 3 => [3, 4], 4 => [5, 6]][max(1, min(4, $lv))]; for ($l = $ms[0]; $l <= $ms[1]; $l++) $out = array_merge($out, pwPlan('mod', $l));
    if ($spec[1][0]) for ($l = $spec[1][0]; $l <= $spec[1][1]; $l++) $out = array_merge($out, pwPlan('weton', $l));
    return $out;
}
function pwSlotQuestion(array $s): array {
    $code = $s['code'];
    if (in_array($code, ['kali', 'match_kali', 'kelipatan', 'bagi', 'bagi_sisa', 'mod', 'match_mod'], true)) return pwGenMod($code, $s['p']);
    if (str_starts_with($code, 'wk_')) return pwGenWuku($code, $s['p']);
    return ($s['c'] !== null) ? pwGenCycle($code, $s['c'], $s['p']) : pwGenWeton($code, $s['p']);
}
function pwGenQuestions(int $unit, int $level, int $n): array {
    $slots = pwPlanFor($unit, $level); $out = []; $seen = [];
    for ($t = 0; $t < $n * 80 && count($out) < $n; $t++) { [$q, $key] = pwSlotQuestion(pwPick($slots)); if (isset($seen[$key])) continue; $seen[$key] = 1; $out[] = $q; }
    while (count($out) < $n) $out[] = pwSlotQuestion(pwPick($slots))[0];   // cadangan: bila ruang soal unik habis
    return $out;
}
function pwJumpQuestions(array $units): array {   // 25 soal dibagi rata dari unit yang dilewati, dari setengah level teratas
    $out = []; $seen = []; $i = 0;
    for ($t = 0; $t < 25 * 80 && count($out) < 25; $t++) {
        $u = $units[$i++ % count($units)]; $m = pwUnitMeta($u); $lv = random_int((int)ceil($m['levels'] / 2), $m['levels']);
        [$q, $key] = pwSlotQuestion(pwPick(pwPlanFor($u, $lv))); if (isset($seen["$u|$key"])) continue; $seen["$u|$key"] = 1; $out[] = $q;
    }
    shuffle($out); return $out;
}
