<?php
// Isi layar pengantar per unit dan level (ditampilkan sekali sebelum level; bisa dilihat lagi). Teks boleh memuat [[istilah]] untuk hint.
// Blok: ['h'=>judul kecil] ['p'=>paragraf] ['ul'=>[..]] ['ol'=>[..]] ['table'=>['head'=>[..],'rows'=>[[..]]]] ['ex'=>contoh]
//       ['audio'=>[['label'=>'A','sub'=>'di-dah','audio'=>jadwal], ...]]  (tombol contoh bunyi; jadwalnya dari mrSchedule)
function mrLetterTable(array $letters): array {   // huruf/angka: Simbol | Pola | Ritme; tanda baca: Tanda | Nama | Pola | Ritme
    $punct = $letters && !ctype_alnum($letters[0]);
    if ($punct) return ['table' => ['head' => ['Tanda', 'Nama', 'Pola', 'Ritme'], 'rows' => array_map(fn($x) => [$x, mrSymName($x), mrDots(mrPat($x)), mrDi(mrPat($x))], $letters)]];
    return ['table' => ['head' => [ctype_digit($letters[0] ?? 'A') ? 'Angka' : 'Huruf', 'Pola', 'Ritme'], 'rows' => array_map(fn($x) => [$x, mrDots(mrPat($x)), mrDi(mrPat($x))], $letters)]];
}
function mrLetterAudio(array $letters): array {
    return ['audio' => array_map(fn($x) => ['label' => $x, 'sub' => ctype_alnum($x) ? mrDi(mrPat($x)) : mrSymName($x), 'audio' => mrSchedule($x, 18, 18)], $letters)];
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
    if ($m['kind'] === 'angka') {
        $N = mrNewLetters($unit);
        $rule = $unit === 201
            ? 'Pada angka 1 sampai 5, jumlah [[di]] di depan sama dengan nilai angkanya, sisanya [[dah]]. Jadi 1 = di lalu empat dah, 2 = dua di lalu tiga dah, dan seterusnya sampai 5 = lima di.'
            : 'Angka 6 sampai 9 memakai aturan yang dibalik: jumlah dah di depan sama dengan nilai angka dikurangi 5, sisanya di. Jadi 6 = satu dah lalu empat di, 7 = dua dah lalu tiga di, 8 = tiga dah lalu dua di, 9 = empat dah lalu satu di. Angka 0 adalah lima dah.';
        return ['title' => $unit === 201 ? 'Angka 1 sampai 5' : 'Angka 6 sampai 0', 'blocks' => [
            ['p' => 'Angka Morse punya aturan, jadi tidak perlu dihafal satu per satu. Setiap angka terdiri dari lima bunyi.'], ['p' => $rule], mrLetterTable($N), mrLetterAudio($N),
            ['ul' => $unit === 201 ? ['Dengarkan di mana bunyi pendek berganti menjadi panjang: itu kuncinya.', 'Angka 5 adalah lima di; angka 1 hanya satu di lalu empat dah.'] : ['Dengarkan di mana bunyi panjang berganti menjadi pendek.', 'Angka 0 terdengar rata: lima dah.', 'Angka 1 sampai 5 yang lama tetap muncul sebagai soal pembanding.']]]];
    }
    if ($m['kind'] === 'jamtel') return ['title' => 'Jam, tanggal, dan nomor', 'blocks' => [
        ['p' => 'Dalam pemakaian nyata, angka dikirim berurutan tanpa tanda. Tiga bentuk yang dilatih di sini:'],
        ['ul' => ['Jam: empat angka, jam lalu menit. 1432 berarti pukul 14.32.', 'Tanggal: enam angka, hari, bulan, lalu tahun dua digit. 071226 berarti 7 Desember 2026.', 'Nomor telepon: enam sampai delapan angka.']],
        ['audio' => [['label' => 'Jam', 'sub' => '1432', 'audio' => mrSchedule('1432', 18, 10)], ['label' => 'Tanggal', 'sub' => '071226', 'audio' => mrSchedule('071226', 18, 10)], ['label' => 'Nomor', 'sub' => '08123456', 'audio' => mrSchedule('08123456', 18, 10)]]],
        ['ul' => ['Pada soal ketik, ketik angkanya saja, tanpa titik atau strip.', 'Pilihan jawaban menampilkan bentuk yang mudah dibaca (14.32, 07-12-26) walau yang kamu dengar hanya angka.']]]];
    if ($m['kind'] === 'tanda') {
        $N = mrNewLetters($unit);
        return ['title' => 'Tanda baca', 'blocks' => [
            ['p' => 'Tanda baca panjang bunyinya (lima sampai enam bunyi), jadi mudah dikenali dari ritme dan panjangnya. Lima tanda yang dipakai di sini:'], mrLetterTable($N), mrLetterAudio($N),
            ['ul' => ['Titik dan koma sama-sama enam bunyi: titik berselang di-dah, koma dua dah, dua di, dua dah.', 'Tanda tanya diawali dua di dan ditutup dua di dengan dua dah di tengah.', 'Saat mengetik, ketik tandanya persis: . , ? / =']]]];
    }
    if ($m['kind'] === 'ulasan2') {
        $rows = []; foreach ([1, 2, 3, 4, 5] as $a) { $rows[] = [(string)$a, mrDots(mrPat((string)$a)), (string)($a === 5 ? 0 : $a + 5), mrDots(mrPat((string)($a === 5 ? 0 : $a + 5)))]; }
        $P = mrPunctOnly(mrLearned(205));
        return ['title' => 'Ringkasan angka dan tanda', 'blocks' => [
            ['p' => 'Ulasan ini opsional dan tidak menahan unit lain. Tabel ini hanya untuk mengingat; saat berlatih, jawablah dari bunyi.'],
            ['table' => ['head' => ['Angka', 'Pola', 'Angka', 'Pola'], 'rows' => $rows]],
            ['table' => ['head' => ['Tanda', 'Nama', 'Pola'], 'rows' => array_map(fn($x) => [$x, mrSymName($x), mrDots(mrPat($x))], $P)]],
            ['ul' => ['Angka 1 sampai 5: jumlah di di depan sama dengan nilainya. Angka 6 sampai 9: jumlah dah di depan sama dengan nilai dikurangi 5. Angka 0: lima dah.']]]];
    }
    $ex = fn(array $T, int $e = 12) => ['audio' => array_map(fn($x) => ['label' => $x, 'sub' => '', 'audio' => mrSchedule($x, 18, $e)], $T)];
    if ($m['kind'] === 'kata1') return ['title' => 'Mendengar kata', 'blocks' => [
        ['p' => 'Sekarang kamu mendengar kata utuh. Jangan mengeja huruf satu per satu: kenali irama kata sebagai satu bentuk, seperti mengenali lagu dari nadanya.'],
        $ex(['ITU', 'ANAK', 'KAMI', 'DUA']),
        ['ul' => ['Kata pendek biasanya sudah bisa ditebak dari huruf pertama dan panjang iramanya, tetapi tetap simak sampai habis.', 'Pada soal ketik, spasi dan huruf besar atau kecil tidak berpengaruh.', 'Terlalu cepat? Tekan Lambat di soal mana saja.']]]];
    if ($m['kind'] === 'kata2') return ['title' => 'Kata panjang dan nama', 'blocks' => [
        ['p' => 'Kata makin panjang, dan mulai ada nama kota dan nama orang. Dengarkan kelompok huruf yang sering muncul bersama (misalnya AN, NG, KA), bukan huruf tunggal.'],
        $ex(['BANDUNG', 'JAKARTA', 'SITI', 'MAKASSAR']),
        ['ul' => ['Nama tidak ada di kamus, jadi telingamu yang bekerja: ketik apa yang terdengar.', 'Jika ada huruf yang terlewat, tetap ketik sisanya; setiap jawaban yang salah memberi petunjuk ejaan yang benar.']]]];
    if ($m['kind'] === 'prosign') { $I = mrItems('prosign');
        return ['title' => 'Prosign', 'blocks' => [
            ['p' => '[[Prosign]] adalah kode pengatur percakapan. Ia dikirim sebagai satu bunyi panjang tanpa jeda antarhuruf, jadi AR bukan "A lalu R" melainkan satu irama: di-dah-di-dah-dit.'],
            ['table' => ['head' => ['Prosign', 'Arti', 'Pola'], 'rows' => array_map(fn($x) => [$x['kode'], $x['arti'], mrDots(mrTokPat($x['tok']))], $I)]],
            ['audio' => array_map(fn($x) => ['label' => $x['kode'], 'sub' => $x['arti'], 'audio' => mrSchedule($x['tok'], 18, 14)], $I)],
            ['ul' => ['AR menutup pesan, SK menutup hubungan, K mempersilakan lawan bicara mengirim.', 'BT berbunyi sama dengan tanda sama dengan (=): dalam pesan ia dipakai sebagai pemisah bagian.', 'K hanyalah huruf K yang dipakai sebagai prosign.']]]]; }
    if ($m['kind'] === 'singkatan') { $I = mrItems('singkatan');
        return ['title' => 'Singkatan umum', 'blocks' => [
            ['p' => 'Pengirim Morse memendekkan kata agar cepat. Daftar ini kecil dan tetap; ia dikirim huruf demi huruf seperti kata biasa.'],
            ['table' => ['head' => ['Singkatan', 'Arti'], 'rows' => array_map(fn($x) => [$x['kode'], $x['arti']], $I)]],
            ['audio' => array_map(fn($x) => ['label' => $x['kode'], 'sub' => $x['arti'], 'audio' => mrSchedule($x['tok'], 18, 14)], array_slice($I, 0, 5))],
            ['ul' => ['CQ dipakai untuk memanggil siapa saja yang mendengar; DE berarti "dari" dan diikuti tanda panggilan pengirim.', 'Kode berawalan Q (QTH, QSL) adalah singkatan baku, bukan kata biasa.', 'Tanda panggilan berupa huruf dan angka, misalnya YB1ABC.']]]]; }
    if ($m['kind'] === 'pesan') return ['title' => 'Pesan lengkap', 'blocks' => [
        ['p' => 'Pesan nyata berisi kata, angka, dan tanda baca. Bacalah artinya sambil mendengar: pesan yang bermakna lebih mudah diingat daripada deretan huruf.'],
        ['audio' => [['label' => 'JEMPUT SAYA JAM 1500.', 'sub' => 'Contoh pesan', 'audio' => mrSchedule('JEMPUT SAYA JAM 1500.', 18, 14)], ['label' => 'RAPAT DIMULAI 0900.', 'sub' => 'Contoh pesan', 'audio' => mrSchedule('RAPAT DIMULAI 0900.', 18, 14)]]],
        ['ul' => ['Pada soal pilih, pengecoh hanya berbeda satu kata, satu angka, atau urutan: simak sampai akhir.', 'Pada soal ketik, ketik tanda baca juga, spasi boleh dilewati.', 'Level terakhir mendekati kecepatan penuh (18 wpm).']]]];
    if ($m['kind'] === 'ulasan3') return ['title' => 'Ringkasan kata dan pesan', 'blocks' => [
        ['p' => 'Ulasan ini opsional dan tidak menahan unit lain. Jawablah dari bunyi.'],
        ['table' => ['head' => ['Prosign', 'Arti'], 'rows' => array_map(fn($x) => [$x['kode'], $x['arti']], mrItems('prosign'))]],
        ['table' => ['head' => ['Singkatan', 'Arti'], 'rows' => array_map(fn($x) => [$x['kode'], $x['arti']], mrItems('singkatan'))]],
        ['ul' => ['Prosign dikirim tanpa jeda antarhuruf; singkatan dikirim huruf demi huruf.']]]];
    if ($m['kind'] === 'kirim2') return ['title' => 'Mengirim Morse dengan dua tombol', 'blocks' => [
        ['p' => 'Kini giliranmu mengirim. Di unit ini kamu memakai dua tombol: [[di]] (·) dan [[dah]] (−). Tidak ada waktu yang dinilai: yang diperiksa hanya urutan di dan dah.'],
        ['ol' => ['Tekan di atau dah sesuai huruf yang diminta; layar menampilkan hasil kirimanmu.', 'Pindah ke huruf berikutnya dengan tombol Huruf berikut. Tidak perlu menekannya setelah huruf terakhir.', 'Salah tekan? Tombol Hapus menghapus satu bunyi (atau satu jeda huruf).', 'Tekan Periksa. Server membaca kirimanmu dan memberi tahu apa yang diterimanya.']],
        ['audio' => [['label' => 'A', 'sub' => 'di-dah', 'audio' => mrSchedule('A', 18, 18)], ['label' => 'N', 'sub' => 'dah-di', 'audio' => mrSchedule('N', 18, 18)]]],
        ['ul' => ['Di PC: titik atau Z = di, strip atau X = dah, Spasi = huruf berikut, Backspace = hapus, Enter = periksa.', 'Setiap tekan terdengar sebagai nada pendek (di) atau panjang (dah).', 'Level terakhir memakai soal dengar lalu kirim: huruf atau kata dibunyikan, kamu mengirimkannya kembali.']]]];
    if ($m['kind'] === 'kunci') return ['title' => 'Mengirim dengan satu kunci', 'blocks' => [
        ['p' => 'Kunci Morse sebenarnya hanya satu tombol: tekanan pendek = di, tekanan panjang = dah. Di unit ini kamu mengetuk satu area besar di layar (di PC: tahan Spasi).'],
        ['ol' => ['Kalibrasi: ketuk pendek lima kali dengan ritme yang nyaman. Rata-rata ketukanmu menjadi satu satuan waktu.', 'Dah adalah tekanan sekitar tiga kali lebih lama dari di.', 'Beri jeda sedikit lebih panjang di antara huruf daripada di dalam huruf.', 'Layar menampilkan pratinjau bacaan kirimanmu; server yang menentukan hasil akhirnya.']],
        ['ul' => ['Toleransinya lebar: ketukan tidak perlu sempurna, yang penting jelas pendek atau panjang.', 'Kalibrasi tidak mengurangi nyawa bila gagal; ulangi sampai ketukannya rata.', 'Tombol Ulangi menghapus ketukan di soal yang sedang dikerjakan.']]]];
    if ($m['kind'] === 'kirimk') return ['title' => 'Mengirim kata', 'blocks' => [
        ['p' => 'Sekarang jeda mulai dinilai lebih ketat: antarhuruf harus terasa lebih panjang daripada di dalam huruf (kira-kira tiga kali satu ketukan di).'],
        ['ul' => ['Pratinjau di layar menunjukkan bagaimana kirimanmu akan dibaca; kosongkan dengan Ulangi bila ragu.', 'Ritme yang tetap lebih penting daripada cepat. Tempomu mengikuti kalibrasi di unit 402.', 'Pada soal dengar-lalu-kirim, putar ulang secukupnya lalu kirim huruf demi huruf.']]]];
    if ($m['kind'] === 'kirimp') return ['title' => 'Mengirim pesan', 'blocks' => [
        ['p' => 'Pesan memuat angka, tanda baca, dua kata atau lebih, dan [[prosign]]. Jeda antarkata harus jelas lebih panjang (kira-kira tujuh kali satu ketukan di).'],
        ['table' => ['head' => ['Prosign', 'Pola', 'Arti'], 'rows' => array_map(fn($x) => [$x['kode'], mrDots(mrTokPat($x['tok'])), $x['arti']], array_filter(mrItems('prosign'), fn($x) => in_array($x['kode'], ['AR', 'SK', 'AS'], true)))]],
        ['ul' => ['Prosign ditulis ⟨AR⟩ di layar: kirim semua bunyinya tanpa jeda antarhuruf (AR = di-dah-di-dah-dit).', 'Angka dan tanda baca dikirim seperti huruf; polanya ada di Section 2.', 'Server membaca ketukanmu dengan toleransi yang sedikit lebih ketat daripada unit sebelumnya.']]]];
    if ($m['kind'] === 'ulasan4') return ['title' => 'Ulasan mengirim', 'blocks' => [
        ['p' => 'Ulasan ini opsional dan tidak menahan unit lain: kirim huruf, angka, kata, dan pesan dengan kunci.'],
        ['ul' => ['Jaga tempo yang tetap dan jeda antarhuruf serta antarkata yang jelas.', 'Prosign dikirim tanpa jeda antarhuruf.']]]];
    $N = mrNewLetters($unit); if (!$N) return null;
    return ['title' => 'Huruf baru: ' . implode(' ', $N), 'blocks' => [
        ['p' => 'Dengarkan tiap huruf dulu, lalu hafalkan iramanya.'], mrLetterTable($N), mrLetterAudio($N), ['ul' => mrUnitTips($unit)]]];
}
