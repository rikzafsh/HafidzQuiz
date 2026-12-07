<?php
// Pembuat soal Morse (tahap 1: huruf). Tipe soal platform: 'choice' (dengan 'audio' / 'optAudio'), 'match', dan 'type' (ketik jawaban).
// Setiap pembuat mengembalikan [soal, kunciKeunikan]. Soal bersuara membawa JADWAL bunyi ([[mulai_ms, durasi_ms], ...]), bukan teks hurufnya.
// Aturan: tepat satu jawaban benar, opsi saling berbeda, huruf soal hanya dari huruf yang sudah dipelajari, dan 'full' memuat ejaan serta pola.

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
function mrLetters(string $s): array { return preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY); }

// Pilih huruf: dari $prefer dengan peluang tertentu, selebihnya dari $pool.
function mrPickLetter(array $pool, array $prefer, float $p = 0.65): string { return ($prefer && mt_rand(0, 99) < $p * 100) ? mrPick($prefer) : mrPick($pool); }
function mrSample(array $pool, array $prefer, int $len): array {   // kelompok huruf: tanpa huruf kembar bersebelahan, memuat huruf baru bila ada
    $o = [];
    for ($i = 0; $i < $len; $i++) { for ($t = 0; $t < 8; $t++) { $x = mrPickLetter($pool, $prefer, 0.5); if (!$o || end($o) !== $x || count($pool) < 2) break; } $o[] = $x; }
    if ($prefer && !array_intersect($o, $prefer)) $o[array_rand($o)] = mrPick($prefer);
    return $o;
}

// ---------- jenis soal ----------
function mrGenDengar(array $p): array {   // bunyi satu huruf -> pilih hurufnya
    $a = mrPickLetter($p['pool'], $p['new']); $opts = mrShuffle(array_merge([$a], mrNear($a, $p['dist'], 3)));
    $q = mrChoiceQ('dengar', 'Dengarkan, lalu pilih huruf yang kamu dengar:', $a, $opts, 'Huruf ' . mrLetterInfo($a) . '.', ['audio' => mrAudio($a, $p['u'], $p['lv'])]);
    return [$q, "d|$a"];
}
function mrGenRitme(array $p): array {   // huruf ditampilkan -> pilih bunyi yang benar (3 tombol bunyi)
    $a = mrPickLetter($p['pool'], $p['new']); $L = mrShuffle(array_merge([$a], mrNear($a, $p['dist'], 2))); $i = array_search($a, $L, true);
    $opts = ['Bunyi 1', 'Bunyi 2', 'Bunyi 3'];
    $q = mrChoiceQ('ritme', "Mana bunyi huruf $a? Ketuk untuk mendengar.", $opts[$i], $opts, 'Huruf ' . mrLetterInfo($a) . '. Yang benar: ' . $opts[$i] . '.',
        ['show' => $a, 'optAudio' => array_map(fn($x) => mrAudio($x, $p['u'], $p['lv']), $L)]);
    return [$q, "r|$a|" . implode('', $L)];
}
function mrGenPasang(array $p): array {   // huruf <-> lafal ritme ("di-dah")
    $k = min(4, count($p['pool'])); $S = array_slice(mrShuffle($p['pool']), 0, $k);
    if ($p['new'] && !array_intersect($S, $p['new'])) $S[0] = mrPick($p['new']);
    $S = array_values(array_unique($S)); sort($S);
    $pairs = array_map(fn($x) => [$x, mrDi(mrPat($x))], $S);
    return [mrMatchQ('pasang', 'Cocokkan huruf dengan ritmenya:', $pairs, implode('; ', array_map(fn($x) => mrLetterInfo($x), $S)) . '.'), 'p|' . implode('', $S)];
}
function mrGenGrup(array $p): array {   // bunyi beberapa huruf -> pilih urutan yang benar
    $len = random_int($p['len'][0], $p['len'][1]); $L = mrSample($p['pool'], $p['new'], $len); $ans = implode(' ', $L); $opts = [$ans];
    for ($t = 0; $t < 60 && count($opts) < 4; $t++) {
        $M = $L; $i = array_rand($M); $n = mrNear($M[$i], $p['dist'], 2); if (!$n) continue; $M[$i] = mrPick($n); $s = implode(' ', $M); if (!in_array($s, $opts, true)) $opts[] = $s;
    }
    shuffle($opts); $txt = implode('', $L);
    return [mrChoiceQ('grup', 'Dengarkan kelompok huruf ini, lalu pilih urutan yang benar:', $ans, $opts, 'Urutannya ' . $ans . '. ' . mrSpell($txt), ['audio' => mrAudio($txt, $p['u'], $p['lv'])]), "g|$txt"];
}
function mrGenSalin(array $p, bool $word = false): array {   // bunyi -> ketik (kelompok huruf atau kata)
    if ($word) { $W = mrWordsFor($p['all']); if (!$W) return mrGenSalin($p, false); $txt = mrPick($W); }
    else { $len = random_int($p['len'][0], $p['len'][1]); $txt = implode('', mrSample($p['pool'], $p['new'], $len)); }
    $title = $word ? 'Dengarkan kata ini, lalu ketik kata yang kamu dengar:' : 'Dengarkan kelompok huruf ini, lalu ketik hurufnya (tanpa spasi):';
    return [mrTypeQ($word ? 'kata' : 'salin', $title, $txt, ($word ? 'Katanya ' : 'Hurufnya ') . $txt . '. ' . mrSpell($txt), mrAudio($txt, $p['u'], $p['lv'])), ($word ? 'k|' : 's|') . $txt];
}

