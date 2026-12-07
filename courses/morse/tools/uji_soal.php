<?php
// Uji otomatis pembuat soal Morse: php courses/morse/tools/uji_soal.php [jumlahPerLevel=40]
// Jawaban diperiksa ulang dengan cara berbeda dari generator: bunyi (jadwal) diterjemahkan balik oleh dekoder bebas memakai tabel ITU yang diketik ulang di sini.
require dirname(__DIR__, 3) . '/src/bootstrap.php'; courseLoad(courseGet('morse'));
$N = (int)($argv[1] ?? 40); $err = 0; $count = 0; $kinds = [];
$REF = ['A' => '.-', 'B' => '-...', 'C' => '-.-.', 'D' => '-..', 'E' => '.', 'F' => '..-.', 'G' => '--.', 'H' => '....', 'I' => '..', 'J' => '.---', 'K' => '-.-', 'L' => '.-..', 'M' => '--', 'N' => '-.', 'O' => '---', 'P' => '.--.', 'Q' => '--.-', 'R' => '.-.', 'S' => '...', 'T' => '-', 'U' => '..-', 'V' => '...-', 'W' => '.--', 'X' => '-..-', 'Y' => '-.--', 'Z' => '--..',
        '1' => '.----', '2' => '..---', '3' => '...--', '4' => '....-', '5' => '.....', '6' => '-....', '7' => '--...', '8' => '---..', '9' => '----.', '0' => '-----'];
$INV = array_flip($REF);
$UNITS = [101 => 'ETAN', 102 => 'MIOR', 103 => 'SUDK', 104 => 'GWHL', 105 => 'FBPV', 106 => 'CJQ', 107 => 'XYZ'];
function bad($m, $q = null) { global $err; $err++; if ($err <= 15) echo "GAGAL: $m\n" . ($q ? '  ' . json_encode($q, JSON_UNESCAPED_UNICODE) . "\n" : ''); }
function learned(int $u): string { global $UNITS; $o = ''; foreach ($UNITS as $k => $l) if ($k <= $u) $o .= $l; return $o; }
function decode(array $a, float $unit = 1200 / 18): string {   // jadwal -> teks: tekan < 2 satuan = di; jeda >= 2 satuan memisahkan huruf; jeda >= 5 satuan memisahkan kata (pada jeda yang dilebarkan, ambang tetap relatif ke satuan huruf)
    global $INV; $out = ''; $cur = ''; $prevEnd = null;
    foreach ($a['ev'] as [$s, $d]) {
        if ($prevEnd !== null) { $gap = $s - $prevEnd; if ($gap >= 2 * $unit) { $out .= $INV[$cur] ?? '?'; $cur = ''; if ($gap >= 5 * $unit * 1.0 && $gap > 6 * $unit * 4) $out .= ' '; } }
        $cur .= $d >= 2 * $unit ? '-' : '.'; $prevEnd = $s + $d;
    }
    return $out . ($INV[$cur] ?? '?');
}
function wordsOf(int $u): array { return array_values(array_filter(mrWords(), fn($w) => strspn($w, learned($u)) === strlen($w))); }

