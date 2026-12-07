<?php
// Pembuat soal Morse (Section 1: huruf; Section 2: angka dan tanda baca). Tipe soal platform: 'choice' (dengan 'audio' / 'optAudio'), 'match', dan 'type' (ketik jawaban).
// Setiap pembuat mengembalikan [soal, kunciKeunikan]. Soal bersuara membawa JADWAL bunyi ([[mulai_ms, durasi_ms], ...]), bukan teks jawabannya.
// Aturan: tepat satu jawaban benar, opsi saling berbeda, simbol soal hanya dari yang sudah dipelajari, dan 'full' memuat ejaan serta pola.

function mrShuffle(array $a): array { shuffle($a); return $a; }
function mrPick(array $a) { return $a[array_rand($a)]; }

// ---------- pembangun soal ----------
function mrChoiceQ(string $kind, string $title, string $ans, array $opts, string $full, array $extra = []): array {
    return array_merge(['t' => 'choice', 'mode' => 'num', 'ltr' => true, 'kind' => $kind, 'title' => $title, 'show' => '', 'opts' => $opts, 'ans' => $ans, 'full' => $full], $extra);   // $extra menimpa (mis. 'show')
}
function mrTypeQ(string $kind, string $title, string $ans, string $full, array $audio): array {
    return ['t' => 'type', 'ltr' => true, 'kind' => $kind, 'title' => $title, 'ans' => $ans, 'full' => $full, 'audio' => $audio];
}
function mrMatchQ(string $kind, string $title, array $pairs, string $full): array {   // $pairs: [[prompt, jawaban], ...]
    $L = $R = [];
    foreach ($pairs as $i => [$p, $a]) { $L[] = ['id' => $i, 'text' => (string)$a]; $R[] = ['id' => $i, 'text' => (string)$p]; }
    shuffle($L); shuffle($R);
    return ['t' => 'match', 'rmode' => 'num', 'ltr' => true, 'kind' => $kind, 'title' => $title, 'left' => $L, 'right' => $R, 'full' => $full];
}
function mrSpell(string $text): string {   // "TEA" -> "T −  E ·  A ·−"
    $o = []; foreach (preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) as $ch) { if (trim($ch) !== '') $o[] = $ch . ' ' . mrDots(mrPat($ch)); } return implode('  ·  ', $o);
}
function mrChars(string $s): array { return preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY); }

// Pilih simbol: dari $prefer dengan peluang tertentu, selebihnya dari $pool.
function mrPickLetter(array $pool, array $prefer, float $p = 0.65): string { return ($prefer && mt_rand(0, 99) < $p * 100) ? mrPick($prefer) : mrPick($pool); }
function mrSample(array $pool, array $prefer, int $len): array {   // kelompok simbol: tanpa kembar bersebelahan, memuat simbol baru bila ada
    $o = [];
    for ($i = 0; $i < $len; $i++) { for ($t = 0; $t < 8; $t++) { $x = mrPickLetter($pool, $prefer, 0.5); if (!$o || end($o) !== $x || count($pool) < 2) break; } $o[] = $x; }
    if ($prefer && !array_intersect($o, $prefer)) $o[array_rand($o)] = mrPick($prefer);
    return $o;
}
function mrTitleNoun(array $p): string { return $p['noun'] ?? 'huruf'; }   // 'huruf' | 'angka' | 'tanda' | 'huruf dan angka' | ''(campuran)

