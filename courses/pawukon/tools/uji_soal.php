<?php
// Uji otomatis pembuat soal Pawukon: php courses/pawukon/tools/uji_soal.php [jumlahPerKode=300]
// Jawaban diperiksa ulang dengan cara berbeda dari generator: simulasi hari demi hari (bukan rumus mod), dengan tabel nama/neptu yang diketik ulang di sini.
require dirname(__DIR__, 3) . '/src/bootstrap.php'; courseLoad(courseGet('pawukon'));
$N = (int)($argv[1] ?? 300); $err = 0; $count = 0; $kinds = [];
$SAPTA = ['Ahad', 'Sĕnin', 'Sĕlasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']; $PANCA = ['Lĕgi', 'Pahiṅ', 'Pon', 'Wagé', 'Kliwon']; $SAD = ['Tuṅlé', 'Aryaṅ', 'Wurukuṅ', 'Paniṅron', 'Uwas', 'Mawulu'];
$NS = ['Ahad' => 5, 'Sĕnin' => 4, 'Sĕlasa' => 3, 'Rabu' => 7, 'Kamis' => 8, 'Jumat' => 6, 'Sabtu' => 9]; $NP = ['Lĕgi' => 5, 'Pahiṅ' => 9, 'Pon' => 7, 'Wagé' => 4, 'Kliwon' => 8];
$CY = ['hari' => $SAPTA, 'pasaran' => $PANCA, 'paringkelan' => $SAD];
$WORD = ['satu' => 1, 'dua' => 2, 'tiga' => 3, 'empat' => 4, 'lima' => 5, 'enam' => 6, 'tujuh' => 7, 'delapan' => 8, 'sembilan' => 9, 'sepuluh' => 10];
$TERM = ['selumbari' => -2, 'kemarin' => -1, 'hari ini' => 0, 'besok' => 1, 'lusa' => 2, 'tulat' => 3, 'tubin' => 4];
function bad($m, $q) { global $err; $err++; if ($err <= 15) echo "GAGAL: $m\n  " . json_encode($q, JSON_UNESCAPED_UNICODE) . "\n"; }
function step(array $L, string $x, int $days): string { $i = array_search($x, $L, true); $s = $days >= 0 ? 1 : -1; for ($t = 0; $t < abs($days); $t++) $i = ($i + $s + count($L)) % count($L); return $L[$i]; }   // simulasi hari demi hari
function num($s) { global $WORD; return is_numeric($s) ? (int)$s : ($WORD[$s] ?? null); }
function stepW(array $w, int $days): string { global $SAPTA, $PANCA; return step($SAPTA, $w[0], $days) . ' ' . step($PANCA, $w[1], $days); }

