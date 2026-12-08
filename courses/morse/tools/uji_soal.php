<?php
// Uji otomatis pembuat soal Morse: php courses/morse/tools/uji_soal.php [jumlahPerLevel=40]
// Jawaban diperiksa ulang dengan cara berbeda dari generator: bunyi (jadwal) diterjemahkan balik oleh dekoder bebas memakai tabel ITU yang diketik ulang di sini.
require dirname(__DIR__, 3) . '/src/bootstrap.php'; courseLoad(courseGet('morse'));
$N = (int)($argv[1] ?? 40); $err = 0; $count = 0; $kinds = [];
$REF = ['A' => '.-', 'B' => '-...', 'C' => '-.-.', 'D' => '-..', 'E' => '.', 'F' => '..-.', 'G' => '--.', 'H' => '....', 'I' => '..', 'J' => '.---', 'K' => '-.-', 'L' => '.-..', 'M' => '--', 'N' => '-.', 'O' => '---', 'P' => '.--.', 'Q' => '--.-', 'R' => '.-.', 'S' => '...', 'T' => '-', 'U' => '..-', 'V' => '...-', 'W' => '.--', 'X' => '-..-', 'Y' => '-.--', 'Z' => '--..',
        '1' => '.----', '2' => '..---', '3' => '...--', '4' => '....-', '5' => '.....', '6' => '-....', '7' => '--...', '8' => '---..', '9' => '----.', '0' => '-----', '.' => '.-.-.-', ',' => '--..--', '?' => '..--..', '/' => '-..-.', '=' => '-...-'];
