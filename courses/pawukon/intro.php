<?php
// Isi layar pengantar per unit dan level (ditampilkan sekali sebelum level; bisa dilihat lagi). Teks boleh memuat [[istilah]] untuk hint.
// Blok: ['h'=>judul kecil] ['p'=>paragraf] ['ul'=>[..]] ['ol'=>[..]] ['table'=>['head'=>[..],'rows'=>[[..]]]] ['ex'=>contoh hitung]
function pwIntroCycle(string $ck, int $lv): array {
    $c = pwCycle($ck); $n = count($c['items']); $I = $c['items']; $nm = $c['name']; $it = $c['item']; $kk = fn($k) => $I[pwMod($k, $n)];
    switch ($lv) {
    case 1:
        return ['title' => "Mengenal $nm", 'blocks' => [
            ['p' => sprintf('[[%s]] adalah siklus %d %s yang berputar terus. Setelah %s kembali lagi ke %s.', $nm, $n, $it, $I[$n - 1], $I[0])],
            ['table' => ['head' => ['No', 'Nama'], 'rows' => array_map(fn($i) => [(string)($i + 1), $I[$i]], array_keys($I))]]]];
    case 3:
        return ['title' => 'Menghafal urutan', 'blocks' => [
            ['p' => "Hafalkan urutan $nm berikut. Latih dengan menyebut nama ke-n dan nomor urut sebuah nama."],
            ['ol' => $I], ['p' => 'Ucapkan berulang: ' . implode(' → ', $I) . ' → ' . $I[0] . ' ...']]];
    case 5:
        $rows = []; foreach (pwTerms() as $o => $t) $rows[] = [pwH($o), pwTermMark($o), ['-2' => 'dua hari sebelum hari ini', '-1' => 'satu hari sebelum hari ini', '0' => 'hari ini (patokan)', '1' => 'satu hari setelah hari ini', '2' => 'dua hari setelah hari ini', '3' => 'tiga hari setelah hari ini', '4' => 'empat hari setelah hari ini'][(string)$o]];
        return ['title' => 'Istilah hari dan hitung dekat', 'blocks' => [
            ['p' => 'Pakai istilah berikut untuk posisi hari terhadap hari ini (H). Hitungan selalu dari hari ini.'],
            ['table' => ['head' => ['Posisi', 'Istilah', 'Artinya'], 'rows' => $rows]],
            ['ex' => sprintf('Contoh: bila hari ini %s, maka besok %s, lusa %s, [[tulat]] %s, [[tubin]] %s. Ke belakang: kemarin %s, [[selumbari]] %s.', $kk(1), $kk(2), $kk(3), $kk(4), $kk(5), $kk(0), $kk(-1))],
            ['p' => 'Untuk selisih lain dipakai "n hari yang lalu" atau "n hari lagi".']]];
    case 7:
        [$k1, $d1] = ['sapta' => [4, 23], 'panca' => [3, 12], 'sad' => [4, 20]][$ck]; [$k2, $d2] = ['sapta' => [3, -18], 'panca' => [4, -12], 'sad' => [2, -15]][$ck];
        return ['title' => "Menghitung jauh: buang kelipatan $n", 'blocks' => [
            ['p' => "Untuk selisih besar, jangan hitung satu per satu. Setiap $n hari, $nm kembali ke nama yang sama, jadi kelipatan $n boleh dibuang. Yang tersisa adalah sisa bagi $n, seperti latihan di unit Hitung Sisa."],
            ['ol' => ["Tulis selisih sebagai kelipatan $n ditambah atau dikurangi sisa kecil (mis. " . ($n * 3 + 1) . " = " . $n . " × 3 + 1 dan " . ($n * 3 - 1) . " = " . $n . " × 3 − 1).", 'Buang kelipatannya, karena tidak mengubah nama.', 'Geser sisanya: maju bila ke depan, mundur bila ke belakang. Tanda "−" pada sisa membalik arah geser.']],
            ['ex' => 'Ke depan: ' . $d1 . ' hari dari ' . $I[$k1] . '. ' . pwStep($c, $k1, $d1)],
            ['ex' => 'Ke belakang: ' . abs($d2) . ' hari yang lalu dari ' . $I[$k2] . '. ' . pwStep($c, $k2, $d2)],
            ['p' => 'Soal tanggal sama saja: selisih tanggal = jumlah hari. Tanggal 5 ke tanggal 17 berarti 12 hari. Bila patokannya istilah (mis. lusa), cari dulu nama hari ini, lalu hitung dari hari ini.']]];
    }
    return [];
}

