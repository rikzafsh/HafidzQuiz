<?php
// Data Pawukon: siklus (saptawara, pancawara, sadwara, wuku), neptu, istilah hari relatif, dan hitungan modulo.
// Semua indeks siklus berbasis 0 di kode; nomor urut yang tampil kepada pengguna berbasis 1.
const PW = 'pawukon';

function pwCycles(): array {
    return [
        'sapta' => ['name' => 'saptawara', 'item' => 'hari', 'items' => ['Ahad', 'Sĕnin', 'Sĕlasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'], 'neptu' => [5, 4, 3, 7, 8, 6, 9]],
        'panca' => ['name' => 'pancawara', 'item' => 'pasaran', 'items' => ['Lĕgi', 'Pahiṅ', 'Pon', 'Wagé', 'Kliwon'], 'neptu' => [5, 9, 7, 4, 8]],
        'sad'   => ['name' => 'sadwara', 'item' => 'paringkelan', 'items' => ['Tuṅlé', 'Aryaṅ', 'Wurukuṅ', 'Paniṅron', 'Uwas', 'Mawulu'], 'neptu' => null],
        'wuku'  => ['name' => 'wuku', 'item' => 'wuku', 'unit' => 'pekan', 'items' => ['Sintå', 'Landĕp', 'Wukir', 'Kuraṇṭil', 'Tolu', 'Gumbrĕg', 'Warigalit', 'Warigaguṅ', 'Juluṅwaṅi', 'Suṅsaṅ', 'Galuṅan', 'Kuniṅan', 'Laṅkir', 'Måndåsiya', 'Juluṅpujut', 'Pahaṅ', 'Kuruwelut', 'Marakèh', 'Tambir', 'Mĕdaṅkuṅan', 'Maktal', 'Wuyé', 'Manahil', 'Praṅbakat', 'Bålå', 'Wugu', 'Wayaṅ', 'Kulawu', 'Ḍukut', 'Watugunuṅ'], 'neptu' => null],   // 30 wuku x 7 hari = 210 hari
    ];
}
function pwCycle(string $k): array { return pwCycles()[$k]; }
function pwMod(int $a, int $n): int { return (($a % $n) + $n) % $n; }

// Istilah posisi relatif terhadap hari ini (H). Hanya istilah ini yang dipakai; selebihnya "n hari yang lalu / lagi".
function pwTerms(): array { return [-2 => 'selumbari', -1 => 'kemarin', 0 => 'hari ini', 1 => 'besok', 2 => 'lusa', 3 => 'tulat', 4 => 'tubin']; }
function pwTermMark(int $off, bool $cap = false): string {   // [[ ]] = ada hint di klien
    $t = pwTerms()[$off]; if ($cap) $t = pwCap($t); return in_array($off, [-2, 2, 3, 4], true) ? "[[$t]]" : $t;
}
function pwCap(string $s): string { return mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1); }
function pwWord(int $n): string { return [1 => 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh'][$n] ?? (string)$n; }

// Weton = pasangan [indeks hari (0-6), indeks pasaran (0-4)].
function pwWetonName(array $w): string { $s = pwCycle('sapta')['items']; $p = pwCycle('panca')['items']; return $s[$w[0]] . ' ' . $p[$w[1]]; }
function pwWetonShift(array $w, int $d): array { return [pwMod($w[0] + $d, 7), pwMod($w[1] + $d, 5)]; }
function pwNeptuWeton(array $w): int { return pwCycle('sapta')['neptu'][$w[0]] + pwCycle('panca')['neptu'][$w[1]]; }

function pwKamus(): array {
    static $K; if ($K === null) { $K = json_decode((string)file_get_contents(ROOT . '/data/pawukon/kamus.json'), true) ?: []; }
    return $K;
}

// ---------- wuku ----------
// Wuku berganti tiap hari Ahad (indeks hari 0) dan berjalan 7 hari: 30 wuku x 7 hari = 210 hari.
function pwWukuNames(): array { return pwCycle('wuku')['items']; }
function pwWukuSegments(): array { $o = []; for ($i = 0; $i < 6; $i++) $o[] = [$i * 5, $i * 5 + 4]; return $o; }   // 6 segmen x 5 wuku (indeks inklusif)
function pwWukuMove(int $h, int $w, int $delta): array {   // [hari baru, wuku baru]; wuku maju satu tiap melewati batas Ahad
    $x = $h + $delta; return [pwMod($x, 7), pwMod($w + (int)floor($x / 7), 30)];
}