$INV = array_flip($REF);
$UNITS = [101 => 'ETAN', 102 => 'MIOR', 103 => 'SUDK', 104 => 'GWHL', 105 => 'FBPV', 106 => 'CJQ', 107 => 'XYZ', 201 => '12345', 202 => '67890', 204 => './?,='];
$LET = 'ETANMIORSUDKGWHLFBPVCJQXYZ';
function bad($m, $q = null) { global $err; $err++; if ($err <= 15) echo "GAGAL: $m\n" . ($q ? '  ' . json_encode($q, JSON_UNESCAPED_UNICODE) . "\n" : ''); }
function learned(int $u): string { global $UNITS; $o = ''; foreach ($UNITS as $k => $l) if ($k <= $u) $o .= $l; return $o; }
function decode(array $a, float $unit = 1200 / 18): string {   // jadwal -> teks: tekan < 2 satuan = di; jeda >= 2 satuan memisahkan huruf; jeda yang jelas lebih lebar dari jeda huruf terkecil (>1,6x) = jeda kata
    global $INV; $gaps = []; $prevEnd = null;
    foreach ($a['ev'] as [$st, $d]) { if ($prevEnd !== null && $st - $prevEnd >= 2 * $unit) $gaps[] = $st - $prevEnd; $prevEnd = $st + $d; }
    $minGap = $gaps ? min($gaps) : 0; $out = ''; $cur = ''; $prevEnd = null;
    foreach ($a['ev'] as [$st, $d]) {
        if ($prevEnd !== null) { $gap = $st - $prevEnd; if ($gap >= 2 * $unit) { $out .= $INV[$cur] ?? '?'; $cur = ''; if ($gap > 1.6 * $minGap) $out .= ' '; } }
        $cur .= $d >= 2 * $unit ? '-' : '.'; $prevEnd = $st + $d;
    }
    return $out . ($INV[$cur] ?? '?');
}
function validFmt(string $fmt, string $d): bool {   // pemeriksa format yang ditulis ulang secara bebas
    if (!preg_match('/^\d+$/', $d)) return false;
    if ($fmt === 'jam') return strlen($d) === 4 && intval(substr($d, 0, 2)) < 24 && intval(substr($d, 2, 2)) < 60;
    if ($fmt === 'telp') return strlen($d) >= 6 && strlen($d) <= 8;
    $dd = intval(substr($d, 0, 2)); $mm = intval(substr($d, 2, 2)); $mx = [0, 31, 29, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    return strlen($d) === 6 && $mm >= 1 && $mm <= 12 && $dd >= 1 && $dd <= $mx[$mm];
}
$PRO = ['AR' => '.-.-.', 'SK' => '...-.-', 'BT' => '-...-', 'AS' => '.-...', 'SOS' => '...---...', 'K' => '-.-'];   // prosign diketik ulang secara terpisah
function decodeP(array $a, float $unit = 1200 / 18): string {   // jadwal -> pola per kelompok ("-.-. --.- / ..."): jeda >= 2 satuan memisahkan kelompok, jeda > 1,6x jeda terkecil memisahkan kata
    $gaps = []; $prevEnd = null; foreach ($a['ev'] as [$st, $d]) { if ($prevEnd !== null && $st - $prevEnd >= 2 * $unit) $gaps[] = $st - $prevEnd; $prevEnd = $st + $d; }
    $mn = $gaps ? min($gaps) : 0; $out = ''; $cur = ''; $prevEnd = null;
    foreach ($a['ev'] as [$st, $d]) { if ($prevEnd !== null) { $g = $st - $prevEnd; if ($g >= 2 * $unit) { $out .= $cur . ($g > 1.6 * $mn ? ' / ' : ' '); $cur = ''; } } $cur .= $d >= 2 * $unit ? '-' : '.'; $prevEnd = $st + $d; }
    return $out . $cur;
}
function patOf(string $text): string {   // teks biasa -> pola per huruf, kata dipisah " / " (memakai tabel REF)
    global $REF; $W = []; foreach (preg_split('/\s+/', trim($text)) as $w) $W[] = implode(' ', array_map(fn($c) => $REF[$c], str_split($w))); return implode(' / ', $W);
}
function itemPat(string $kind, string $kode): string { global $PRO; return $kind === 'prosign' ? $PRO[$kode] : patOf($kode); }
function itemMap(): array { $o = []; foreach (['prosign', 'singkatan'] as $k) foreach (mrItems($k) as $it) $o[$k][itemPat($k, $it['kode'])] = $it; return $o; }
function wordsOf(int $u): array { return array_values(array_filter(mrWords(), fn($w) => strspn($w, learned($u)) === strlen($w))); }

// ---- tabel pola dan lafal ----
foreach ($REF as $ch => $p) if (mrPat($ch) !== $p) bad("pola $ch");
foreach (['A' => 'di-dah', 'B' => 'dah-di-di-dit', 'E' => 'dit', 'T' => 'dah', 'S' => 'di-di-dit', 'O' => 'dah-dah-dah', 'R' => 'di-dah-dit'] as $ch => $di) if (mrDi($REF[$ch]) !== $di) bad("lafal $ch: " . mrDi($REF[$ch]));
$all = ''; foreach ($UNITS as $u => $l) if ($u < 200) $all .= $l; if (count(array_unique(str_split($all))) !== 26 || strlen($all) !== 26) bad('26 huruf tepat sekali');
$all = ''; foreach ($UNITS as $l) $all .= $l; if (count(array_unique(str_split($all))) !== 41) bad('41 simbol (26 huruf, 10 angka, 5 tanda) tepat sekali');
foreach ($UNITS as $u => $l) { $g = mrNewLetters($u); $e = str_split($l); sort($g); sort($e); if ($g !== $e) bad("simbol baru unit $u"); }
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
    global $REF, $UNITS, $PRO; $bank = array_merge(mrWords(), mrNames()); $IM = itemMap(); $kindOf = $u === 303 ? 'prosign' : 'singkatan'; $msgs = mrMessages(); foreach ($msgs as $mg) foreach (preg_split('/[ .,?]+/', $mg) as $mw) if ($mw !== '') $bank[] = $mw; $isUl = $u === 108; $t = $q['t']; $k = $q['kind'];
    foreach (['title', 'full'] as $f) if (!isset($q[$f]) || trim($q[$f]) === '') bad("kosong: $f", $q);
    if (empty($q['ltr'])) bad('ltr harus true', $q);
    $allowed = learned($isUl ? ([1 => 103, 2 => 105][$lv] ?? 107) : $u);
    $strip = fn(string $s) => str_replace(' ', '', $s);
    $inSet = fn(string $s) => strspn($strip($s), $allowed) === strlen($strip($s));
    $fmts = ['jam' => 'jam', 'tanggal' => 'tanggal', 'telp' => 'telp', 'jamk' => 'jam', 'tanggalk' => 'tanggal', 'telpk' => 'telp'];
    if ($t === 'choice') {
        if (!in_array($q['ans'], $q['opts'], true)) bad('ans tidak ada di opts', $q);
        if (count($q['opts']) !== count(array_unique($q['opts']))) bad('opsi kembar', $q);
        if ($k === 'dengar') {
            if (count($q['opts']) !== 4) bad('dengar: harus 4 opsi', $q);
            if (decode($q['audio']) !== $q['ans']) bad('dengar: bunyi tidak sama dengan jawaban (' . decode($q['audio']) . ')', $q);
            foreach ($q['opts'] as $o) if (!$inSet($o)) bad("dengar: simbol $o belum dipelajari", $q);
            if (!$isUl && $lv === 1 && isset($UNITS[$u]) && strpos($UNITS[$u], $q['ans']) === false) bad('dengar level 1: jawaban harus simbol baru', $q);
        } elseif ($k === 'ritme') {
            if (count($q['opts']) !== 3 || count($q['optAudio']) !== 3) bad('ritme: 3 opsi bunyi', $q);
            $show = $q['show']; $dec = array_map('decode', $q['optAudio']); $i = array_search($q['ans'], $q['opts'], true);
            if ($dec[$i] !== $show) bad("ritme: bunyi benar mengeja {$dec[$i]}, bukan $show", $q);
            if (count(array_unique($dec)) !== 3) bad('ritme: bunyi opsi kembar', $q); foreach ($dec as $d) if (!$inSet($d)) bad("ritme: simbol $d belum dipelajari", $q);
        } elseif ($k === 'grup') {
            if (count($q['opts']) !== 4) bad('grup: harus 4 opsi', $q);
            $d = implode(' ', str_split(decode($q['audio']))); if ($d !== $q['ans']) bad("grup: bunyi mengeja '$d', jawaban '{$q['ans']}'", $q);
            foreach ($q['opts'] as $o) if (!$inSet($o) || strlen($strip($o)) !== strlen($strip($q['ans']))) bad('grup: opsi tidak sah', $q);
        } elseif (in_array($k, ['jam', 'tanggal', 'telp'], true)) {
            if (count($q['opts']) !== 4) bad("$k: harus 4 opsi", $q);
            $dg = decode($q['audio']); if (preg_replace('/\D/', '', $q['ans']) !== $dg) bad("$k: bunyi mengeja $dg, jawaban {$q['ans']}", $q);
            foreach ($q['opts'] as $o) { $od = preg_replace('/\D/', '', $o); if (!validFmt($k, $od)) bad("$k: opsi $o tidak sah", $q); if (!$inSet($od)) bad("$k: angka belum dipelajari", $q); }
            $shown = ['jam' => fn($d) => substr($d, 0, 2) . '.' . substr($d, 2), 'tanggal' => fn($d) => substr($d, 0, 2) . '-' . substr($d, 2, 2) . '-' . substr($d, 4), 'telp' => fn($d) => trim(chunk_split($d, 4, '-'), '-')][$k]($dg);
            if ($shown !== $q['ans']) bad("$k: tampilan {$q['ans']} bukan $shown", $q);
        } elseif ($k === 'katap') {
            if (count($q['opts']) !== 4) bad('katap: harus 4 opsi', $q); if (decode($q['audio']) !== $q['ans']) bad('katap: bunyi mengeja ' . decode($q['audio']) . ", jawaban {$q['ans']}", $q);
            foreach ($q['opts'] as $o) { if (!in_array($o, $bank, true)) bad("katap: $o bukan kata/nama di bank", $q); if (abs(strlen($o) - strlen($q['ans'])) > 1) bad('katap: panjang opsi terlalu jauh', $q); }
        } elseif ($k === 'arti') {
            $pat = decodeP($q['audio']); $it = ($IM['prosign'][$pat] ?? $IM['singkatan'][$pat] ?? null);
            if (!$it) bad("arti: pola $pat tidak dikenal", $q); elseif ($it['arti'] !== $q['ans']) bad("arti: bunyi $pat berarti {$it['arti']}, jawaban {$q['ans']}", $q);
            if (count($q['opts']) !== 4) bad('arti: harus 4 opsi', $q); $all = array_merge(array_column($IM['prosign'], 'arti'), array_column($IM['singkatan'], 'arti')); foreach ($q['opts'] as $o) if (!in_array($o, $all, true)) bad("arti: opsi $o tidak dikenal", $q);
        } elseif ($k === 'sandi') {
            $dec = array_map('decodeP', $q['optAudio']); $i = array_search($q['ans'], $q['opts'], true); if (count($q['opts']) !== 3 || count(array_unique($dec)) !== 3) bad('sandi: 3 bunyi berbeda', $q);
            if (($PRO[$q['show']] ?? null) !== $dec[$i]) bad("sandi: bunyi benar {$dec[$i]} bukan {$q['show']}", $q);
        } elseif ($k === 'akhir') {
            $G = explode(' / ', decodeP($q['audio'])); $last = trim(end($G)); $parts = explode(' ', $last); $tail = end($parts); $words = array_slice($G, 0, -1); $ln = count($G);
            if ($tail !== ($PRO[$q['ans']] ?? '?')) bad("akhir: prosign terakhir $tail bukan {$q['ans']}", $q); if ($q['ans'] === 'SOS' || in_array('SOS', $q['opts'], true)) bad('akhir: SOS tidak boleh', $q);
            if (count($q['opts']) !== 4 || !isset($PRO[$q['ans']])) bad('akhir: opsi', $q); foreach ($q['opts'] as $o) if (!isset($PRO[$o])) bad("akhir: opsi $o bukan prosign", $q);
        } elseif ($k === 'pesan') {
            if (count($q['opts']) !== 4) bad('pesan: harus 4 opsi', $q); if (!in_array($q['ans'], $msgs, true)) bad('pesan: tidak ada di bank', $q);
            if ($strip(decode($q['audio'])) !== $strip($q['ans'])) bad('pesan: bunyi mengeja ' . decode($q['audio']) . ", jawaban {$q['ans']}", $q);
            foreach ($q['opts'] as $o) { if (count(explode(' ', $o)) !== count(explode(' ', $q['ans']))) bad('pesan: jumlah kata opsi berbeda', $q); if (!$inSet($o)) bad("pesan: opsi memuat simbol tak sah", $q); }
        } else bad("jenis choice tak dikenal $k", $q);
        if (isset($q['audio']) && ($ctx['exam'] ? ($q['audio']['max'] ?? null) !== 3 : isset($q['audio']['max']))) bad('batas putar: hanya pada ujian/lompat dan bernilai 3', $q);
    } elseif ($t === 'type') {
        $dg = $k === 'tulis' ? '' : decode($q['audio']);
        if ($k === 'tulis') { $pat = decodeP($q['audio']); $it = ($IM['prosign'][$pat] ?? $IM['singkatan'][$pat] ?? null); if (!$it || $it['kode'] !== $q['ans']) bad("tulis: bunyi $pat bukan {$q['ans']}", $q); }
        elseif ($strip($dg) !== $strip($q['ans'])) bad('type: bunyi tidak sama dengan jawaban (' . $dg . ')', $q);
        if (!$inSet($q['ans']) || $q['ans'] !== strtoupper($q['ans']) || (!in_array($k, ['tanda', 'frase', 'tukar', 'pesank'], true) && preg_match('/\s/', $q['ans']))) bad("type: jawaban tidak sah (unit $u lv $lv)", $q);
        if ($k === 'kata' && !in_array($q['ans'], $bank, true)) bad('kata: tidak ada di bank', $q);
        if ($k === 'frase') { $W = explode(' ', $q['ans']); if (count($W) < 2 || count($W) > 3) bad('frase: 2-3 kata', $q); foreach ($W as $w) if (!in_array($w, $bank, true)) bad("frase: $w tidak ada di bank", $q); }
        if ($k === 'tukar') { $ok = ['CQ', 'DE', 'QTH', 'QSL', 'TNX', 'OK', 'PSE', 'K', '73', '88', 'ES']; foreach (explode(' ', $q['ans']) as $w) if (!in_array($w, $ok, true) && !preg_match('/^[A-Z]{2}\d[A-Z]{2,3}$/', $w) && !in_array($w, mrNames('kota'), true)) bad("tukar: bagian $w tidak sah", $q); }
        if ($k === 'pesank' && !in_array($q['ans'], $msgs, true)) bad('pesank: tidak ada di bank', $q);
        if (isset($fmts[$k]) && !validFmt($fmts[$k], $q['ans'])) bad("$k: format tidak sah", $q);
        if ($k === 'tanda') {
            if (!preg_match('/^[A-Z]+[.,?\/=]( ?[A-Z]+[.,?\/=]?)?$/', $q['ans']) || (strpos($q['ans'], ' ') !== false && strpos($q['ans'], ', ') === false)) bad('tanda: bentuk kalimat tidak sah', $q);
            foreach (preg_split('/[.,?\/= ]/', $q['ans'], -1, PREG_SPLIT_NO_EMPTY) as $w) if (!in_array($w, mrWords(), true)) bad("tanda: kata $w tidak ada di bank", $q);
            if (!preg_match('/[.,?\/=]/', $q['ans'])) bad('tanda: harus memuat tanda baca', $q);
        }
        if (($ctx['exam'] ? ($q['audio']['max'] ?? null) !== 3 : isset($q['audio']['max']))) bad('batas putar type', $q);
    } elseif ($t === 'match') {
        $R = array_column($q['right'], 'text'); $Lc = array_column($q['left'], 'text');
        if (count($R) < 2 || count($R) > 5 || count(array_unique($R)) !== count($R) || count(array_unique($Lc)) !== count($Lc)) bad('pasang: sisi kembar atau jumlah', $q);
        $idsL = array_column($q['left'], 'id'); $idsR = array_column($q['right'], 'id'); sort($idsL); sort($idsR); if ($idsL !== $idsR) bad('pasang: id tidak sepasang', $q);
        $ARTI = []; foreach (['prosign', 'singkatan'] as $kk) foreach (mrItems($kk) as $it) $ARTI[$it['kode']] = $it['arti'];
        if ($k === 'pasangarti') { foreach ($q['right'] as $r) { $l = null; foreach ($q['left'] as $x) if ($x['id'] === $r['id']) $l = $x; if (($ARTI[$r['text']] ?? null) !== $l['text']) bad("pasangarti: {$r['text']} dipasangkan dengan {$l['text']}", $q); } }
        else foreach ($q['right'] as $r) { $l = null; foreach ($q['left'] as $x) if ($x['id'] === $r['id']) $l = $x; $ch = $r['text']; $di = implode('-', array_map(fn($c) => $c === '-' ? 'dah' : 'di', str_split($REF[$ch])));
            $di = preg_replace('/di$/', 'dit', $di); if ($l['text'] !== $di) bad("pasang: $ch dipasangkan dengan {$l['text']}, seharusnya $di", $q); if (!$inSet($ch)) bad("pasang: simbol $ch belum dipelajari", $q); }
    } elseif ($t === 'calib') {
        if ($k !== 'calib' || $q['ans'] !== '' || strpos($q['title'], 'lima kali') === false) bad('calib: bentuk soal kalibrasi', $q);
    } elseif ($t === 'key' && in_array($k, ['kuncit', 'kuncitd'], true)) {
        $thx = $u === 403 ? [2, 2.3, 6] : [2, 2.2, 5]; if (($q['th'] ?? null) !== $thx) bad("kuncit: ambang waktu unit $u", $q);
        $tok = fn(string $w) => preg_match_all('/<[A-Z]+>|./', $w, $mm) ? $mm[0] : [];
        $tx = trim($q['ans']); $W = preg_split('/ +/', $tx); $pt = [];
        foreach ($W as $w) { $g = []; foreach ($tok($w) as $tk) { $g[] = $tk[0] === '<' ? ($PRO[trim($tk, '<>')] ?? '?') : ($REF[$tk] ?? '?'); } $pt[] = implode(' ', $g); } $want = implode(' / ', $pt);
        if (strpos($want, '?') !== false) bad('kuncit: simbol tak dikenal pada jawaban', $q);
        if ($k === 'kuncit') { if (($q['show'] ?? null) !== preg_replace('/<([A-Z]+)>/', '⟨$1⟩', $q['ans'])) bad('kuncit: show tidak cocok dengan ans', $q); if (isset($q['audio'])) bad('kuncit: tidak boleh memuat audio', $q); }
        else { if (isset($q['show'])) bad('kuncitd: tidak boleh menampilkan jawaban', $q); $got = decodeP($q['audio']); if ($got !== $want) bad("kuncitd: bunyi $got bukan $want", $q);
            if (($ctx['exam'] ? ($q['audio']['max'] ?? null) !== 3 : isset($q['audio']['max']))) bad('batas putar kuncitd', $q); }
        foreach ($W as $w) { $core = preg_replace('/<[A-Z]+>|[.,?]/', '', $w); if ($core === '') continue; if (ctype_digit($core)) { if (strlen($core) > 8) bad('kuncit: angka terlalu panjang', $q); } elseif (!(strlen($core) === 1 && $u === 405) && !in_array($core, $bank, true)) bad("kuncit: kata $core tidak ada di bank", $q); }
        if (str_contains($tx, '<') && !preg_match('/^[A-Z]+ <(AR|SK|AS)>$/', $tx)) bad('kuncit: bentuk prosign', $q);
        if (count($W) >= 3 && !in_array($tx, $msgs, true)) bad('kuncit: pesan tidak ada di bank', $q);
        if (preg_match('/^\d{4}$/', $tx) && !validFmt('jam', $tx) && $u !== 405 && $lv !== 1) { /* angka 4 digit bukan jam: hanya sah pada soal angka */ }
    } elseif ($t === 'send' || $t === 'key') {
        $isW = strlen($q['ans']) > 1; $L = str_split($q['ans']);
        foreach ($L as $c) if (!isset($REF[$c]) || !ctype_alpha($c)) bad('send: ans harus huruf', $q);
        if ($isW && !in_array($q['ans'], mrWords(), true)) bad('send: kata tidak ada di bank', $q);
        if ($t === 'key' && ($q['th'] ?? null) !== [2, 2.5, 8]) bad('key: ambang waktu', $q); if ($t === 'send' && isset($q['th'])) bad('send: tidak boleh memuat th', $q);
        if ($k === 'kirim' || $k === 'kunci') {
            if (($q['show'] ?? null) !== $q['ans']) bad('kirim: show harus sama dengan ans', $q);
            $want = 'Pola: ' . strtr($REF[$q['ans']] ?? '', ['.' => '·', '-' => '−']); if (isset($q['hint']) && strncmp($q['hint'], $want, strlen($want)) !== 0) bad('kirim: pola petunjuk salah', $q);
            if (isset($q['hint']) && $isW) bad('kirim: petunjuk hanya untuk satu huruf', $q); if (isset($q['audio'])) bad('kirim: tidak boleh memuat audio', $q);
        } elseif ($k === 'kirimd' || $k === 'kuncid') {
            if (decode($q['audio']) !== $q['ans']) bad('kirimd: bunyi mengeja ' . decode($q['audio']) . ", jawaban {$q['ans']}", $q); if (isset($q['show'])) bad('kirimd: tidak boleh menampilkan jawaban', $q);
            if (($ctx['exam'] ? ($q['audio']['max'] ?? null) !== 3 : isset($q['audio']['max']))) bad('batas putar kirimd', $q);
        } else bad("jenis send tak dikenal $k", $q);
    } else bad("tipe $t", $q);
}