// ---------- rencana per level ----------
function mrS(string $code, array $p = [], int $w = 1): array { return ['code' => $code, 'p' => $p, 'w' => $w]; }
function mrPlan(int $unit, int $lv): array {   // daftar "slot" berbobot (slot berbobot besar lebih sering muncul)
    $m = mrUnitMeta($unit); $base = ['u' => $unit, 'lv' => $lv]; $out = [];
    if ($m['kind'] === 'ulasan') {
        $A = mrLearned([1 => 103, 2 => 105][$lv] ?? 107); $b = $base + ['pool' => $A, 'dist' => $A, 'new' => [], 'all' => $A];
        $len = $lv >= 3 ? [3, 5] : [2, 4];
        $S = [mrS('dengar', $b, 3), mrS('ritme', $b, 1), mrS('pasang', $b, 1), mrS('grup', $b + ['len' => $len], 2), mrS('salin', $b + ['len' => $len], 3), mrS('kata', $b, 1)];
    } else {
        $N = mrNewLetters($unit); $A = mrLearned($unit); $O = mrOldLetters($unit);
        $b = $base + ['pool' => $A, 'dist' => $A, 'new' => $N, 'all' => $A]; $bn = ['pool' => $N, 'dist' => $O ? $A : $N] + $b;   // 'bn': jawaban hanya dari huruf baru
        $S = match ($lv) {
            1 => [mrS('dengar', $bn, 4)],
            2 => [mrS('ritme', $bn, 3), mrS('pasang', $b, 2), mrS('dengar', $bn, 1)],
            3 => [mrS('dengar', $b, 4), mrS('ritme', $b, 1)],
            4 => [mrS('grup', $b + ['len' => [2, 3]], 2), mrS('salin', $b + ['len' => [2, 3]], 2), mrS('dengar', $b, 1)],
            5 => [mrS('grup', $b + ['len' => [3, 5]], 1), mrS('salin', $b + ['len' => [3, 5]], 2), mrS('kata', $b, 1)],
            default => [mrS('dengar', $b, 2), mrS('ritme', $b, 1), mrS('pasang', $b, 1), mrS('grup', $b + ['len' => [2, 5]], 2), mrS('salin', $b + ['len' => [2, 5]], 2), mrS('kata', $b, 1)],
        };
    }
    foreach ($S as $s) for ($i = 0; $i < $s['w']; $i++) $out[] = $s;
    return $out;
}
function mrSlotQuestion(array $s): array {
    $p = $s['p'];
    return match ($s['code']) {
        'dengar' => mrGenDengar($p), 'ritme' => mrGenRitme($p), 'pasang' => mrGenPasang($p), 'grup' => mrGenGrup($p), 'salin' => mrGenSalin($p), 'kata' => mrGenSalin($p, true),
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