function check(array $q) {
    global $CY, $NS, $NP, $TERM, $SAPTA, $PANCA, $SAD; $t = preg_replace('/\[\[(.+?)\]\]/', '$1', $q['title']); $k = $q['kind'];
    if ($q['t'] === 'choice') {
        if (count($q['opts']) !== 4 || count(array_unique($q['opts'])) !== 4) bad('opsi tidak 4 dan unik', $q);
        if (count(array_keys($q['opts'], $q['ans'], true)) !== 1) bad('jawaban tidak tepat satu di opsi', $q);
    } else {
        foreach (['left', 'right'] as $s) { $tx = array_column($q[$s], 'text'); if (count(array_unique($tx)) !== count($tx)) bad("sisi $s ada nilai ganda", $q); }
        if (count($q['left']) < 3 || count($q['left']) > 5) bad('jumlah pasangan di luar 3-5', $q);
        $ids = array_column($q['left'], 'id'); sort($ids); $ids2 = array_column($q['right'], 'id'); sort($ids2); if ($ids !== $ids2) bad('id pasangan tidak cocok', $q);
    }
    $exp = null;
    if (in_array($k, ['relatif', 'jauh'])) {
        if (!preg_match('/^(Selumbari|Kemarin|Hari ini|Besok|Lusa|Tulat|Tubin) (hari|pasaran|paringkelan) (\w+), (.+) adalah \2 \.\.\.$/u', $t, $m)) return bad('format relatif', $q);
        $L = $CY[$m[2]]; $a = $TERM[mb_strtolower($m[1])]; $tp = $m[4];
        if (isset($TERM[$tp])) $tg = $TERM[$tp];
        elseif (preg_match('/^(\w+) hari (berikutnya|lagi|setelah hari ini)$/u', $tp, $x)) $tg = num($x[1]);
        elseif (preg_match('/^(\w+) hari (yang lalu|sebelum hari ini)$/u', $tp, $x)) $tg = -num($x[1]);
        else return bad('target relatif', $q);
        $exp = step($L, $m[3], $tg - $a);
        if ($k === 'jauh') { $nn = count($L); if (abs($tg) > $nn * 4 + intdiv($nn, 2) || abs($tg) < 8) bad("selisih jauh di luar batas ($tg)", $q); }
    } elseif ($k === 'tanggal') {
        if (!preg_match('/^Tanggal (\d+) (hari|pasaran|paringkelan) (\w+), tanggal (\d+) adalah/u', $t, $m)) return bad('format tanggal', $q);
        $exp = step($CY[$m[2]], $m[3], (int)$m[4] - (int)$m[1]);
        $nn = count($CY[$m[2]]); if (abs((int)$m[4] - (int)$m[1]) > $nn * 3 + intdiv($nn, 2) || min((int)$m[1], (int)$m[4]) < 1 || max((int)$m[1], (int)$m[4]) > 31) bad('selisih tanggal di luar batas', $q);
    } elseif ($k === 'setelah' || $k === 'sebelum') {
        if (!preg_match('/^(Setelah|Sebelum) (\w+) adalah (hari|pasaran|paringkelan)/u', $t, $m)) return bad('format setelah', $q);
        $exp = step($CY[$m[3]], $m[2], $m[1] === 'Setelah' ? 1 : -1);
    } elseif ($k === 'jumlah') { preg_match('/(hari|pasaran|paringkelan) dalam/u', $t, $m); $exp = (string)count($CY[$m[1]]);
    } elseif ($k === 'nama_ke_n') { preg_match('/nama (hari|pasaran|paringkelan) ke-(\d+)/u', $t, $m); $exp = $CY[$m[1]][(int)$m[2] - 1];
    } elseif ($k === 'urutan_nama') { preg_match('/^(\w+) adalah (hari|pasaran|paringkelan) ke/u', $t, $m); $exp = (string)(array_search($m[1], $CY[$m[2]], true) + 1);
    } elseif ($k === 'weton_geser' || $k === 'selapan_geser') {
        if (!preg_match('/^Hari ini (\w+) (\w+), (\w+) hari (ke depan|lagi|ke belakang|yang lalu) adalah/u', $t, $m)) return bad('format geser', $q);
        $d = num($m[3]); $d = in_array($m[4], ['ke depan', 'lagi']) ? $d : -$d; $exp = stepW([$m[1], $m[2]], $d);
        if ($k === 'weton_geser' && abs($d) > 31) bad("selisih weton > 31 ($d)", $q);
        if ($k === 'selapan_geser') { $ad = abs($d); $a = (int)round($ad / 35); if ($a < 1 || $a > 3 || $ad === 35 * $a || abs($ad - 35 * $a) > 5) bad("selisih selapan bukan 35a±b ($d)", $q); }
    } elseif ($k === 'weton_pekan') {
        if (preg_match('/^Hari ini (\w+) (\w+), (.+) adalah \.\.\.$/u', $t, $m)) {
            $hr = $m[1]; $ph = $m[3];
            if ($ph === "$hr depannya") $w = 1; elseif ($ph === "$hr pekan lalu") $w = -1;
            elseif (preg_match('/^(\w+) pekan lagi$/u', $ph, $x)) $w = num($x[1]); elseif (preg_match('/^(\w+) pekan yang lalu$/u', $ph, $x)) $w = -num($x[1]); else return bad('frasa pekan', $q);
            $exp = stepW([$m[1], $m[2]], 7 * $w);
        } elseif (preg_match('/^Pasaran hari ini (\w+)\. (.+), pasaran pada hari yang sama adalah/u', $t, $m)) {
            $ph = mb_strtolower($m[2]); if ($ph === 'pekan depan') $w = 1; elseif ($ph === 'pekan lalu') $w = -1;
            elseif (preg_match('/^(\w+) pekan lagi$/u', $ph, $x)) $w = num($x[1]); elseif (preg_match('/^(\w+) pekan yang lalu$/u', $ph, $x)) $w = -num($x[1]); else return bad('frasa pekan 2', $q);
            $exp = step($PANCA, $m[1], 7 * $w);
        } else return bad('format weton_pekan', $q);
    } elseif ($k === 'neptu_nama') { preg_match('/^(Hari|Pasaran) (\w+) neptunya/u', $t, $m); $exp = (string)($NS[$m[2]] ?? $NP[$m[2]]);
    } elseif ($k === 'neptu_dari') { preg_match('/^(\d+) adalah neptu dari (hari|pasaran)/u', $t, $m); $T = $m[2] === 'hari' ? $NS : $NP; $exp = array_search((int)$m[1], $T, true);
    } elseif ($k === 'neptu_weton') { preg_match('/^(\w+) (\w+) neptunya/u', $t, $m); $exp = (string)($NS[$m[1]] + $NP[$m[2]]);
    } elseif ($k === 'selapan_ulang') { $exp = '35';
    } elseif ($k === 'selapan_jarak') {
        preg_match('/dari (\w+) (\w+) sampai (\w+) (\w+)\?/u', $t, $m); $exp = null; $w = [$m[1], $m[2]];
        for ($d = 1; $d <= 35; $d++) { $w = [step($SAPTA, $w[0], 1), step($PANCA, $w[1], 1)]; if ($w === [$m[3], $m[4]]) { $exp = (string)$d; break; } }
    } elseif ($k === 'kali') { preg_match('/^(\d+) × (\d+) = \.\.\.$/u', $t, $m); $exp = 0; for ($i = 0; $i < (int)$m[2]; $i++) $exp += (int)$m[1];
    } elseif ($k === 'kelipatan') {
        preg_match('/^Kelipatan (\d+) terdekat dari (\d+) adalah/u', $t, $m); [$nn, $x] = [(int)$m[1], (int)$m[2]]; $best = null; $bd = 99; $tie = false;
        for ($v = $nn; $v <= $nn * 8; $v += $nn) { $dd = abs($v - $x); if ($dd < $bd) { $bd = $dd; $best = $v; $tie = false; } elseif ($dd === $bd) $tie = true; }
        if ($tie) bad('kelipatan terdekat seri', $q); $exp = $best;
    } elseif ($k === 'bagi') {
        preg_match('/^(\d+) dibagi (\d+), hasilnya/u', $t, $m); $x = (int)$m[1]; $nn = (int)$m[2]; $h = 0; while ($x >= $nn) { $x -= $nn; $h++; } $exp = "$h sisa $x";
    } elseif ($k === 'bagi_sisa') {
        preg_match('/^Sisa pembagian (\d+) : (\d+) adalah/u', $t, $m); $x = (int)$m[1]; $nn = (int)$m[2]; while ($x >= $nn) $x -= $nn; $exp = $x;
    } elseif ($k === 'mod') {
        preg_match('/^(\d+) mod (\d+) = \.\.\.$/u', $t, $m); $x = (int)$m[1]; $nn = (int)$m[2]; $x0 = $x; while ($x >= $nn) $x -= $nn; $exp = $x;
        if (!in_array($nn, [5, 6, 7]) || $x0 < $nn || $x0 > $nn * 4 + intdiv($nn, 2)) bad("x di luar bentuk n·a±b ($x0 mod $nn)", $q);
        foreach ($q['opts'] as $o) if ((int)$o < 0 || (int)$o >= $nn || (string)(int)$o !== (string)$o) bad('opsi mod di luar 0..n-1', $q);
    } elseif ($q['t'] === 'match') {
        $L = array_column($q['left'], 'text', 'id'); $R = array_column($q['right'], 'text', 'id');
        foreach ($R as $id => $prompt) {
            $ans = $L[$id];
            if ($k === 'match_setelah') { $all = in_array($prompt, $SAPTA) ? $SAPTA : (in_array($prompt, $PANCA) ? $PANCA : $SAD); if ($ans !== step($all, $prompt, 1)) bad('match_setelah salah', $q); }
            elseif ($k === 'match_urutan') { $all = in_array($prompt, $SAPTA) ? $SAPTA : (in_array($prompt, $PANCA) ? $PANCA : $SAD); if ((int)$ans !== array_search($prompt, $all, true) + 1) bad('match_urutan salah', $q); }
            elseif ($k === 'match_neptu') { if ((int)$ans !== ($NS[$prompt] ?? $NP[$prompt])) bad('match_neptu salah', $q); }
            elseif ($k === 'match_neptu_weton') { [$h, $p] = explode(' ', $prompt); if ((int)$ans !== $NS[$h] + $NP[$p]) bad('match_neptu_weton salah', $q); }
            elseif ($k === 'match_kali') { preg_match('/^(\d+) × (\d+)$/u', $prompt, $m); if ((int)$ans !== (int)$m[1] * (int)$m[2]) bad('match_kali salah', $q); }
            elseif ($k === 'match_mod') { preg_match('/^(\d+) mod (\d+)$/u', $prompt, $m); $x = (int)$m[1]; while ($x >= (int)$m[2]) $x -= (int)$m[2]; if ((int)$ans !== $x) bad('match_mod salah', $q); }
            elseif ($k === 'match_pekan') { [$h, $p] = explode(' ', $prompt); if ($ans !== stepW([$h, $p], 7)) bad('match_pekan salah', $q); }
        }
        return;
    } else return bad("kode tidak diperiksa: $k", $q);
    if ((string)$exp !== $q['ans']) bad("jawaban salah: seharusnya $exp", $q);
    if (!str_contains($q['full'], (string)$exp) && $k !== 'selapan_ulang' && $k !== 'jumlah' && $k !== 'selapan_jarak' && $k !== 'kali' && $k !== 'kelipatan') bad('penjelasan tidak memuat jawaban', $q);
}