// ---- penerjemah jawaban kirim (morse_decode) ----
foreach ($REF as $ch => $pt) if (morse_decode($pt)['text'] !== (string)$ch) bad("morse_decode huruf $ch");
if (morse_decode('.- -... / -.-. -..')['text'] !== 'AB CD' || morse_decode('......')['text'] !== '?' || morse_decode('')['text'] !== '' || morse_decode('  /  / ')['text'] !== '' || morse_decode('.-   -...')['text'] !== 'AB') bad('morse_decode kasus khusus');
// ---- pembaca ketukan (mrKeyRead): ketukan manusia yang bervariasi tetap terbaca benar ----
for ($r = 0; $r < 3000; $r++) {
    $u = mt_rand(60, 200); $txt = $r % 2 ? implode(' ', [str_shuffle('ETANMIORSUDK')[0] . str_shuffle('ETANMIORS')[0]]) : str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ')[0]; $ev = []; $t = mt_rand(0, 500);
    $L = str_split(str_replace(' ', '', $txt)); foreach ($L as $li => $ch) {
        if ($li) $t += $u * mt_rand(32, 60) / 10;   // jeda antarhuruf 3,2-6 satuan
        foreach (str_split($REF[$ch]) as $pi => $sg) { if ($pi) $t += $u * mt_rand(5, 18) / 10; $d = $sg === '-' ? 3 * $u * mt_rand(80, 150) / 100 : $u * mt_rand(70, 150) / 100; $ev[] = [round($t, 1), round($t + $d, 1)]; $t += $d; }
    }
    $got = mrKeyRead($ev, (float)$u, [2, 2.5, 8])['text']; if ($got !== implode('', $L)) bad("mrKeyRead: u=$u kirim " . implode('', $L) . " terbaca $got");
}
for ($r = 0; $r < 3000; $r++) {   // pesan lengkap (angka, tanda baca, prosign, jeda kata) dengan variasi manusia
    $u = mt_rand(60, 200); $pool = array_merge(mrMessages(), ['KIRIM <AR>', 'ITU ANAK <SK>', 'TUNGGU <AS>', 'BEBEK.', 'KAMI, DATANG', '1432', '071226', 'ADA 25 ORANG DI POSKO.']); $txt = mrPick($pool); $ev = []; $t = mt_rand(0, 500); $firstW = true;
    foreach (preg_split('/ +/', $txt) as $w) {
        if (!$firstW) $t += $u * mt_rand(70, 110) / 10; $firstW = false; $firstL = true;
        preg_match_all('/<[A-Z]+>|./', $w, $mm);
        foreach ($mm[0] as $tk) { if (!$firstL) $t += $u * mt_rand(32, 48) / 10; /* jeda huruf 3,2-4,8 satuan, di bawah batas kata 5 */ $firstL = false; $pat = $tk[0] === '<' ? $PRO[trim($tk, '<>')] : $REF[$tk];
            foreach (str_split($pat) as $pi => $sg) { if ($pi) $t += $u * mt_rand(5, 18) / 10; $d = $sg === '-' ? 3 * $u * mt_rand(80, 150) / 100 : $u * mt_rand(70, 150) / 100; $ev[] = [round($t, 1), round($t + $d, 1)]; $t += $d; } }
    }
    $got = mrKeyRead($ev, (float)$u, [2, 2.2, 5])['text']; if ($got !== $txt) bad("mrKeyRead pesan: u=$u kirim '$txt' terbaca '$got'");
}
$ev2 = [[0, 100], [900, 1000]]; if (mrKeyRead($ev2, 100.0, [2, 2.5, 8])['text'] !== 'E E') bad('mrKeyRead: jeda kata');
if (mrKeyRead([[0, 100]], 100.0, [2, 2.5, 8])['text'] !== 'E' || mrKeyRead([[0, 250]], 100.0, [2, 2.5, 8])['text'] !== 'T' || mrKeyRead([[0, 150], [220, 450]], 100.0, [2, 2.5, 8])['text'] !== 'A') bad('mrKeyRead: batas dah/di');
// ---- semua unit dan level ----
foreach ([101, 102, 103, 104, 105, 106, 107, 108, 201, 202, 203, 204, 205, 301, 302, 303, 304, 305, 306, 401, 402, 403, 404, 405] as $u) { $m = mrUnitMeta($u);
    for ($lv = 1; $lv <= $m['levels']; $lv++) for ($r = 0; $r < $N; $r++) {
        $exam = $lv === $m['levels']; $n = $exam ? 15 : 10; $Q = mrGenQuestions($u, $lv, $n); $count += count($Q); if (count($Q) !== $n) bad("jumlah soal unit $u level $lv");
        foreach ($Q as $q) { check($q, $u, $lv, ['exam' => $exam]); $kinds[$q['kind']] = ($kinds[$q['kind']] ?? 0) + 1; }
        if (!$exam && $lv > 2) { $keys = array_map(fn($q) => $q['kind'] . '|' . ($q['ans'] ?? json_encode($q['left'])), $Q); if (count(array_unique($keys)) < count($keys) * 0.5 && $u > 101 && !in_array($u, [303, 304], true)) bad("terlalu banyak soal kembar unit $u level $lv"); }
    }
}
// ---- kata nyata hanya memakai huruf yang sudah dipelajari ----
foreach ($UNITS as $u => $_) if ($u < 200) foreach (mrWordsFor(mrLearned($u)) as $w) if (strspn($w, learned($u)) !== strlen($w)) bad("kata $w di unit $u memakai huruf belum dipelajari");
// ---- tes lompat ----
for ($r = 0; $r < 15; $r++) { foreach ([[101, 102], [102, 103, 104], [103, 104, 105, 106], [201, 202], [201, 202, 203], [202, 203, 204], [301, 302], [301, 302, 303], [303, 304, 305], [302, 303, 304, 305]] as $us) {
    $Q = mrJumpQuestions($us); if (count($Q) !== 25) bad('tes lompat harus 25 soal'); $maxU = max($us);
    foreach ($Q as $q) { $lvq = 6; check($q, $maxU, 6, ['exam' => true]); } } }
echo "Soal diperiksa: $count; jenis: " . json_encode($kinds) . "\n";
echo $err ? "GAGAL: $err masalah\n" : "LULUS: semua soal Morse valid\n"; exit($err ? 1 : 0);