// ---- tabel pola dan lafal ----
foreach ($REF as $ch => $p) if (mrPat($ch) !== $p) bad("pola $ch");
foreach (['A' => 'di-dah', 'B' => 'dah-di-di-dit', 'E' => 'dit', 'T' => 'dah', 'S' => 'di-di-dit', 'O' => 'dah-dah-dah', 'R' => 'di-dah-dit'] as $ch => $di) if (mrDi($REF[$ch]) !== $di) bad("lafal $ch: " . mrDi($REF[$ch]));
$all = ''; foreach ($UNITS as $l) $all .= $l; if (count_chars($all, 3) !== 'ABCDEFGHIJKLMNOPQRSTUVWXYZ' && strlen($all) !== 26) bad('26 huruf tepat sekali'); if (count(array_unique(str_split($all))) !== 26) bad('huruf unit berulang');
foreach ($UNITS as $u => $l) if (implode('', mrNewLetters($u)) !== $l) bad("huruf unit $u");
// ---- jadwal: kecepatan efektif sesuai Farnsworth ----
foreach ([5, 7, 9, 11, 18] as $s) {
    $a = mrSchedule('PARIS PARIS', 18, $s); $words = (1200 / 18) * 31; $dur = $a['ev'][14][0] - $a['ev'][0][0];
    if (abs($dur - 60000 / $s) > 60000 / $s * 0.01) bad("kecepatan efektif $s wpm: awal kata ke-2 pada {$dur} ms, seharusnya " . round(60000 / $s));
    if (abs($a['ev'][0][1] - 1200 / 18) > 1 || $a['ev'][1][1] < 3 * 1200 / 18 - 1) bad('durasi di dan dah harus tetap pada kecepatan huruf 18 wpm');
}
$p = mrSchedule('PARIS', 18, 18); if (abs($p['total'] - 43 * 1200 / 18) > 3) bad('PARIS pada 18 wpm harus 43 satuan sebelum jeda kata: ' . $p['total']);
// ---- normalisasi jawaban ketikan ----
if (quiz_norm(' t e a ') !== 'TEA' || quiz_norm("te\na") !== 'TEA') bad('quiz_norm');

function check(array $q, int $u, int $lv, array $ctx) {
    global $REF, $UNITS; $isUl = $u === 108; $L = learned($isUl ? 107 : $u); $t = $q['t']; $k = $q['kind'];
    foreach (['title', 'full'] as $f) if (!isset($q[$f]) || trim($q[$f]) === '') bad("kosong: $f", $q);
    if (empty($q['ltr'])) bad('ltr harus true', $q);
    $allowed = $L; if ($isUl) $allowed = learned([1 => 103, 2 => 105][$lv] ?? 107);
    $inSet = fn(string $s) => strspn(str_replace(' ', '', $s), $allowed) === strlen(str_replace(' ', '', $s));
    if ($t === 'choice') {
        if (!in_array($q['ans'], $q['opts'], true)) bad('ans tidak ada di opts', $q);
        if (count($q['opts']) !== count(array_unique($q['opts']))) bad('opsi kembar', $q);
        if ($k === 'dengar') {
            if (count($q['opts']) !== 4) bad('dengar: harus 4 opsi', $q);
            if (decode($q['audio']) !== $q['ans']) bad('dengar: bunyi tidak sama dengan jawaban (' . decode($q['audio']) . ')', $q);
            foreach ($q['opts'] as $o) if (!$inSet($o)) bad("dengar: huruf $o belum dipelajari", $q);
            if (!$isUl && $lv === 1 && strpos($UNITS[$u], $q['ans']) === false) bad('dengar level 1: jawaban harus huruf baru', $q);
        } elseif ($k === 'ritme') {
            if (count($q['opts']) !== 3 || count($q['optAudio']) !== 3) bad('ritme: 3 opsi bunyi', $q);
            $show = $q['show']; $dec = array_map('decode', $q['optAudio']); $i = array_search($q['ans'], $q['opts'], true);
            if ($dec[$i] !== $show) bad("ritme: bunyi benar mengeja {$dec[$i]}, bukan $show", $q);
            if (count(array_unique($dec)) !== 3) bad('ritme: bunyi opsi kembar', $q); foreach ($dec as $d) if (!$inSet($d)) bad("ritme: huruf $d belum dipelajari", $q);
        } elseif ($k === 'grup') {
            if (count($q['opts']) !== 4) bad('grup: harus 4 opsi', $q);
            $d = implode(' ', str_split(decode($q['audio']))); if ($d !== $q['ans']) bad("grup: bunyi mengeja '$d', jawaban '{$q['ans']}'", $q);
            foreach ($q['opts'] as $o) if (!$inSet($o) || strlen(str_replace(' ', '', $o)) !== strlen(str_replace(' ', '', $q['ans']))) bad('grup: opsi tidak sah', $q);
        } else bad("jenis choice tak dikenal $k", $q);
        if (isset($q['audio']) && ($ctx['exam'] ? ($q['audio']['max'] ?? null) !== 3 : isset($q['audio']['max']))) bad('batas putar: hanya pada ujian/lompat dan bernilai 3', $q);
    } elseif ($t === 'type') {
        if (decode($q['audio']) !== $q['ans']) bad('type: bunyi tidak sama dengan jawaban (' . decode($q['audio']) . ')', $q);
        if (!$inSet($q['ans']) || $q['ans'] !== strtoupper($q['ans']) || preg_match('/\s/', $q['ans'])) bad('type: jawaban tidak sah', $q);
        if ($k === 'kata' && !in_array($q['ans'], mrWords(), true)) bad('kata: tidak ada di bank', $q);
        if (($ctx['exam'] ? ($q['audio']['max'] ?? null) !== 3 : isset($q['audio']['max']))) bad('batas putar type', $q);
    } elseif ($t === 'match') {
        $R = array_column($q['right'], 'text'); $Lc = array_column($q['left'], 'text');
        if (count($R) < 2 || count($R) > 5 || count(array_unique($R)) !== count($R) || count(array_unique($Lc)) !== count($Lc)) bad('pasang: sisi kembar atau jumlah', $q);
        $idsL = array_column($q['left'], 'id'); $idsR = array_column($q['right'], 'id'); sort($idsL); sort($idsR); if ($idsL !== $idsR) bad('pasang: id tidak sepasang', $q);
        foreach ($q['right'] as $r) { $l = null; foreach ($q['left'] as $x) if ($x['id'] === $r['id']) $l = $x; $ch = $r['text']; $di = implode('-', array_map(fn($c) => $c === '-' ? 'dah' : 'di', str_split($REF[$ch])));
            $di = preg_replace('/di$/', 'dit', $di); if ($l['text'] !== $di) bad("pasang: $ch dipasangkan dengan {$l['text']}, seharusnya $di", $q); if (!$inSet($ch)) bad("pasang: huruf $ch belum dipelajari", $q); }
    } else bad("tipe $t", $q);
}