// ---------- jenis soal: simbol tunggal dan kelompok ----------
function mrGenDengar(array $p): array {   // bunyi satu simbol -> pilih simbolnya
    $a = mrPickLetter($p['pool'], $p['new']); $opts = mrShuffle(array_merge([$a], mrNear($a, $p['dist'], 3))); $n = mrTitleNoun($p);
    $q = mrChoiceQ('dengar', 'Dengarkan, lalu pilih ' . ($n ? "$n " : '') . 'yang kamu dengar:', $a, $opts, ucfirst(mrNoun($a)) . ' ' . mrLetterInfo($a) . '.', ['audio' => mrAudio($a, $p['u'], $p['lv'])]);
    return [$q, "d|$a"];
}
function mrGenRitme(array $p): array {   // simbol ditampilkan -> pilih bunyi yang benar (3 tombol bunyi)
    $a = mrPickLetter($p['pool'], $p['new']); $L = mrShuffle(array_merge([$a], mrNear($a, $p['dist'], 2))); $i = array_search($a, $L, true);
    $opts = ['Bunyi 1', 'Bunyi 2', 'Bunyi 3'];
    $q = mrChoiceQ('ritme', 'Mana bunyi ' . mrNoun($a) . " $a? Ketuk untuk mendengar.", $opts[$i], $opts, ucfirst(mrNoun($a)) . ' ' . mrLetterInfo($a) . '. Yang benar: ' . $opts[$i] . '.',
        ['show' => $a, 'optAudio' => array_map(fn($x) => mrAudio($x, $p['u'], $p['lv']), $L)]);
    return [$q, "r|$a|" . implode('', $L)];
}
function mrGenPasang(array $p): array {   // simbol <-> lafal ritme ("di-dah")
    $k = min(4, count($p['pool'])); $S = array_slice(mrShuffle($p['pool']), 0, $k);
    if ($p['new'] && !array_intersect($S, $p['new'])) $S[0] = mrPick($p['new']);
    $S = array_values(array_unique($S)); sort($S);
    $pairs = array_map(fn($x) => [$x, mrDi(mrPat($x))], $S); $n = mrTitleNoun($p);
    return [mrMatchQ('pasang', 'Cocokkan ' . ($n ?: 'simbol') . ' dengan ritmenya:', $pairs, implode('; ', array_map(fn($x) => mrLetterInfo($x), $S)) . '.'), 'p|' . implode('', $S)];
}
function mrGenGrup(array $p): array {   // bunyi beberapa simbol -> pilih urutan yang benar
    $len = random_int($p['len'][0], $p['len'][1]); $L = mrSample($p['pool'], $p['new'], $len); $ans = implode(' ', $L); $opts = [$ans]; $n = mrTitleNoun($p);
    for ($t = 0; $t < 60 && count($opts) < 4; $t++) {
        $M = $L; $i = array_rand($M); $nr = mrNear($M[$i], $p['dist'], 2); if (!$nr) continue; $M[$i] = mrPick($nr); $s = implode(' ', $M); if (!in_array($s, $opts, true)) $opts[] = $s;
    }
    shuffle($opts); $txt = implode('', $L);
    return [mrChoiceQ('grup', 'Dengarkan kelompok ' . ($n ?: 'simbol') . ' ini, lalu pilih urutan yang benar:', $ans, $opts, 'Urutannya: ' . $ans . '  —  ejaan: ' . mrSpell($txt), ['audio' => mrAudio($txt, $p['u'], $p['lv'])]), "g|$txt"];
}
function mrGenSalin(array $p, bool $word = false): array {   // bunyi -> ketik (kelompok simbol atau kata)
    if ($word) { $W = mrWordsFor(mrLettersOnly($p['all'])); if (!$W) return mrGenSalin($p, false); $txt = mrPick($W); }
    else { $len = random_int($p['len'][0], $p['len'][1]); $txt = implode('', mrSample($p['pool'], $p['new'], $len)); }
    $n = mrTitleNoun($p); $title = $word ? 'Dengarkan kata ini, lalu ketik kata yang kamu dengar:' : 'Dengarkan kelompok ' . ($n ?: 'simbol') . ' ini, lalu ketik (tanpa spasi):';
    return [mrTypeQ($word ? 'kata' : 'salin', $title, $txt, ($word ? 'Katanya: ' : 'Isinya: ') . $txt . '  —  ejaan: ' . mrSpell($txt), mrAudio($txt, $p['u'], $p['lv'])), ($word ? 'k|' : 's|') . $txt];
}

