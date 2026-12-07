<?php
// Isi layar pengantar per unit dan level (ditampilkan sekali sebelum level; bisa dilihat lagi). Teks boleh memuat [[istilah]] untuk hint.
// Blok: ['h'=>judul kecil] ['p'=>paragraf] ['ul'=>[..]] ['ol'=>[..]] ['table'=>['head'=>[..],'rows'=>[[..]]]] ['ex'=>contoh]
//       ['audio'=>[['label'=>'A','sub'=>'di-dah','audio'=>jadwal], ...]]  (tombol contoh bunyi; jadwalnya dari mrSchedule)
function mrLetterTable(array $letters): array {
    return ['table' => ['head' => ['Huruf', 'Pola', 'Ritme'], 'rows' => array_map(fn($x) => [$x, mrDots(mrPat($x)), mrDi(mrPat($x))], $letters)]];
}
function mrLetterAudio(array $letters): array {
    return ['audio' => array_map(fn($x) => ['label' => $x, 'sub' => mrDi(mrPat($x)), 'audio' => mrSchedule($x, 18, 18)], $letters)];
}
function mrUnitTips(int $unit): array {
    return [
        101 => ['E hanya satu \'dit\' dan T hanya satu \'dah\': dua bunyi paling sederhana.', 'A diawali pendek lalu panjang (di-dah); N kebalikannya (dah-di).'],
        102 => ['M dan O sama-sama \'panjang-panjang\': M dua dah, O tiga dah.', 'I dua dit; R berirama di-dah-dit.'],
        103 => ['S tiga dit; bedakan dari I (dua dit) lewat panjangnya.', 'U dua dit lalu dah. D dah lalu dua dit. K dah-di-dah.'],
        104 => ['H empat dit, lebih panjang dari S (tiga dit): dengarkan panjangnya.', 'G dah-dah-dit, W di-dah-dah, L di-dah-di-dit.'],
        105 => ['V terdengar seperti S yang ditutup dah; bedakan dari U (dua dit lalu dah).', 'F di-di-dah-dit, B dah-di-di-dit, P di-dah-dah-dit.'],
        106 => ['J: di lalu tiga dah. Q: dah-dah-di-dah. C: dah-di-dah-dit.', 'Huruf-huruf ini jarang dipakai, jadi hanya tiga di unit ini.'],
        107 => ['X: dah-di-di-dah. Y: dah-di-dah-dah. Z: dah-dah-di-dit.', 'Dengan unit ini seluruh 26 huruf selesai.'],
    ][$unit] ?? [];
}
function mrIntro(int $unit, int $lv): ?array {
    $m = mrUnitMeta($unit); if (!in_array($lv, mrIntroLevels($unit), true)) return null;
    if ($m['kind'] === 'ulasan') {
        $all = mrLearned(108); $h = intdiv(count($all) + 1, 2); $rows = [];
        $L = mrUnitLetters(); $alpha = $all; sort($alpha);   // tampilan berabjad: dua kolom huruf per baris
        $half = (int)ceil(count($alpha) / 2);
        for ($i = 0; $i < $half; $i++) { $a = $alpha[$i]; $b = $alpha[$i + $half] ?? null; $rows[] = [$a, mrDots(mrPat($a)), $b ?? '', $b ? mrDots(mrPat($b)) : '']; }
        return ['title' => 'Ringkasan alfabet Morse', 'blocks' => [
            ['p' => 'Ulasan ini opsional dan tidak menahan unit lain. Tabel ini hanya untuk mengingat; saat berlatih, jawablah dari bunyi.'],
            ['table' => ['head' => ['Huruf', 'Pola', 'Huruf', 'Pola'], 'rows' => $rows]],
            ['ul' => ['Tahan satu irama, jangan menghitung titik.', 'Huruf yang sering tertukar: S/H, U/V, B/D, G/Q, K/R, A/N, M/O.']]]];
    }
    if ($unit === 101) switch ($lv) {
    case 1:
        $N = mrNewLetters(101);
        return ['title' => 'Mengenal Morse', 'blocks' => [
            ['p' => '[[Morse]] menyampaikan huruf lewat bunyi pendek ([[di]]) dan panjang ([[dah]]). Kamu akan belajar mendengarnya sebagai irama, bukan menghitung titik dan garis.'],
            ['p' => 'Kita mulai dari empat huruf yang bunyinya paling berbeda. Ketuk tiap tombol untuk mendengarnya.'],
            mrLetterTable($N), mrLetterAudio($N),
            ['ul' => mrUnitTips(101)]]];
    case 3:
        return ['title' => 'Cara berlatih', 'blocks' => [
            ['p' => 'Metode yang dipakai di sini ([[Farnsworth]]) membuat tiap huruf dibunyikan cepat, tetapi jeda antarhurufnya lebar. Jeda itu dirapatkan bertahap sampai kecepatan normal.'],
            ['ul' => ['Jawab dari kesan pertama. Jangan menerjemahkan titik dan garis satu per satu.', 'Tombol putar mengulang bunyi; tombol Lambat memperlambat. Di desktop, tekan Spasi untuk memutar ulang.',
                      'Di ujian, bunyi hanya boleh diputar tiga kali (putaran pertama dan dua ulangan).', 'Ulangi bunyi yang sama berkali-kali sebelum menebak: itu bagian dari belajar.']],
            ['p' => 'Kecepatan huruf tetap 18 [[wpm]], sedangkan [[kecepatan efektif]] naik dari 5 wpm secara bertahap.']]];
    case 5:
        return ['title' => 'Mengetik jawaban', 'blocks' => [
            ['p' => 'Pada soal ketik, dengarkan bunyinya lalu tulis hurufnya tanpa spasi. Huruf besar dan kecil dianggap sama.'],
            ['ul' => ['Enter memeriksa jawaban; Enter pada kolom kosong memutar ulang bunyi.', 'Soal [[kelompok huruf]] berisi huruf acak, bukan kata, agar kamu mendengar hurufnya, bukan menebak.', 'Beberapa soal berisi kata nyata yang hurufnya sudah kamu pelajari.']],
            ['p' => 'Contoh: bunyi ini adalah huruf TEA. Ketik TEA.'], ['audio' => [['label' => 'Putar contoh', 'sub' => 'TEA', 'audio' => mrSchedule('TEA', 18, 7)]]]]];
    }
    $N = mrNewLetters($unit); if (!$N) return null;
    return ['title' => 'Huruf baru: ' . implode(' ', $N), 'blocks' => [
        ['p' => 'Dengarkan tiap huruf dulu, lalu hafalkan iramanya.'], mrLetterTable($N), mrLetterAudio($N), ['ul' => mrUnitTips($unit)]]];
}