// ---- semua unit dan level ----
foreach ([101, 102, 103, 104, 105, 106, 107, 108] as $u) { $m = mrUnitMeta($u);
    for ($lv = 1; $lv <= $m['levels']; $lv++) for ($r = 0; $r < $N; $r++) {
        $exam = $lv === $m['levels']; $n = $exam ? 15 : 10; $Q = mrGenQuestions($u, $lv, $n); $count += count($Q); if (count($Q) !== $n) bad("jumlah soal unit $u level $lv");
        foreach ($Q as $q) { check($q, $u, $lv, ['exam' => $exam]); $kinds[$q['kind']] = ($kinds[$q['kind']] ?? 0) + 1; }
        if (!$exam && $lv > 2) { $keys = array_map(fn($q) => $q['kind'] . '|' . ($q['ans'] ?? json_encode($q['left'])), $Q); if (count(array_unique($keys)) < count($keys) * 0.5 && $u > 101) bad("terlalu banyak soal kembar unit $u level $lv"); }
    }
}
// ---- kata nyata hanya memakai huruf yang sudah dipelajari ----
foreach ($UNITS as $u => $_) foreach (mrWordsFor(mrLearned($u)) as $w) if (strspn($w, learned($u)) !== strlen($w)) bad("kata $w di unit $u memakai huruf belum dipelajari");
// ---- tes lompat ----
for ($r = 0; $r < 15; $r++) { foreach ([[101, 102], [102, 103, 104], [103, 104, 105, 106]] as $us) {
    $Q = mrJumpQuestions($us); if (count($Q) !== 25) bad('tes lompat harus 25 soal'); $maxU = max($us);
    foreach ($Q as $q) { $lvq = 6; check($q, $maxU, 6, ['exam' => true]); } } }
echo "Soal diperiksa: $count; jenis: " . json_encode($kinds) . "\n";
echo $err ? "GAGAL: $err masalah\n" : "LULUS: semua soal Morse valid\n"; exit($err ? 1 : 0);