// ---------- angka dalam bentuk nyata: jam, tanggal, nomor telepon ----------
function mrFmtValid(string $fmt, string $d): bool {
    if (!ctype_digit($d)) return false;
    return match ($fmt) {
        'jam' => strlen($d) === 4 && (int)substr($d, 0, 2) <= 23 && (int)substr($d, 2, 2) <= 59,
        'tanggal' => strlen($d) === 6 && ($m = (int)substr($d, 2, 2)) >= 1 && $m <= 12 && ($dd = (int)substr($d, 0, 2)) >= 1 && $dd <= [31, 29, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31][$m - 1],
        'telp' => strlen($d) >= 6 && strlen($d) <= 8,
    };
}
function mrFmtRand(string $fmt): string {
    do {
        $d = match ($fmt) {
            'jam' => sprintf('%02d%02d', random_int(0, 23), random_int(0, 59)),
            'tanggal' => sprintf('%02d%02d%02d', random_int(1, 31), random_int(1, 12), random_int(0, 99)),
            'telp' => implode('', array_map(fn() => random_int(0, 9), range(1, random_int(6, 8)))),
        };
    } while (!mrFmtValid($fmt, $d)); return $d;
}
function mrFmtShow(string $fmt, string $d): string {   // bentuk tampilan (untuk pilihan dan penjelasan)
    return match ($fmt) { 'jam' => substr($d, 0, 2) . '.' . substr($d, 2, 2), 'tanggal' => substr($d, 0, 2) . '-' . substr($d, 2, 2) . '-' . substr($d, 4, 2), 'telp' => trim(chunk_split($d, 4, '-'), '-') };
}
function mrFmtLabel(string $fmt): array { return ['jam' => ['jam ini', 'Jam', 'ketik empat angka jamnya (misalnya 1432), tanpa titik'], 'tanggal' => ['tanggal ini (hari, bulan, tahun)', 'Tanggal', 'ketik enam angkanya (misalnya 071226), tanpa tanda'], 'telp' => ['nomor telepon ini', 'Nomor', 'ketik angkanya saja, tanpa tanda'] ][$fmt]; }
function mrGenFormat(array $p, string $fmt, bool $type): array {
    $d = mrFmtRand($fmt); [$what, $cap, $how] = mrFmtLabel($fmt); $show = mrFmtShow($fmt, $d); $au = mrAudio($d, $p['u'], $p['lv']);
    $full = "$cap $show (ejaan: " . implode(' ', mrChars($d)) . '). ' . mrSpell($d);
    if ($type) return [mrTypeQ($fmt . 'k', "Dengarkan $what, lalu $how:", $d, $full, $au), "f|$fmt|t|$d"];
    $opts = [$show]; $digits = array_map('strval', range(0, 9));
    for ($t = 0; $t < 80 && count($opts) < 4; $t++) {
        $M = mrChars($d); $i = array_rand($M); $M[$i] = mrPick(mrNear($M[$i], $digits, 2)); $s = implode('', $M); if (!mrFmtValid($fmt, $s)) continue; $s = mrFmtShow($fmt, $s); if (!in_array($s, $opts, true)) $opts[] = $s;
    }
    shuffle($opts); return [mrChoiceQ($fmt, "Dengarkan $what, lalu pilih yang benar:", $show, $opts, $full, ['audio' => $au]), "f|$fmt|c|$d"];
}

// ---------- kata dengan tanda baca ----------
function mrGenTanda(array $p, int $parts): array {   // $parts 1: KATA? ; 2: KATA, KATA. atau KATA/KATA? atau KATA=KATA.
    $W = mrWordsFor(mrLettersOnly($p['all']), 2, 5); $P = mrPunctOnly($p['all']); if (!$W || !$P) return mrGenSalin($p);
    $end = array_values(array_intersect($P, ['.', '?'])) ?: $P; $mid = array_values(array_intersect($P, [',', '/', '='])) ?: $P;
    if ($parts === 1) $txt = mrPick($W) . mrPick($P);
    else { $a = mrPick($W); $b = mrPick($W); $m = mrPick($mid); $txt = $a . $m . ($m === ',' ? ' ' : '') . $b . mrPick($end); }
    return [mrTypeQ('tanda', 'Dengarkan, lalu ketik (termasuk tanda bacanya):', $txt, 'Isinya: ' . $txt . '  —  ejaan: ' . mrSpell($txt), mrAudio($txt, $p['u'], $p['lv'])), "t|$txt"];
}

