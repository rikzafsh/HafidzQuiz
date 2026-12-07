<?php
// Data Morse: pola huruf/angka/tanda, lafal ritme ("di-dah"), huruf tiap unit, pasangan huruf yang mudah tertukar, dan jadwal bunyi.
// Pola ditulis dengan '.' (di) dan '-' (dah); tampilan memakai · dan −.
const MR = 'morse';

function mrPatterns(): array {
    return [
        'A' => '.-', 'B' => '-...', 'C' => '-.-.', 'D' => '-..', 'E' => '.', 'F' => '..-.', 'G' => '--.', 'H' => '....', 'I' => '..', 'J' => '.---', 'K' => '-.-', 'L' => '.-..', 'M' => '--',
        'N' => '-.', 'O' => '---', 'P' => '.--.', 'Q' => '--.-', 'R' => '.-.', 'S' => '...', 'T' => '-', 'U' => '..-', 'V' => '...-', 'W' => '.--', 'X' => '-..-', 'Y' => '-.--', 'Z' => '--..',
        '1' => '.----', '2' => '..---', '3' => '...--', '4' => '....-', '5' => '.....', '6' => '-....', '7' => '--...', '8' => '---..', '9' => '----.', '0' => '-----',
        '.' => '.-.-.-', ',' => '--..--', '?' => '..--..', '/' => '-..-.', '=' => '-...-',
    ];
}
function mrPat(string $ch): string { return mrPatterns()[$ch]; }
function mrDots(string $pat): string { return strtr($pat, ['.' => '·', '-' => '−']); }   // tampilan: ·−·
function mrDi(string $pat): string {   // lafal ritme: .- -> "di-dah"; titik terakhir dilafalkan "dit"
    $o = []; $n = strlen($pat); for ($i = 0; $i < $n; $i++) $o[] = $pat[$i] === '-' ? 'dah' : ($i === $n - 1 ? 'dit' : 'di'); return implode('-', $o);
}
function mrLetterInfo(string $ch): string { return (ctype_alnum($ch) ? $ch : mrSymName($ch) . ' ' . $ch) . ': ' . mrDi(mrPat($ch)) . ' (' . mrDots(mrPat($ch)) . ')'; }

// Simbol baru tiap unit inti (huruf, angka, tanda baca). Urutan huruf mengikuti kontras bunyi, bukan abjad. Unit 203 (angka campur) tidak mengenalkan simbol baru.
function mrUnitLetters(): array {
    return [101 => ['E', 'T', 'A', 'N'], 102 => ['M', 'I', 'O', 'R'], 103 => ['S', 'U', 'D', 'K'], 104 => ['G', 'W', 'H', 'L'], 105 => ['F', 'B', 'P', 'V'], 106 => ['C', 'J', 'Q'], 107 => ['X', 'Y', 'Z'],
        201 => ['1', '2', '3', '4', '5'], 202 => ['6', '7', '8', '9', '0'], 204 => ['.', ',', '?', '/', '=']];
}
function mrNewLetters(int $unit): array { return mrUnitLetters()[$unit] ?? []; }
function mrLearned(int $unit): array {   // simbol yang sudah dipelajari sampai unit ini (unit ulasan ikut: semua sampai nomornya)
    $o = []; foreach (mrUnitLetters() as $u => $ls) if ($u <= $unit) $o = array_merge($o, $ls); return $o;
}
function mrOldLetters(int $unit): array { return array_values(array_diff(mrLearned($unit), mrNewLetters($unit))); }
function mrLettersOnly(array $s): array { return array_values(array_filter($s, 'ctype_alpha')); }
function mrDigitsOnly(array $s): array { return array_values(array_filter($s, 'ctype_digit')); }
function mrPunctOnly(array $s): array { return array_values(array_filter($s, fn($x) => !ctype_alnum($x))); }
function mrNoun(string $ch): string { return ctype_alpha($ch) ? 'huruf' : (ctype_digit($ch) ? 'angka' : 'tanda'); }
function mrSymName(string $ch): string { return ['.' => 'titik', ',' => 'koma', '?' => 'tanda tanya', '/' => 'garis miring', '=' => 'sama dengan'][$ch] ?? $ch; }