function pwIntroMod(int $lv): ?array {
    $mt = fn($n, $to) => implode(', ', array_map(fn($i) => $n * $i, range(1, $to)));
    switch ($lv) {
    case 1:
        return ['title' => 'Kelipatan', 'blocks' => [
            ['p' => 'Kelipatan sebuah bilangan didapat dengan menambahkannya terus-menerus. Perhitungan kalender Jawa memakai kelipatan 5, 6, dan 7, jadi hafalkan tabel berikut.'],
            ['table' => ['head' => ['Bilangan', 'Kelipatan'], 'rows' => array_map(fn($n) => [(string)$n, $mt($n, 9)], [5, 6, 7])]],
            ['ex' => 'Contoh: 7 × 4 = 28, karena 7, 14, 21, 28.'],
            ['p' => 'Kelipatan terdekat dari sebuah angka dipakai pada level berikutnya. Contoh: kelipatan 7 terdekat dari 23 adalah 21.']]];
    case 2:
        return ['title' => 'Bagi dan sisa', 'blocks' => [
            ['p' => 'Membagi berarti mencari berapa kali kelipatan muat. Yang tidak muat adalah sisanya.'],
            ['ol' => ['Cari kelipatan terbesar yang tidak melebihi angkanya.', 'Hasil bagi = berapa kali kelipatan itu.', 'Sisa = angka dikurangi kelipatan itu.']],
            ['ex' => 'Contoh: 23 : 7. Kelipatan 7: ' . $mt(7, 4) . '. Yang terbesar tidak melebihi 23 adalah 21 (7 × 3). Hasil 3, sisa 23 − 21 = 2. Ditulis 23 = 7 × 3 + 2.'],
            ['ex' => 'Contoh habis dibagi: 28 : 7 = 4 sisa 0.'],
            ['p' => 'Sisa selalu lebih kecil dari pembaginya.']]];
    case 3:
        return ['title' => 'Mod 7', 'blocks' => [
            ['p' => '[[Mod]] artinya sisa bagi. Contoh: 23 mod 7 = 2. Kalender memakainya karena hari berputar tiap 7.'],
            ['p' => 'Trik menghitung di kepala: cari kelipatan 7 terdekat (' . $mt(7, 6) . '), lihat selisihnya.'],
            ['ul' => ['Bila angka = kelipatan + b, sisanya b.', 'Bila angka = kelipatan − b, sisanya 7 − b.', 'Bila angka = kelipatan, sisanya 0.']],
            ['ex' => '23 = 21 + 2, jadi 23 mod 7 = 2.'], ['ex' => '20 = 21 − 1, jadi 20 mod 7 = 7 − 1 = 6.'], ['ex' => '28 = 7 × 4, jadi 28 mod 7 = 0.']]];
    case 4:
        return ['title' => 'Mod 5', 'blocks' => [
            ['p' => 'Triknya sama dengan mod 7, dengan kelipatan 5: ' . $mt(5, 7) . '.'],
            ['ul' => ['Angka = kelipatan + b, sisanya b.', 'Angka = kelipatan − b, sisanya 5 − b.', 'Pintasan: lihat angka satuannya. Bila satuan 0 atau 5, habis dibagi 5; bila lebih dari 5, kurangi 5 dulu.']],
            ['ex' => '17 = 15 + 2, jadi 17 mod 5 = 2.'], ['ex' => '19 = 20 − 1, jadi 19 mod 5 = 5 − 1 = 4.'], ['ex' => '30 = 5 × 6, jadi 30 mod 5 = 0.']]];
    case 5:
        return ['title' => 'Mod 6', 'blocks' => [
            ['p' => 'Kelipatan 6: ' . $mt(6, 7) . '. Triknya sama; sisa terbesar adalah 5.'],
            ['ul' => ['Angka = kelipatan + b, sisanya b.', 'Angka = kelipatan − b, sisanya 6 − b.']],
            ['ex' => '20 = 18 + 2, jadi 20 mod 6 = 2.'], ['ex' => '23 = 24 − 1, jadi 23 mod 6 = 6 − 1 = 5.'], ['ex' => '27 = 24 + 3, jadi 27 mod 6 = 3.']]];
    }
    return null;
}