// ---------- rencana per level ----------
function mrS(string $code, array $p = [], int $w = 1): array { return ['code' => $code, 'p' => $p, 'w' => $w]; }
function mrPlan(int $unit, int $lv): array {   // daftar "slot" berbobot (slot berbobot besar lebih sering muncul)
    $m = mrUnitMeta($unit); $k = $m['kind']; $base = ['u' => $unit, 'lv' => $lv]; $out = [];
    if ($k === 'ulasan') {
        $A = mrLearned([1 => 103, 2 => 105][$lv] ?? 107); $b = $base + ['pool' => $A, 'dist' => $A, 'new' => [], 'all' => $A, 'noun' => 'huruf']; $len = $lv >= 3 ? [3, 5] : [2, 4];
        $S = [mrS('dengar', $b, 3), mrS('ritme', $b, 1), mrS('pasang', $b, 1), mrS('grup', $b + ['len' => $len], 2), mrS('salin', $b + ['len' => $len], 3), mrS('kata', $b, 1)];
    } elseif ($k === 'huruf') {
        $N = mrNewLetters($unit); $A = mrLearned($unit); $O = mrOldLetters($unit);
        $b = $base + ['pool' => $A, 'dist' => $A, 'new' => $N, 'all' => $A, 'noun' => 'huruf']; $bn = ['pool' => $N, 'dist' => $O ? $A : $N] + $b;   // 'bn': jawaban hanya dari simbol baru
        $S = match ($lv) {
            1 => [mrS('dengar', $bn, 4)],
            2 => [mrS('ritme', $bn, 3), mrS('pasang', $b, 2), mrS('dengar', $bn, 1)],
            3 => [mrS('dengar', $b, 4), mrS('ritme', $b, 1)],
            4 => [mrS('grup', $b + ['len' => [2, 3]], 2), mrS('salin', $b + ['len' => [2, 3]], 2), mrS('dengar', $b, 1)],
            5 => [mrS('grup', $b + ['len' => [3, 5]], 1), mrS('salin', $b + ['len' => [3, 5]], 2), mrS('kata', $b, 1)],
            default => [mrS('dengar', $b, 2), mrS('ritme', $b, 1), mrS('pasang', $b, 1), mrS('grup', $b + ['len' => [2, 5]], 2), mrS('salin', $b + ['len' => [2, 5]], 2), mrS('kata', $b, 1)],
        };
    } elseif ($k === 'angka') {
        $N = mrNewLetters($unit); $D = mrDigitsOnly(mrLearned($unit)); $mix = array_merge($D, mrLettersOnly(mrLearned($unit)));
        $b = $base + ['pool' => $D, 'dist' => $D, 'new' => $N, 'all' => $mix, 'noun' => 'angka']; $bn = ['pool' => $N, 'dist' => $D] + $b; $bm = ['pool' => $mix, 'noun' => 'huruf dan angka'] + $b;
        $S = match ($lv) {
            1 => [mrS('dengar', $bn, 4)],
            2 => [mrS('ritme', $bn, 3), mrS('pasang', $b, 2), mrS('dengar', $bn, 1)],
            3 => [mrS('dengar', $b, 4), mrS('ritme', $b, 1)],
            4 => [mrS('grup', $b + ['len' => [2, 3]], 2), mrS('salin', $b + ['len' => [2, 3]], 2), mrS('dengar', $b, 1)],
            5 => [mrS('grup', $b + ['len' => [3, 5]], 1), mrS('salin', $b + ['len' => [3, 5]], 2), mrS('salin', $bm + ['len' => [3, 5]], 1)],
            default => [mrS('dengar', $b, 2), mrS('ritme', $b, 1), mrS('pasang', $b, 1), mrS('grup', $b + ['len' => [2, 5]], 2), mrS('salin', $b + ['len' => [2, 5]], 2), mrS('salin', $bm + ['len' => [3, 5]], 1)],
        };
    } elseif ($k === 'jamtel') {
        $D = mrDigitsOnly(mrLearned($unit)); $b = $base + ['pool' => $D, 'dist' => $D, 'new' => [], 'all' => mrLearned($unit), 'noun' => 'angka', 'len' => [4, 6]];
        $f = fn(string $fmt, bool $t, int $w = 1) => mrS("f:$fmt:" . ($t ? 't' : 'c'), $b, $w);
        $S = match ($lv) {
            1 => [$f('jam', false, 3), $f('jam', true, 2)],
            2 => [$f('tanggal', false, 3), $f('tanggal', true, 2)],
            3 => [$f('telp', false, 2), $f('telp', true, 3)],
            4 => [$f('jam', false), $f('jam', true), $f('tanggal', false), $f('tanggal', true), $f('telp', false), $f('telp', true)],
            5 => [$f('jam', true), $f('tanggal', true), $f('telp', true), $f('telp', false), mrS('salin', $b, 2)],
            default => [$f('jam', false), $f('jam', true), $f('tanggal', false), $f('tanggal', true), $f('telp', false), $f('telp', true), mrS('salin', $b, 1), mrS('dengar', $b, 1)],
        };
    } elseif ($k === 'tanda') {
        $N = mrNewLetters($unit); $A = mrLearned($unit); $P = mrPunctOnly($A); $b = $base + ['pool' => $P, 'dist' => $P, 'new' => $N, 'all' => $A, 'noun' => 'tanda']; $bn = ['pool' => $N] + $b;
        $S = match ($lv) {
            1 => [mrS('dengar', $bn, 4)],
            2 => [mrS('ritme', $bn, 3), mrS('pasang', $b, 2), mrS('dengar', $bn, 1)],
            3 => [mrS('dengar', $b, 4), mrS('ritme', $b, 1)],
            4 => [mrS('tanda1', $b, 3), mrS('dengar', $b, 1)],
            5 => [mrS('tanda2', $b, 3), mrS('tanda1', $b, 1)],
            default => [mrS('dengar', $b, 2), mrS('ritme', $b, 1), mrS('pasang', $b, 1), mrS('tanda1', $b, 2), mrS('tanda2', $b, 2)],
        };
    } else {   // ulasan2: angka, tanda, dan huruf bercampur
        $Dg = mrDigitsOnly(mrLearned($unit)); $Pn = mrPunctOnly(mrLearned($unit)); $Lt = mrLettersOnly(mrLearned($unit)); $dp = array_merge($Dg, $Pn); $all = array_merge($Lt, $Dg, $Pn);
        $bd = $base + ['pool' => $Dg, 'dist' => $Dg, 'new' => [], 'all' => $all, 'noun' => 'angka', 'len' => [3, 5]]; $bp = ['pool' => $dp, 'dist' => $dp, 'noun' => 'simbol'] + $bd; $ba = ['pool' => array_merge($Lt, $Dg), 'dist' => array_merge($Lt, $Dg), 'noun' => 'huruf dan angka'] + $bd;
        $f = fn(string $fmt, bool $t, int $w = 1) => mrS("f:$fmt:" . ($t ? 't' : 'c'), $bd, $w);
        $S = match ($lv) {
            1 => [mrS('dengar', $bd, 3), mrS('grup', $bd, 2), mrS('salin', $bd, 3), mrS('ritme', $bd, 1), mrS('pasang', $bd, 1)],
            2 => [mrS('dengar', $bp, 3), mrS('salin', $bp, 2), mrS('tanda1', $bd, 2), mrS('pasang', $bp, 1), mrS('ritme', $bp, 1)],
            3 => [$f('jam', false), $f('jam', true), $f('tanggal', false), $f('tanggal', true), $f('telp', false), $f('telp', true), mrS('tanda2', $bd, 2)],
            default => [mrS('dengar', $ba, 2), mrS('salin', $ba, 2), mrS('tanda2', $bd, 1), $f('jam', true), $f('tanggal', true), $f('telp', true), mrS('grup', $ba, 1)],
        };
    }
    foreach ($S as $s) for ($i = 0; $i < $s['w']; $i++) $out[] = $s;
    return $out;
}
function mrSlotQuestion(array $s): array {
    $p = $s['p']; $c = $s['code'];
    if (str_starts_with($c, 'f:')) { [, $fmt, $t] = explode(':', $c); return mrGenFormat($p, $fmt, $t === 't'); }
    return match ($c) {
        'dengar' => mrGenDengar($p), 'ritme' => mrGenRitme($p), 'pasang' => mrGenPasang($p), 'grup' => mrGenGrup($p), 'salin' => mrGenSalin($p), 'kata' => mrGenSalin($p, true),
        'tanda1' => mrGenTanda($p, 1), 'tanda2' => mrGenTanda($p, 2),
    };
}
function mrLimitPlays(array $Q, int $max = 3): array {   // ujian dan tes lompat: bunyi utama boleh diputar paling banyak $max kali (putaran pertama + 2 ulang)
    foreach ($Q as &$q) if (isset($q['audio'])) $q['audio']['max'] = $max; unset($q); return $Q;
}
function mrGenQuestions(int $unit, int $level, int $n): array {
    $slots = mrPlan($unit, $level); $out = []; $seen = [];
    for ($t = 0; $t < $n * 80 && count($out) < $n; $t++) { [$q, $key] = mrSlotQuestion(mrPick($slots)); if (isset($seen[$key])) continue; $seen[$key] = 1; $out[] = $q; }
    while (count($out) < $n) $out[] = mrSlotQuestion(mrPick($slots))[0];   // cadangan: bila ruang soal unik habis (mis. unit 101 level 1 hanya punya 4 huruf)
    return $n >= 15 ? mrLimitPlays($out) : $out;
}
function mrJumpQuestions(array $units): array {   // 25 soal dibagi rata dari unit yang dilewati, dari setengah level teratas
    $out = []; $seen = []; $i = 0;
    for ($t = 0; $t < 25 * 80 && count($out) < 25; $t++) {
        $u = $units[$i++ % count($units)]; $m = mrUnitMeta($u); $lv = random_int((int)ceil($m['levels'] / 2), $m['levels']);
        [$q, $key] = mrSlotQuestion(mrPick(mrPlan($u, $lv))); if (isset($seen["$u|$key"])) continue; $seen["$u|$key"] = 1; $out[] = $q;
    }
    shuffle($out); return mrLimitPlays($out);
}
