<?php
// Uji pembuat soal Aksara Jawa (mesin abugida): memeriksa data paket dan ribuan soal terhadap tabel acuan yang ditulis ulang di sini (bukan dari paket).
// Pakai: php courses/aksarajawa/tools/uji_soal.php [ulangan=40]
require dirname(__DIR__, 3) . '/src/bootstrap.php'; courseLoad(courseGet('aksarajawa'));
$REF = ['ka' => 'ꦏ', 'ga' => 'ꦒ', 'ṅa' => 'ꦔ', 'ca' => 'ꦕ', 'ja' => 'ꦗ', 'ña' => 'ꦚ', 'ta' => 'ꦠ', 'da' => 'ꦢ', 'na' => 'ꦤ', 'ṭa' => 'ꦛ', 'ḍa' => 'ꦝ', 'ṇa' => 'ꦟ',
    'pa' => 'ꦥ', 'ba' => 'ꦧ', 'ma' => 'ꦩ', 'ya' => 'ꦪ', 'ra' => 'ꦫ', 'la' => 'ꦭ', 'wa' => 'ꦮ', 'ša' => 'ꦯ', 'ṣa' => 'ꦰ', 'sa' => 'ꦱ', 'ha' => 'ꦲ'];
$ROWS = [101 => ['ka', 'ga', 'ṅa'], 102 => ['ca', 'ja', 'ña'], 103 => ['ta', 'da', 'na'], 104 => ['ṭa', 'ḍa', 'ṇa'], 105 => ['pa', 'ba', 'ma'], 106 => ['ya', 'ra', 'la', 'wa'], 107 => ['ša', 'ṣa', 'sa', 'ha']];
$ALIAS = ['ṅa' => 'nga', 'ña' => 'nya', 'ṭa' => 'tha', 'ḍa' => 'dha'];
$bad = []; function bad(string $m, $q = null) { global $bad; $bad[] = $m . ($q ? ' :: ' . json_encode($q, JSON_UNESCAPED_UNICODE) : ''); }
$INV = array_flip($REF); $glyphs = array_values($REF);
// ----- data paket -----
$P = abPack(); if (count($P['aksara']) !== 23) bad('jumlah aksara bukan 23');
foreach ($P['aksara'] as $a) if (($REF[$a['t']] ?? null) !== $a['c']) bad("aksara {$a['t']} tidak cocok dengan acuan");
foreach ($ROWS as $u => $r) if (abUnits()[$u]['items'] !== $r) bad("isi unit $u berbeda dari acuan");
foreach ($P['mirip'] as $g) { if (count($g) < 2 || count(array_unique($g)) !== count($g)) bad('kelompok mirip tidak sah: ' . implode(',', $g)); foreach ($g as $x) if (!isset($REF[$x])) bad("kelompok mirip memuat $x tak dikenal"); }
foreach ($P['kata'] as [$lat, $aks]) {
    if (strlen($lat) % 2 || !preg_match('/^([a-z]a)+$/', $lat)) bad("kata $lat bukan rangkaian suku kata ?a"); $g = ''; foreach (str_split($lat, 2) as $s) $g .= $REF[$s] ?? '?'; if ($g !== $aks) bad("aksara kata $lat salah: $aks vs $g");
}
if (count(array_unique(array_column($P['kata'], 0))) !== count($P['kata'])) bad('kata ganda');
$learned = fn(int $u) => array_merge(...array_map(fn($x) => $ROWS[$x], array_filter(array_keys($ROWS), fn($x) => $x <= $u)));
function ketikOk(array $q, string $tr) { global $ALIAS; $acc = $q['accept'] ?? []; if ($tr !== $q['ans']) return false; foreach ($acc as $a) if (quiz_norm($a) === quiz_norm($q['ans'])) { /* bentuk terurai: sama setelah NFC */ } return true; }
function checkQ(array $q, int $u, int $lv): void {
    global $REF, $INV, $ROWS, $ALIAS, $learned; $k = $q['kind']; $m = abUnitMeta($u); $L = $m['kind'] === 'baris' ? $learned($u) : array_keys($REF);
    if (empty($q['title']) || empty($q['full'])) bad('judul atau penjelasan kosong', $q);
    if ($q['t'] === 'choice') {
        if (!in_array($q['ans'], $q['opts'], true)) bad('ans tidak ada di opts', $q); if (count(array_unique($q['opts'])) !== count($q['opts'])) bad('opsi ganda', $q); if (count($q['opts']) < 2 || count($q['opts']) > 4) bad('jumlah opsi', $q);
        if ($k === 'a2l') { if (($INV[$q['show']] ?? null) !== $q['ans']) bad('a2l: jawaban bukan bacaan aksara', $q); if (!in_array($q['ans'], $L, true)) bad('a2l: aksara di luar yang dipelajari', $q); foreach ($q['opts'] as $o) if (!isset($REF[$o])) bad('a2l: opsi bukan bacaan', $q); }
        elseif ($k === 'l2a') { if (($REF[$q['show']] ?? null) !== $q['ans']) bad('l2a: aksara salah', $q); if (!in_array($q['show'], $L, true)) bad('l2a: bacaan di luar yang dipelajari', $q); foreach ($q['opts'] as $o) if (!isset($INV[$o])) bad('l2a: opsi bukan aksara', $q); if (($q['mode'] ?? '') !== 'aks') bad('l2a: mode', $q); }
        elseif ($k === 'kata-a2l' || $k === 'kata-l2a') {
            $W = array_column(abPack()['kata'], 1, 0);
            if ($k === 'kata-a2l') { $lat = $q['ans']; if (($W[$lat] ?? null) !== $q['show']) bad('kata-a2l: aksara kata tidak cocok', $q); foreach ($q['opts'] as $o) if (!isset($W[$o])) bad('kata-a2l: opsi bukan kata', $q); }
            else { $lat = $q['show']; if (($W[$lat] ?? null) !== $q['ans']) bad('kata-l2a: aksara salah', $q); foreach ($q['opts'] as $o) if (!in_array($o, $W, true)) bad('kata-l2a: opsi bukan kata', $q); }
        } else bad("jenis choice tak dikenal $k", $q);
        if (!empty($q['cls']) && $q['cls'] !== 'big') bad('cls', $q);
    } elseif ($q['t'] === 'type') {
        if ($k === 'ketik') {
            if (($INV[$q['show']] ?? null) !== $q['ans']) bad('ketik: jawaban bukan bacaan aksara', $q); if (!in_array($q['ans'], $L, true)) bad('ketik: di luar yang dipelajari', $q);
            $acc = array_map('quiz_norm', array_merge([$q['ans']], $q['accept'] ?? []));
            if (isset($ALIAS[$q['ans']]) && !in_array(quiz_norm($ALIAS[$q['ans']]), $acc, true)) bad('ketik: alias tidak diterima', $q);
            if (!isset($ALIAS[$q['ans']]) && ($q['accept'] ?? [])) { foreach ($q['accept'] as $a) if (quiz_norm($a) !== quiz_norm(abNfd($q['ans'])) && quiz_norm($a) !== quiz_norm($q['ans'])) bad('ketik: alias tak semestinya', $q); }
            if (($q['keys'] ?? null) !== ['ṅ', 'ñ', 'ṭ', 'ḍ', 'ṇ', 'š', 'ṣ']) bad('ketik: papan huruf khusus', $q);
            if (!in_array(quiz_norm(abNfd($q['ans'])), $acc, true)) bad('ketik: bentuk terurai tidak diterima', $q);
        } elseif ($k === 'kata-ketik') { $W = array_column(abPack()['kata'], 1, 0); if (($W[$q['ans']] ?? null) !== $q['show']) bad('kata-ketik: aksara kata tidak cocok', $q); }
        else bad("jenis type tak dikenal $k", $q);
    } elseif ($q['t'] === 'match') {
        $idsL = array_column($q['left'], 'id'); $idsR = array_column($q['right'], 'id'); sort($idsL); sort($idsR); if ($idsL !== $idsR || count(array_unique($idsL)) !== count($idsL)) bad('match: id', $q);
        if (count($q['left']) < 2 || count($q['left']) > 4) bad('match: jumlah pasangan', $q); $R = array_column($q['right'], 'text', 'id');
        foreach ($q['left'] as $l) { if (($INV[$l['text']] ?? null) !== $R[$l['id']]) bad('match: pasangan salah', $q); if (!in_array($R[$l['id']], $L, true)) bad('match: di luar yang dipelajari', $q); }
    } else bad("tipe {$q['t']}", $q);
    // unit baris: soal selalu mencakup minimal satu aksara baru pada level 1 (kenali)
}
$reps = (int)($argv[1] ?? 40); $count = 0; $kinds = [];
foreach (abUnits() as $u => $m) for ($lv = 1; $lv <= $m['levels']; $lv++) for ($r = 0; $r < $reps; $r++) {
    $n = $lv === abUnitMeta($u)["exam"] ? 15 : 10; $Q = abGenQuestions($u, $lv, $n); if (count($Q) !== $n) bad("unit $u L$lv: jumlah soal " . count($Q));
    $pas = 0; foreach ($Q as $q) { checkQ($q, $u, $lv); $count++; $kinds[$q['kind']] = ($kinds[$q['kind']] ?? 0) + 1; if ($q['kind'] === 'pasang') $pas++; }
    if ($pas > 2) bad("unit $u L$lv: soal pencocokan lebih dari 2");
    if ($m['kind'] === 'baris' && $lv === 1) foreach ($Q as $q) { $new = $m['items']; $s = $q['t'] === 'match' ? array_column($q['right'], 'text') : [$q['ans'] ?? '']; /* level 1: jawaban soal tunggal selalu aksara baru */ if ($q['t'] !== 'match' && !in_array($q['kind'] === 'l2a' ? $INV[$q['ans']] : $q['ans'], $new, true)) bad("unit $u L1: soal di luar aksara baru", $q); }
}
for ($r = 0; $r < $reps; $r++) foreach ([101, 104, 107, 109] as $_) { $skip = [101, 102, 103, 104, 105, 106, 107, 108, 109]; $J = abJumpQuestions(array_slice($skip, 0, 5)); if (count($J) !== 25) bad('jump: jumlah soal ' . count($J)); foreach ($J as $q) { $uu = $q['kind']; /* validitas bentuk saja */ if (empty($q['title'])) bad('jump: soal rusak', $q); } }
echo "Soal diperiksa: $count; jenis: " . json_encode($kinds, JSON_UNESCAPED_UNICODE) . "\n";
echo $bad ? 'GAGAL: ' . count($bad) . " masalah\n" . implode("\n", array_slice(array_unique($bad), 0, 12)) . "\n" : "LULUS: semua soal Aksara valid\n"; exit($bad ? 1 : 0);