// 1) tiap unit x level x kode
foreach (pwUnits() as $u => $m) for ($lv = 1; $lv <= $m['levels']; $lv++) {
    foreach (pwGenQuestions($u, $lv, 15) as $q) { check($q); $count++; $kinds[$q['kind']] = ($kinds[$q['kind']] ?? 0) + 1; }
}
// 2) banyak soal acak per slot (tiap level, tiap unit)
foreach (pwUnits() as $u => $m) for ($lv = 1; $lv <= $m['levels']; $lv++) for ($i = 0; $i < $N / 10; $i++) foreach (pwGenQuestions($u, $lv, 10) as $q) { check($q); $count++; $kinds[$q['kind']] = ($kinds[$q['kind']] ?? 0) + 1; }
// 3) keunikan dalam sesi: tidak ada soal kembar bila ruang soalnya cukup
foreach ([101, 102, 103, 104, 105, 106] as $u) for ($lv = 1; $lv <= pwUnitMeta($u)['levels']; $lv++) for ($i = 0; $i < 20; $i++) {
    $qs = pwGenQuestions($u, $lv, $lv === pwUnitMeta($u)['levels'] ? 15 : 10); $sig = array_map(fn($q) => $q['kind'] . '|' . $q['title'] . '|' . json_encode($q['t'] === 'match' ? array_column($q['right'], 'text') : $q['ans'], JSON_UNESCAPED_UNICODE), $qs);
    sort($sig); if (count(array_unique($sig)) < count($sig)) { $d = count($sig) - count(array_unique($sig)); if (!($u === 105 && false)) bad("soal kembar ($d) di unit $u level $lv", $qs[0]); }
}
// 4) tes lompat
for ($i = 0; $i < 30; $i++) { $qs = pwJumpQuestions([101, 102, 103]); if (count($qs) !== 25) bad('jumlah soal lompat ' . count($qs), []); foreach ($qs as $q) check($q); }
ksort($kinds); echo "Soal diperiksa: $count\n"; foreach ($kinds as $k => $c) echo sprintf("  %-20s %d\n", $k, $c);
echo $err ? "\nGAGAL: $err masalah\n" : "\nLULUS: semua pemeriksaan berhasil\n"; exit($err ? 1 : 0);