function pwWukuTable(int $from, int $to): array {   // nomor 1-30; $from dan $to inklusif
    $Wk = pwWukuNames(); $rows = []; for ($i = $from; $i <= $to; $i++) $rows[] = [(string)$i, $Wk[$i - 1]]; return ['head' => ['No', 'Wuku'], 'rows' => $rows];
}
function pwIntroWuku(string $kind, int $lv): ?array {
    $Wk = pwWukuNames(); $H = pwCycle('sapta')['items']; $P = pwCycle('panca')['items']; $b = $kind === 'wuku2' ? 15 : 0;
    if ($kind === 'wuku1' || $kind === 'wuku2') {
        if ($lv === 7) {
            $blocks = [['p' => 'Gabungkan ketiga kelompok. Ucapkan per kelompok lima, lalu sambungkan:'], ['table' => pwWukuTable($b + 1, $b + 15)]];
            if ($kind === 'wuku2') $blocks[] = ['p' => 'Setelah Watugunuṅ (ke-30) wuku kembali ke Sintå (ke-1), sehingga satu siklus [[pawukon]] berputar terus. Ujian akhir unit ini memuat seluruh 30 wuku.'];
            return ['title' => 'Menggabungkan 15 wuku', 'blocks' => $blocks];
        }
        $s0 = $b + 5 * intdiv($lv - 1, 2); $first = $s0 + 1; $last = $s0 + 5;
        $blocks = [];
        if ($kind === 'wuku1' && $lv === 1) $blocks[] = ['p' => '[[Wuku]] adalah siklus 30 nama yang berjalan per pekan. Satu wuku berlangsung 7 hari, dari Ahad sampai Sabtu, lalu berganti pada hari Ahad berikutnya. Satu putaran 30 wuku = 30 × 7 = 210 hari, disebut [[pawukon]].'];
        elseif ($s0 > 0) $blocks[] = ['p' => sprintf('Kelompok ini melanjutkan kelompok sebelumnya: setelah %s (ke-%d) datang %s (ke-%d).', $Wk[$s0 - 1], $s0, $Wk[$s0], $s0 + 1)];
        $blocks[] = ['table' => pwWukuTable($first, $last)];
        $blocks[] = ['p' => sprintf('Kita pelajari lima wuku sekaligus, yaitu wuku ke-%d sampai ke-%d. Level pertama mengenalkan nama dan urutan, level kedua melatih menghafalnya.', $first, $last)];
        return ['title' => $kind === 'wuku1' && $lv === 1 ? 'Mengenal wuku' : sprintf('Wuku ke-%d sampai %d', $first, $last), 'blocks' => $blocks];
    }
    if ($kind === 'hwuku') switch ($lv) {
    case 1:
        $rows = []; for ($i = 0; $i <= 7; $i++) { [$hh, $ww] = pwWukuMove(0, 4, $i); $rows[] = [$H[$hh] . ($i === 7 ? ' (pekan berikutnya)' : ''), $Wk[$ww]]; }
        [$h1, $w1] = pwWukuMove(3, 4, 2); [$h2, $w2] = pwWukuMove(3, 4, 4);
        return ['title' => 'Wuku dalam satu pekan', 'blocks' => [
            ['p' => '[[Wuku]] berganti setiap hari Ahad dan berjalan sampai Sabtu. Jadi semua hari dalam satu pekan memiliki wuku yang sama.'],
            ['table' => ['head' => ['Hari', 'Wuku'], 'rows' => $rows]],
            ['ex' => sprintf('Contoh: hari ini Rabu wuku %s. Lusa %s, masih wuku %s. [[Tubin]] (H+4) jatuh pada %s, wuku berganti menjadi %s.', $Wk[4], $H[$h1], $Wk[$w1], $H[$h2], $Wk[$w2])],
            ['p' => 'Batas pergantian ada di antara Sabtu dan Ahad. Bila hitungan melewati batas itu, wuku maju satu (ke depan) atau mundur satu (ke belakang).']]];
    case 3:
        return ['title' => 'Pekan demi pekan', 'blocks' => [
            ['p' => 'Satu [[pekan]] ke depan menggeser wuku satu langkah, jadi n pekan menggeser n langkah.'],
            ['ol' => ['Ubah wuku menjadi nomornya (Sintå = 1 sampai Watugunuṅ = 30).', 'Tambah n untuk ke depan, kurangi n untuk ke belakang.', 'Bila hasilnya lebih dari 30, kurangi 30. Bila kurang dari 1, tambah 30.']],
            ['ex' => sprintf('%s (ke-18), 17 pekan lagi: 18 + 17 = 35, dikurangi 30 = 5, yaitu %s.', $Wk[17], $Wk[4])],
            ['ex' => sprintf('%s (ke-2), 5 pekan yang lalu: 2 − 5 = −3, ditambah 30 = 27, yaitu %s.', $Wk[1], $Wk[26])],
            ['p' => '30 pekan adalah satu siklus penuh: wuku kembali ke wuku yang sama.']]];
    case 5:
        return ['title' => 'Hari dan wuku bersama', 'blocks' => [
            ['p' => 'Untuk selisih hari yang lebih besar, pisahkan menjadi pekan penuh dan sisa hari.'],
            ['ol' => ['Tulis selisih sebagai 7 × a ± b (seperti latihan mod 7).', 'a pekan penuh menggeser wuku sebanyak a; harinya tetap.', 'Geser b hari. Bila melewati batas Ahad, wuku bergeser satu lagi (maju bila ke depan, mundur bila ke belakang).']],
            ['ex' => sprintf('Hari ini %s wuku %s, 10 hari lagi. %s', $H[5], $Wk[2], pwWukuWhy(5, 2, 10))],
            ['ex' => sprintf('Hari ini %s wuku %s, 19 hari yang lalu. %s', $H[1], $Wk[18], pwWukuWhy(1, 18, -19))]]];
    case 7:
        $w0 = [3, 2]; $ans = pwWetonShift($w0, 212); [, $w2] = pwWukuMove(3, 4, 212);
        return ['title' => 'Siklus 210 hari', 'blocks' => [
            ['p' => '30 wuku × 7 hari = 210 hari. Karena 210 = 35 × 6, siklus ini sama dengan 6 [[selapan]]. Jadi setelah 210 hari, hari, pasaran, dan wuku kembali sama.'],
            ['ol' => ['Tulis selisih sebagai 210 × a ± b.', 'Buang 210 × a, karena tidak mengubah apa pun.', 'Geser b hari: hari dan pasaran seperti biasa, wuku seperti pada level sebelumnya.']],
            ['ex' => sprintf('Hari ini %s wuku %s, 212 hari lagi. 212 = 210 + 2, jadi tinggal maju 2 hari. Weton jadi %s. %s', pwWetonName($w0), $Wk[4], pwWetonName($ans), pwWukuWhy(3, 4, 2)) . ''],
            ['p' => 'Hasil akhirnya: ' . pwWetonName($ans) . ', wuku ' . $Wk[$w2] . '.']]];
    }
    if ($kind === 'ulasan2' && $lv === 1) {
        $rows = []; for ($i = 0; $i < 15; $i++) $rows[] = [(string)($i + 1), $Wk[$i], (string)($i + 16), $Wk[$i + 15]];
        return ['title' => 'Ringkasan Section 2', 'blocks' => [
            ['p' => 'Ulasan ini opsional dan tidak menahan unit lain.'],
            ['ul' => ['30 [[wuku]] × 7 hari = 210 hari ([[pawukon]]) = 6 [[selapan]].', 'Wuku berganti tiap hari Ahad; satu pekan ke depan = wuku maju satu.', 'Selisih hari: 7 × a ± b. Pekan penuh menggeser wuku; sisa hari yang melewati batas Ahad menggeser satu lagi.', 'Selisih 210 × a ± b: hanya sisa b yang dihitung.']],
            ['table' => ['head' => ['No', 'Wuku', 'No', 'Wuku'], 'rows' => $rows]]]];
    }
    return null;
}
function pwIntro(int $unit, int $lv): ?array {
    $m = pwUnitMeta($unit); $kind = $m['kind']; if (!in_array($lv, pwIntroLevels($kind), true)) return null; $S = pwCycle('sapta'); $P = pwCycle('panca');
    if ($kind === 'mod') return pwIntroMod($lv);
    if (in_array($kind, ['wuku1', 'wuku2', 'hwuku', 'ulasan2'], true)) return pwIntroWuku($kind, $lv);
    if (in_array($kind, ['sapta', 'panca', 'sad'], true)) return pwIntroCycle($kind, $lv) ?: null;
    if ($kind === 'weton') switch ($lv) {
    case 1:
        $rows = []; for ($w = 0; $w <= 4; $w++) $rows[] = [$w === 0 ? 'Hari ini' : "$w pekan lagi", 'Rabu ' . $P['items'][pwMod(4 + 2 * $w, 5)]];
        return ['title' => 'Pekan dan pasaran', 'blocks' => [
            ['p' => 'Satu [[pekan]] ada 7 hari, sedangkan pasaran berputar tiap 5 hari. Karena 7 mod 5 = 2, setiap satu pekan ke depan pasaran pada hari yang sama bergeser dua langkah.'],
            ['table' => ['head' => ['Waktu', 'Weton (hari yang sama)'], 'rows' => $rows]],
            ['p' => 'Ke belakang, pasaran bergeser mundur dua langkah tiap pekan. Urutan pasaran: ' . implode(', ', $P['items']) . ', lalu kembali ke Legi.']]];
    case 3:
        $w0 = [5, 3]; $w1 = pwWetonShift($w0, 6); $w2 = [3, 1]; $w3 = pwWetonShift($w2, 23);
        return ['title' => 'Hitung hari dan pasaran terpisah', 'blocks' => [
            ['ol' => ['Hitung harinya: buang kelipatan 7, geser sisanya.', 'Hitung pasarannya: buang kelipatan 5, geser sisanya.', 'Gabungkan keduanya menjadi weton.']],
            ['ex' => 'Contoh: ' . pwWetonName($w0) . ', 6 hari ke depan.'], ['ex' => 'Hari: ' . pwStep($S, $w0[0], 6)], ['ex' => 'Pasaran: ' . pwStep($P, $w0[1], 6)], ['ex' => 'Jadi ' . pwWetonName($w1) . '.'],
            ['ex' => 'Contoh lebih jauh: ' . pwWetonName($w2) . ', 23 hari lagi.'], ['ex' => 'Hari: ' . pwStep($S, $w2[0], 23)], ['ex' => 'Pasaran: ' . pwStep($P, $w2[1], 23)], ['ex' => 'Jadi ' . pwWetonName($w3) . '.'],
            ['p' => 'Pintasan: satu pekan penuh (7 hari) tidak mengubah hari tetapi menggeser pasaran 2 langkah, seperti di level 1–2.']]];
    case 5:
        return ['title' => 'Neptu saptawara', 'blocks' => [
            ['p' => 'Setiap hari punya nilai [[neptu]]. Hafalkan untuk dipakai menghitung [[neptu]] weton.'],
            ['table' => ['head' => ['Hari', 'Neptu'], 'rows' => array_map(fn($i) => [$S['items'][$i], (string)$S['neptu'][$i]], array_keys($S['items']))]]]];
    case 6:
        return ['title' => 'Neptu pancawara', 'blocks' => [
            ['p' => 'Setiap pasaran juga punya nilai [[neptu]]. Hafalkan sebagaimana neptu hari.'],
            ['table' => ['head' => ['Pasaran', 'Neptu'], 'rows' => array_map(fn($i) => [$P['items'][$i], (string)$P['neptu'][$i]], array_keys($P['items']))]]]];
    case 7:
        $ex = [[1, 0], [3, 4], [5, 3]];
        return ['title' => 'Neptu weton', 'blocks' => [
            ['p' => '[[Neptu]] sebuah [[weton]] = neptu hari + neptu pasaran.'],
            ['table' => ['head' => ['Weton', 'Hari', 'Pasaran', 'Neptu'], 'rows' => array_map(fn($w) => [pwWetonName($w), (string)$S['neptu'][$w[0]], (string)$P['neptu'][$w[1]], (string)pwNeptuWeton($w)], $ex)]],
            ['p' => 'Neptu weton berkisar 7 sampai 18. Beberapa weton berbeda bisa punya neptu yang sama.']]];
    case 9:
        $w0 = [4, 2]; $w1 = pwWetonShift($w0, 72);
        return ['title' => 'Selapan: siklus 35 hari', 'blocks' => [
            ['p' => 'Hari berulang tiap 7 dan pasaran tiap 5, sehingga weton yang sama berulang tiap 35 hari ([[selapan]]). Karena 35 habis dibagi 7 dan 5, kelipatan 35 tidak mengubah hari maupun pasaran.'],
            ['ol' => ['Tulis selisih sebagai kelipatan 35 ditambah atau dikurangi sisa kecil (mis. 72 = 70 + 2, 68 = 70 − 2).', 'Buang kelipatan 35.', 'Geser hari dan pasaran sebanyak sisanya.']],
            ['ex' => 'Contoh: ' . pwWetonName($w0) . ', 72 hari lagi. 72 = 35 × 2 + 2, sisanya maju 2.'], ['ex' => 'Hari: ' . pwStep($S, $w0[0], 2)], ['ex' => 'Pasaran: ' . pwStep($P, $w0[1], 2)], ['ex' => 'Jadi ' . pwWetonName($w1) . '.']]];
    }
    if ($kind === 'ulasan' && $lv === 1)
        return ['title' => 'Ringkasan Section 1', 'blocks' => [
            ['p' => 'Ulasan ini opsional dan tidak menahan unit lain. Ringkasan rumus dan tabel yang dipakai:'],
            ['ul' => ['Saptawara 7 hari, pancawara 5 pasaran, sadwara 6 paringkelan.', 'Bergeser d hari: buang kelipatan n, lalu geser sisanya.', 'Satu pekan menggeser pasaran 2 langkah; selapan = 35 hari.', '[[Neptu]] weton = neptu hari + neptu pasaran.']],
            ['table' => ['head' => ['Hari', 'Neptu', 'Pasaran', 'Neptu'], 'rows' => array_map(fn($i) => [$S['items'][$i], (string)$S['neptu'][$i], $P['items'][$i] ?? '', isset($P['neptu'][$i]) ? (string)$P['neptu'][$i] : ''], array_keys($S['items']))]]]];
    return null;
}
