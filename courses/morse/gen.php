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
    if ($word) { $W = $p['words'] ?? mrWordsFor(mrLettersOnly($p['all'])); if (!$W) return mrGenSalin($p, false); $txt = mrPick($W); }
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


// ---------- Section 3: kata, nama, prosign, singkatan, pesan ----------
function mrWordsLen(int $min, int $max): array { return array_values(array_filter(mrWords(), fn($w) => strlen($w) >= $min && strlen($w) <= $max)); }
function mrNearWords(string $w, array $pool, int $k): array {   // $k kata dari $pool yang paling mirip ejaannya (panjang boleh selisih 1)
    $c = []; foreach ($pool as $x) { if ($x === $w || abs(strlen($x) - strlen($w)) > 1) continue; $c[] = [levenshtein($w, $x) + mt_rand(0, 99) / 100, $x]; }
    usort($c, fn($a, $b) => $a[0] <=> $b[0]); $n = array_slice(array_column($c, 1), 0, $k + 3); shuffle($n); return array_slice($n, 0, $k);
}
function mrGenKataPilih(array $p): array {   // bunyi kata -> pilih kata
    $W = array_values(array_unique($p['words'])); $a = mrPick($W); $opts = mrShuffle(array_merge([$a], mrNearWords($a, $W, 3)));   // kata tanpa duplikat (kata umum dan nama bisa sama, mis. TARI)
    return [mrChoiceQ('katap', 'Dengarkan kata ini, lalu pilih kata yang kamu dengar:', $a, $opts, "Katanya: $a  —  ejaan: " . mrSpell($a), ['audio' => mrAudio($a, $p['u'], $p['lv'])]), "kp|$a"];
}
function mrGenFrase(array $p): array {   // bunyi beberapa kata -> ketik
    $W = array_values(array_unique($p['words'])); shuffle($W); $txt = implode(' ', array_slice($W, 0, $p['n']));
    return [mrTypeQ('frase', 'Dengarkan, lalu ketik kata-katanya:', $txt, "Isinya: $txt  —  ejaan: " . mrSpell($txt), mrAudio($txt, $p['u'], $p['lv'])), "fr|$txt"];
}
function mrItemFull(array $it): string { return $it['kode'] . ': ' . $it['arti'] . '  —  ' . ($it['tok'][0] === '<' ? 'satu bunyi tanpa jeda ' . mrDots(mrTokPat($it['tok'])) : 'ejaan ' . mrSpell($it['kode'])); }
function mrGenArti(array $p): array {   // bunyi prosign/singkatan -> pilih artinya
    $it = mrPick($p['items']); $others = array_values(array_filter($p['items'], fn($x) => $x['kode'] !== $it['kode'])); shuffle($others);
    $rest = array_values(array_filter($p['all'], fn($x) => $x['kode'] !== $it['kode'] && !in_array($x, $others, true))); shuffle($rest); $D = array_slice(array_merge($others, $rest), 0, 3);
    $opts = mrShuffle(array_merge([$it['arti']], array_column($D, 'arti')));
    return [mrChoiceQ('arti', 'Dengarkan, lalu pilih artinya:', $it['arti'], $opts, mrItemFull($it) . '.', ['audio' => mrAudio($it['tok'], $p['u'], $p['lv'])]), 'ar|' . $it['kode']];
}
function mrGenSandi(array $p): array {   // kode ditampilkan -> pilih bunyi yang benar
    $it = mrPick($p['items']); $P = [$it['kode'] => mrTokPat($it['tok'])]; $c = [];
    foreach ($p['all'] as $x) if ($x['kode'] !== $it['kode']) $c[] = [levenshtein($P[$it['kode']], mrTokPat($x['tok'])) + mt_rand(0, 99) / 100, $x];
    usort($c, fn($a, $b) => $a[0] <=> $b[0]); $D = array_slice(array_column($c, 1), 0, 2); $L = mrShuffle(array_merge([$it], $D)); $i = 0; foreach ($L as $k => $x) if ($x['kode'] === $it['kode']) $i = $k;
    $opts = ['Bunyi 1', 'Bunyi 2', 'Bunyi 3'];
    return [mrChoiceQ('sandi', 'Mana bunyi ' . $it['kode'] . '? Ketuk untuk mendengar.', $opts[$i], $opts, mrItemFull($it) . '. Yang benar: ' . $opts[$i] . '.', ['show' => $it['kode'], 'optAudio' => array_map(fn($x) => mrAudio($x['tok'], $p['u'], $p['lv']), $L)]), 'sd|' . $it['kode'] . '|' . implode(',', array_column($L, 'kode'))];
}
function mrGenPasangArti(array $p): array {   // kode <-> arti
    $I = $p['items']; shuffle($I); $I = array_slice($I, 0, min(4, count($I))); usort($I, fn($a, $b) => strcmp($a['kode'], $b['kode']));
    return [mrMatchQ('pasangarti', 'Cocokkan kode dengan artinya:', array_map(fn($x) => [$x['kode'], $x['arti']], $I), implode('; ', array_map(fn($x) => $x['kode'] . ' = ' . $x['arti'], $I)) . '.'), 'pa|' . implode(',', array_column($I, 'kode'))];
}
function mrGenTulis(array $p): array {   // bunyi prosign/singkatan -> ketik kodenya
    $it = mrPick($p['items']); return [mrTypeQ('tulis', 'Dengarkan, lalu ketik kodenya:', $it['kode'], mrItemFull($it) . '.', mrAudio($it['tok'], $p['u'], $p['lv'])), 'tl|' . $it['kode']];
}
function mrGenAkhir(array $p): array {   // pesan berakhir prosign -> pilih prosign penutup
    $I = array_values(array_filter($p['items'], fn($x) => $x['kode'] !== 'SOS')); $it = mrPick($I); $W = mrWordsLen(2, 5); shuffle($W); $txt = implode(' ', array_slice($W, 0, random_int(2, 3)));
    $codes = array_column($I, 'kode'); shuffle($codes); $opts = [$it['kode']]; foreach ($codes as $c) if ($c !== $it['kode'] && count($opts) < 4) $opts[] = $c; shuffle($opts);
    return [mrChoiceQ('akhir', 'Dengarkan pesan ini. Prosign apa di akhirnya?', $it['kode'], $opts, "Pesan: $txt, ditutup " . mrItemFull($it) . '.', ['audio' => mrAudio("$txt " . $it['tok'], $p['u'], $p['lv'])]), 'ak|' . $it['kode'] . "|$txt"];
}
function mrCall(): string { $L = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'; $c = $L[random_int(0, 25)] . $L[random_int(0, 25)] . random_int(1, 9); for ($i = random_int(2, 3); $i > 0; $i--) $c .= $L[random_int(0, 25)]; return $c; }
function mrGenTukar(array $p): array {   // percakapan radio singkat -> ketik
    $t = mrPick(mrExchanges()); $txt = strtr($t, ['{C}' => mrCall(), '{D}' => mrCall(), '{K}' => mrPick(mrNames('kota'))]);
    return [mrTypeQ('tukar', 'Dengarkan pesan radio ini, lalu ketik (spasi tidak perlu):', $txt, "Isinya: $txt", mrAudio($txt, $p['u'], $p['lv'])), "tk|$txt"];
}
function mrMsgSel(array $p): array {   // pesan yang memenuhi: jumlah kata [min,max], 'digit' (true/false/null), 'tanda' (true: memuat koma atau tanda tanya)
    $o = array_values(array_filter(mrMessages(), function ($m) use ($p) {
        $n = count(explode(' ', $m)); if ($n < $p['wc'][0] || $n > $p['wc'][1]) return false;
        if (isset($p['digit']) && $p['digit'] !== null && (bool)preg_match('/\d/', $m) !== $p['digit']) return false;
        if (!empty($p['tanda']) && !preg_match('/[,?]/', $m)) return false; return true; }));
    return $o ?: mrMessages();
}
function mrMsgVariants(string $m, int $k): array {   // $k salinan yang salah, berbeda dari $m (satu kata diganti, satu angka diubah, atau dua kata bertukar)
    $T = explode(' ', $m); $core = fn($x) => rtrim($x, '.,?'); $suf = fn($x) => substr($x, strlen($core($x)));
    $pool = []; foreach (mrMessages() as $x) foreach (explode(' ', $x) as $w) { $c = $core($w); if (!preg_match('/\d/', $c)) $pool[$c] = 1; } $pool = array_keys($pool);
    $out = [];
    for ($t = 0; $t < 120 && count($out) < $k; $t++) {
        $M = $T; $i = array_rand($M); $c = $core($M[$i]); $mode = mt_rand(0, 2);
        if (preg_match('/\d/', $c) && $mode !== 2) { $pos = mt_rand(0, strlen($c) - 1); $d = (string)mt_rand(0, 9); if ($d === $c[$pos]) continue; $c[$pos] = $d; $M[$i] = $c . $suf($M[$i]); }
        elseif ($mode === 2 && count($M) > 1) { $j = ($i + 1) % count($M); if ($core($M[$i]) === $core($M[$j])) continue; $ci = $core($M[$i]); $cj = $core($M[$j]); $si = $suf($M[$i]); $sj = $suf($M[$j]); $M[$i] = $cj . $si; $M[$j] = $ci . $sj; }
        else { $w = mrPick($pool); if ($w === $c || preg_match('/\d/', $c)) continue; $M[$i] = $w . $suf($M[$i]); }
        $v = implode(' ', $M); if ($v !== $m && !in_array($v, $out, true)) $out[] = $v;
    }
    return $out;
}
function mrGenPesan(array $p, bool $type): array {
    $m = mrPick(mrMsgSel($p)); $au = mrAudio($m, $p['u'], $p['lv']);
    if ($type) return [mrTypeQ('pesank', 'Dengarkan pesan ini, lalu ketik (spasi tidak perlu):', $m, "Pesannya: $m", $au), "pk|$m"];
    $V = mrMsgVariants($m, 3); if (count($V) < 3) return mrGenPesan($p, true);
    return [mrChoiceQ('pesan', 'Dengarkan pesan ini, lalu pilih salinan yang benar:', $m, mrShuffle(array_merge([$m], $V)), "Pesannya: $m", ['audio' => $au]), "pc|$m"];
}


// ---------- Section 4: kirim Morse (soal 'send'; jawaban = pola per huruf, dipisah spasi; server yang menerjemahkan dan menilai) ----------
function mrGenKirim(array $p, bool $heard): array {
    $isWord = !empty($p['words']); $txt = $isWord ? mrPick($p['words']) : mrPick($p['letters']); $lt = mrChars($txt);
    $pats = implode('  ', array_map(fn($c) => mrDots(mrPat($c)), $lt));
    $full = ($isWord ? 'Katanya ' : 'Hurufnya ') . $txt . ': ' . ($isWord ? mrSpell($txt) : mrDots(mrPat($txt)) . ' (' . mrDi(mrPat($txt)) . ')');
    if ($heard) return [array_merge(mrTypeQ('kirimd', $isWord ? 'Dengarkan kata ini, lalu kirim dengan tombol di dan dah:' : 'Dengarkan huruf ini, lalu kirim dengan tombol di dan dah:', $txt, $full, mrAudio($txt, $p['u'], $p['lv'])), ['t' => 'send']), "kd|$txt"];
    $q = ['t' => 'send', 'ltr' => true, 'kind' => 'kirim', 'title' => $isWord ? 'Kirim kata ini dengan tombol di dan dah (tekan Huruf berikut di antara huruf):' : 'Kirim huruf ini dengan tombol di dan dah:', 'show' => $txt, 'ans' => $txt, 'full' => $full];
    if (!empty($p['hint'])) $q['hint'] = 'Pola: ' . mrDots(mrPat($txt)) . '  (' . mrDi(mrPat($txt)) . ')';
    return [$q, 'ks|' . $txt . '|' . (!empty($p['hint']) ? 'h' : '')];
}

// Soal ketuk (kunci tunggal): jawaban = ketukan mentah; server menilai lama tekan dan jeda terhadap satuan waktu hasil kalibrasi. th = [batas dah (x satuan), batas jeda huruf, batas jeda kata].
function mrGenKunci(array $p, bool $heard): array {
    [$q, $key] = mrGenKirim($p, $heard); $q['t'] = 'key'; $q['kind'] = $heard ? 'kuncid' : 'kunci'; $q['th'] = [2, 2.5, 8];
    $q['title'] = strtr($q['title'], ['dengan tombol di dan dah (tekan Huruf berikut di antara huruf)' => 'dengan satu kunci (ketuk pendek = di, panjang = dah; beri jeda lebih panjang antarhuruf)', 'dengan tombol di dan dah' => 'dengan satu kunci (ketuk pendek = di, panjang = dah)']);
    return [$q, 'kn' . $key];
}
function mrCalibQuestion(): array {
    return ['t' => 'calib', 'ltr' => true, 'kind' => 'calib', 'title' => 'Kalibrasi: ketuk lima kali pendek (di) dengan ritme yang nyaman, lalu tekan Periksa.', 'ans' => '', 'full' => 'Ketukan pendekmu menjadi satuan waktu: di = 1 satuan, dah = 3 satuan.'];
}

// Kirim kata/pesan dengan kunci (403-405): teks bisa memuat angka, tanda baca, spasi (jeda kata), dan prosign "<AR>" (dikirim tanpa jeda antarhuruf).
function mrKnShow(string $t): string { return preg_replace('/<([A-Z]+)>/', '⟨$1⟩', $t); }
function mrKnText(string $kind, array $p): string {
    $W = $p['words'] ?? mrWordsLen(2, 5); $one = fn() => mrPick($W);
    return match ($kind) {
        'angka' => implode('', array_map(fn() => (string)random_int(0, 9), range(1, random_int($p['len'][0], $p['len'][1])))),
        'jam' => mrFmtRand('jam'),
        'kata' => $one(),
        'tanda' => $one() . mrPick(['.', ',', '?']),
        'frase' => $one() . ' ' . $one(),
        'pro' => $one() . ' ' . mrPick(['<AR>', '<SK>', '<AS>']),
        'pesan' => mrPick(mrMsgSel($p + ['wc' => [3, 4], 'digit' => false])),
        'huruf' => mrPick(array_merge(mrLettersOnly(mrLearned(305)), mrDigitsOnly(mrLearned(305)))),
    };
}
function mrGenKunciT(array $p, bool $heard, string $kind): array {   // soal ketuk bebas: $kind menentukan isi
    $txt = mrKnText($kind, $p); $pro = str_contains($txt, '<'); $full = 'Isinya: ' . mrKnShow($txt) . ($pro ? '  —  prosign dikirim tanpa jeda antarhuruf' : '');
    $q = ['t' => 'key', 'ltr' => true, 'kind' => $heard ? 'kuncitd' : 'kuncit', 'th' => $p['th'], 'ans' => $txt, 'full' => $full];
    if ($heard) { $q['title'] = 'Dengarkan, lalu kirim kembali dengan kunci (jeda lebih panjang antarhuruf dan antarkata):'; $q['audio'] = mrAudio($txt, $p['u'], $p['lv']); }
    else { $q['title'] = $pro ? 'Kirim pesan ini dengan kunci. Prosign ⟨…⟩ dikirim tanpa jeda antarhuruf:' : 'Kirim ini dengan kunci (jeda lebih panjang antarhuruf dan antarkata):'; $q['show'] = mrKnShow($txt); }
    return [$q, 'kt|' . ($heard ? 'h' : 's') . "|$txt"];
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
    } elseif ($k === 'ulasan2') {   // ulasan2: angka, tanda, dan huruf bercampur
        $Dg = mrDigitsOnly(mrLearned($unit)); $Pn = mrPunctOnly(mrLearned($unit)); $Lt = mrLettersOnly(mrLearned($unit)); $dp = array_merge($Dg, $Pn); $all = array_merge($Lt, $Dg, $Pn);
        $bd = $base + ['pool' => $Dg, 'dist' => $Dg, 'new' => [], 'all' => $all, 'noun' => 'angka', 'len' => [3, 5]]; $bp = ['pool' => $dp, 'dist' => $dp, 'noun' => 'simbol'] + $bd; $ba = ['pool' => array_merge($Lt, $Dg), 'dist' => array_merge($Lt, $Dg), 'noun' => 'huruf dan angka'] + $bd;
        $f = fn(string $fmt, bool $t, int $w = 1) => mrS("f:$fmt:" . ($t ? 't' : 'c'), $bd, $w);
        $S = match ($lv) {
            1 => [mrS('dengar', $bd, 3), mrS('grup', $bd, 2), mrS('salin', $bd, 3), mrS('ritme', $bd, 1), mrS('pasang', $bd, 1)],
            2 => [mrS('dengar', $bp, 3), mrS('salin', $bp, 2), mrS('tanda1', $bd, 2), mrS('pasang', $bp, 1), mrS('ritme', $bp, 1)],
            3 => [$f('jam', false), $f('jam', true), $f('tanggal', false), $f('tanggal', true), $f('telp', false), $f('telp', true), mrS('tanda2', $bd, 2)],
            default => [mrS('dengar', $ba, 2), mrS('salin', $ba, 2), mrS('tanda2', $bd, 1), $f('jam', true), $f('tanggal', true), $f('telp', true), mrS('grup', $ba, 1)],
        };
    } elseif ($k === 'kata1') {
        $W3 = mrWordsLen(2, 3); $W4 = mrWordsLen(2, 4); $b = $base + ['all' => mrLearned($unit), 'noun' => '']; $kp = fn($W, $w = 1) => mrS('katap', $b + ['words' => $W], $w); $kt = fn($W, $w = 1) => mrS('kata', $b + ['words' => $W], $w); $fr = fn($n, $w = 1) => mrS('frase', $b + ['words' => $W4, 'n' => $n], $w);
        $S = match ($lv) { 1 => [$kp($W3, 4)], 2 => [$kp($W4, 2), $kt($W4, 2)], 3 => [$kp($W4), $kt($W4, 3)], 4 => [$kt($W4, 4), $fr(2)], 5 => [$fr(2, 3), $kt($W4, 2)], 6 => [$fr(2, 2), $fr(3, 2), $kt($W4)],
            7 => [$fr(3, 3), $kt($W4), $kp($W4)], default => [$kp($W4), $kt($W4, 2), $fr(2, 2), $fr(3, 2)] };
    } elseif ($k === 'kata2') {
        $W5 = mrWordsLen(5, 6); $W58 = mrWordsLen(5, 8); $W78 = mrWordsLen(7, 8); $NM = array_values(array_filter(mrNames(), fn($x) => strlen($x) >= 4)); $MX = array_merge($W58, $NM);
        $b = $base + ['all' => mrLearned($unit), 'noun' => '']; $kp = fn($W, $w = 1) => mrS('katap', $b + ['words' => $W], $w); $kt = fn($W, $w = 1) => mrS('kata', $b + ['words' => $W], $w); $fr = fn($n, $w = 1) => mrS('frase', $b + ['words' => $MX, 'n' => $n], $w);
        $S = match ($lv) { 1 => [$kp($W5, 4)], 2 => [$kp($W5, 2), $kt($W5, 2)], 3 => [$kp($W58), $kt($W58, 3)], 4 => [$kp($NM, 2), $kt($NM, 3)], 5 => [$kt($W78, 2), $kt($NM, 2), $kp($W78)],
            6 => [$fr(2, 4)], 7 => [$fr(2, 2), $fr(3, 3)], default => [$kp($W58), $kt($W58), $kt($NM), $fr(2, 2), $fr(3)] };
    } elseif ($k === 'prosign' || $k === 'singkatan') {
        $A = mrItems($k); $first = array_slice($A, 0, $k === 'prosign' ? 3 : 5); $b = $base + ['all' => $A, 'noun' => '']; $it = fn($I) => $b + ['items' => $I];
        if ($k === 'prosign') $S = match ($lv) { 1 => [mrS('arti', $it($first), 4)], 2 => [mrS('pasangarti', $it($A), 2), mrS('sandi', $it($A), 2), mrS('arti', $it($A))], 3 => [mrS('arti', $it($A), 4), mrS('sandi', $it($A))],
            4 => [mrS('tulis', $it($A), 4), mrS('arti', $it($A))], 5 => [mrS('akhir', $it($A), 3), mrS('tulis', $it($A)), mrS('arti', $it($A))],
            default => [mrS('arti', $it($A), 2), mrS('sandi', $it($A)), mrS('pasangarti', $it($A)), mrS('tulis', $it($A), 2), mrS('akhir', $it($A), 2)] };
        else $S = match ($lv) { 1 => [mrS('arti', $it($first), 4)], 2 => [mrS('pasangarti', $it($first), 2), mrS('arti', $it($first))], 3 => [mrS('arti', $it($A), 4), mrS('pasangarti', $it($A))],
            4 => [mrS('tulis', $it($A), 4), mrS('arti', $it($A))], 5 => [mrS('tukar', $b, 4), mrS('tulis', $it($A))],
            default => [mrS('arti', $it($A), 2), mrS('tulis', $it($A), 2), mrS('pasangarti', $it($A)), mrS('tukar', $b, 2)] };
    } elseif ($k === 'pesan') {
        $b = $base + ['all' => mrLearned($unit), 'noun' => '']; $c = fn($wc, $x = [], $w = 1) => mrS('pesan:c', $b + ['wc' => $wc] + $x, $w); $t = fn($wc, $x = [], $w = 1) => mrS('pesan:t', $b + ['wc' => $wc] + $x, $w);
        $S = match ($lv) { 1 => [$c([3, 4], ['digit' => false], 4)], 2 => [$c([3, 4], ['digit' => false], 2), $t([3, 4], ['digit' => false], 2)], 3 => [$t([3, 5], ['digit' => false], 3), $c([3, 5], ['digit' => false])],
            4 => [$t([3, 6], ['digit' => true], 3), $c([3, 6], ['digit' => true])], 5 => [$t([5, 7], [], 3), $c([5, 7])], 6 => [$t([2, 8], ['tanda' => true], 3), $c([2, 8], ['tanda' => true])],
            7 => [$t([5, 10], [], 3), $c([5, 10])], default => [$c([3, 10], [], 2), $t([3, 10], [], 3), $t([3, 10], ['digit' => true])] };
    } elseif ($k === 'kirim2') {
        $LT = mrLettersOnly(mrLearned($unit)); $EZ = array_merge(...array_map('mrNewLetters', [101, 102, 103])); $w = fn($a, $z) => mrWordsLen($a, $z); $b = $base + ['all' => mrLearned($unit), 'noun' => 'huruf'];
        $ks = fn($x, $n = 1) => mrS('kirim', $b + $x, $n); $kd = fn($x, $n = 1) => mrS('kirimd', $b + $x, $n);
        $S = match ($lv) { 1 => [$ks(['letters' => $EZ, 'hint' => true], 4)], 2 => [$ks(['letters' => $LT], 4)], 3 => [$kd(['letters' => $LT], 4)],
            4 => [$ks(['words' => $w(2, 3)], 3), $ks(['letters' => $LT])], 5 => [$kd(['words' => $w(2, 4)], 4), $kd(['letters' => $LT])],
            default => [$ks(['letters' => $LT]), $kd(['letters' => $LT]), $ks(['words' => $w(3, 4)], 2), $kd(['words' => $w(2, 5)], 2)] };
    } elseif ($k === 'kunci') {
        $LT = mrLettersOnly(mrLearned($unit)); $EZ = array_merge(...array_map('mrNewLetters', [101, 102, 103])); $w = fn($a, $z) => mrWordsLen($a, $z); $b = $base + ['all' => mrLearned($unit), 'noun' => 'huruf'];
        $ks = fn($x, $n = 1) => mrS('kunci', $b + $x, $n); $kd = fn($x, $n = 1) => mrS('kuncid', $b + $x, $n);
        $S = match ($lv) { 1 => [$ks(['letters' => $EZ, 'hint' => true], 4)], 2 => [$ks(['letters' => $LT], 4)], 3 => [$kd(['letters' => $LT], 4)],
            4 => [$ks(['words' => $w(2, 3)], 3), $ks(['letters' => $LT])], 5 => [$kd(['words' => $w(2, 3)], 4), $kd(['letters' => $LT])],
            default => [$ks(['letters' => $LT]), $kd(['letters' => $LT]), $ks(['words' => $w(2, 3)], 2), $kd(['words' => $w(2, 3)], 2)] };
    } elseif ($k === 'kirimk' || $k === 'kirimp' || $k === 'ulasan4') {
        $th = $k === 'kirimk' ? [2, 2.3, 6] : [2, 2.2, 5]; $b = $base + ['all' => mrLearned($unit), 'noun' => '', 'th' => $th]; $NM = array_values(array_filter(mrNames(), fn($x) => strlen($x) >= 4));
        $t = fn(string $kd, bool $h, array $x = [], int $n = 1) => mrS("kt:$kd:" . ($h ? 'h' : 's'), $b + $x, $n);
        if ($k === 'kirimk') {
            $w23 = mrWordsLen(2, 3); $w35 = mrWordsLen(3, 5); $w57 = array_merge(mrWordsLen(5, 7), $NM); $w46 = mrWordsLen(4, 6);
            $S = match ($lv) { 1 => [$t('kata', false, ['words' => $w23], 4)], 2 => [$t('kata', false, ['words' => $w35], 4)], 3 => [$t('kata', true, ['words' => $w35], 4)], 4 => [$t('kata', false, ['words' => $w57], 4)],
                5 => [$t('kata', true, ['words' => $w46], 4)], default => [$t('kata', false, ['words' => $w35], 2), $t('kata', true, ['words' => $w35], 2), $t('kata', false, ['words' => $w57]), $t('kata', true, ['words' => $w46])] };
        } elseif ($k === 'kirimp') {
            $w = mrWordsLen(2, 5);
            $S = match ($lv) { 1 => [$t('angka', false, ['len' => [1, 3]], 4)], 2 => [$t('angka', true, ['len' => [2, 4]], 4)], 3 => [$t('jam', false, [], 3), $t('jam', true)], 4 => [$t('tanda', false, ['words' => $w], 4)],
                5 => [$t('frase', false, ['words' => $w], 3), $t('frase', true, ['words' => $w])], 6 => [$t('pro', false, ['words' => $w], 4)], 7 => [$t('pesan', true, [], 3), $t('pesan', false)],
                default => [$t('angka', false, ['len' => [2, 4]]), $t('jam', true), $t('tanda', false, ['words' => $w]), $t('frase', true, ['words' => $w]), $t('pro', false, ['words' => $w], 2), $t('pesan', true, [], 2)] };
        } else {
            $w = mrWordsLen(2, 5);
            $S = match ($lv) { 1 => [$t('huruf', false, [], 4), $t('angka', false, ['len' => [1, 3]], 2)], 2 => [$t('kata', true, ['words' => $w], 4)], 3 => [$t('pesan', false, [], 3), $t('frase', false, ['words' => $w])],
                default => [$t('pesan', true, [], 2), $t('pro', true, ['words' => $w], 2), $t('jam', true), $t('tanda', false, ['words' => $w])] };
        }
    } else {   // ulasan3
        $P = mrItems('prosign'); $A = mrItems('singkatan'); $W = array_merge(mrWordsLen(2, 8), mrNames()); $b = $base + ['all' => mrLearned($unit), 'noun' => ''];
        $kp = mrS('katap', $b + ['words' => $W], 2); $kt = mrS('kata', $b + ['words' => $W], 3); $it = fn($I) => array_merge($b, ['items' => $I, 'all' => $I]);
        $S = match ($lv) { 1 => [$kp, $kt, mrS('frase', $b + ['words' => $W, 'n' => 2], 1)], 2 => [mrS('arti', $it($P)), mrS('arti', $it($A), 2), mrS('tulis', $it($P)), mrS('tulis', $it($A), 2), mrS('tukar', $b)],
            3 => [mrS('pesan:c', $b + ['wc' => [3, 10]], 2), mrS('pesan:t', $b + ['wc' => [3, 10]], 3)],
            default => [mrS('katap', $b + ['words' => $W]), mrS('kata', $b + ['words' => $W]), mrS('arti', $it($A)), mrS('tulis', $it(array_merge($P, $A))), mrS('akhir', $it($P)), mrS('pesan:c', $b + ['wc' => [3, 10]]), mrS('pesan:t', $b + ['wc' => [3, 10]], 2), mrS('tukar', $b)] };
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
        'katap' => mrGenKataPilih($p), 'frase' => mrGenFrase($p), 'arti' => mrGenArti($p), 'sandi' => mrGenSandi($p), 'pasangarti' => mrGenPasangArti($p), 'tulis' => mrGenTulis($p), 'akhir' => mrGenAkhir($p), 'tukar' => mrGenTukar($p),
        'pesan:c' => mrGenPesan($p, false), 'pesan:t' => mrGenPesan($p, true), 'kirim' => mrGenKirim($p, false), 'kirimd' => mrGenKirim($p, true), 'kunci' => mrGenKunci($p, false), 'kuncid' => mrGenKunci($p, true),
        'kt:angka:s' => mrGenKunciT($p, false, 'angka'), 'kt:angka:h' => mrGenKunciT($p, true, 'angka'), 'kt:jam:s' => mrGenKunciT($p, false, 'jam'), 'kt:jam:h' => mrGenKunciT($p, true, 'jam'), 'kt:kata:s' => mrGenKunciT($p, false, 'kata'), 'kt:kata:h' => mrGenKunciT($p, true, 'kata'),
        'kt:tanda:s' => mrGenKunciT($p, false, 'tanda'), 'kt:tanda:h' => mrGenKunciT($p, true, 'tanda'), 'kt:frase:s' => mrGenKunciT($p, false, 'frase'), 'kt:frase:h' => mrGenKunciT($p, true, 'frase'),
        'kt:pro:s' => mrGenKunciT($p, false, 'pro'), 'kt:pro:h' => mrGenKunciT($p, true, 'pro'), 'kt:pesan:s' => mrGenKunciT($p, false, 'pesan'), 'kt:pesan:h' => mrGenKunciT($p, true, 'pesan'), 'kt:huruf:s' => mrGenKunciT($p, false, 'huruf'), 'kt:huruf:h' => mrGenKunciT($p, true, 'huruf'),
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