// Pasangan yang mudah tertukar di telinga; dipakai sebagai pengecoh utama.
function mrConfusable(): array {
    return [['S', 'H'], ['U', 'V'], ['B', 'D'], ['G', 'Q'], ['K', 'R'], ['A', 'N'], ['M', 'O'], ['X', 'B'], ['C', 'K'], ['F', 'L'], ['W', 'P'], ['I', 'S'], ['E', 'I'], ['T', 'M'], ['U', 'W'], ['Y', 'Q'], ['Z', 'G'], ['J', 'W'], ['D', 'N'], ['R', 'L']];
}
function mrNear(string $ch, array $pool, int $k): array {   // $k huruf dari $pool yang bunyinya paling dekat dengan $ch (jarak edit pola; pasangan rawan didahulukan)
    $P = mrPatterns(); $conf = []; foreach (mrConfusable() as [$a, $b]) { $conf[$a][$b] = 1; $conf[$b][$a] = 1; }
    $c = []; foreach ($pool as $x) { if ($x === $ch) continue; $d = levenshtein($P[$ch], $P[$x]) - (isset($conf[$ch][$x]) ? 1.5 : 0); $c[] = [$d + mt_rand(0, 99) / 100, $x]; }
    usort($c, fn($a, $b) => $a[0] <=> $b[0]);
    $near = array_slice(array_column($c, 1), 0, min(count($c), $k + 2)); shuffle($near); return array_slice($near, 0, $k);
}

// ---------- jadwal bunyi ----------
// Satuan "di" = 1200 / wpm ms. Jeda di dalam huruf = 1 satuan. Antarhuruf = 3 satuan jeda, antarkata = 7 satuan jeda. Bila kecepatan efektif < kecepatan huruf,
// satuan jeda dilebarkan (Farnsworth): t = (60c - 37.2 s) / (19 c s) detik, dengan c kecepatan huruf dan s kecepatan efektif (wpm).
function mrGapUnit(int $c, int $s): float { return $s >= $c ? 1200 / $c : 1000 * (60 * $c - 37.2 * $s) / (19 * $c * $s); }   // ms
function mrSchedule(string $text, int $c = 18, ?int $s = null): array {   // ['ev' => [[mulai_ms, durasi_ms], ...], 'total' => ms]
    $s ??= $c; $u = 1200 / $c; $g = mrGapUnit($c, $s); $P = mrPatterns(); $t = 0.0; $ev = []; $words = preg_split('/\s+/', trim($text)); $first = true;
    foreach ($words as $w) {
        if (!$first) $t += 7 * $g; $first = false; $fc = true;
        foreach (preg_split('//u', $w, -1, PREG_SPLIT_NO_EMPTY) as $ch) {
            if (!isset($P[$ch])) continue; if (!$fc) $t += 3 * $g; $fc = false; $pat = $P[$ch]; $n = strlen($pat);
            for ($i = 0; $i < $n; $i++) { $d = $pat[$i] === '-' ? 3 * $u : $u; $ev[] = [(int)round($t), (int)round($d)]; $t += $d; if ($i < $n - 1) $t += $u; }
        }
    }
    return ['ev' => $ev, 'total' => (int)round($t)];
}
function mrAudio(string $text, int $unit, int $lv, ?int $maxPlays = null): array {   // objek 'audio' pada soal: jadwal tanpa teks
    $a = mrSchedule($text, 18, mrEff($unit, $lv)); if ($maxPlays) $a['max'] = $maxPlays; return $a;
}

// ---------- bank kata dan kamus ----------
function mrWords(): array {
    static $W; if ($W === null) { $W = array_values(array_unique(array_map('mb_strtoupper', json_decode((string)file_get_contents(ROOT . '/data/morse/kata.json'), true) ?: []))); }
    return $W;
}
function mrWordsFor(array $letters, int $min = 3, int $max = 6): array {   // kata yang seluruh hurufnya sudah dipelajari
    $set = array_flip($letters); return array_values(array_filter(mrWords(), function ($w) use ($set, $min, $max) {
        $l = strlen($w); if ($l < $min || $l > $max) return false; for ($i = 0; $i < $l; $i++) if (!isset($set[$w[$i]])) return false; return true; }));
}
function mrKamus(): array {
    static $K; if ($K === null) { $K = json_decode((string)file_get_contents(ROOT . '/data/morse/kamus.json'), true) ?: []; }
    return $K;
}
