<?php
// Layar pengantar per unit (tampil sekali pada level 1; bisa dilihat lagi). Blok: ['h'] ['p'] ['ul'] ['ol'] ['table'=>['head','rows']] ['ex'].
// Teks boleh memuat [[istilah]] untuk hint dari glosarium paket.
function abAksaraTable(array $items): array {
    return ['table' => ['head' => ['Aksara', 'Bacaan'], 'rows' => array_map(fn($t) => [abGlyph($t), $t], $items)]];
}
function abIntro(int $unit, int $lv): ?array {
    $m = abUnitMeta($unit); if (!in_array($lv, abIntroLevels($unit), true)) return null; $tips = abPack()['tips'][(string)$unit] ?? [];
    $name = abPack()['name'];
    if ($m['kind'] === 'baris') {
        $b = [];
        if ($unit === 101) {
            $b[] = ['p' => "$name termasuk [[abugida]]: setiap aksara dasar membawa satu [[vokal inheren]] a, jadi ꦏ dibaca ka, bukan k."];
            $b[] = ['p' => 'Aksara dasar tanpa tanda tambahan disebut [[nglegena]]. Di kursus ini aksara disusun per baris [[varga]], dari yang pertama sampai terakhir.'];
        }
        $b[] = ['h' => 'Aksara baru di unit ini']; $b[] = abAksaraTable($m['items']);
        if ($tips) $b[] = ['ul' => $tips];
        return ['title' => $m['name'], 'blocks' => $b];
    }
    if ($m['kind'] === 'mirip') {
        $rows = []; foreach (abPack()['mirip'] as $g) $rows[] = [implode('  ', array_map('abGlyph', $g)), implode(' · ', $g)];
        return ['title' => 'Aksara yang mirip', 'blocks' => [['p' => 'Beberapa aksara bentuknya berdekatan dan sering tertukar. Perhatikan bentuknya satu per satu.'],
            ['table' => ['head' => ['Aksara', 'Bacaan'], 'rows' => $rows]], ['ul' => ['Jangan menebak dari bentuk umum; lihat bagian yang membedakan.', 'Kelompok bentuk Sanskerta (ṭa, ḍa, ṇa, ša, ṣa) bentuknya mirip aksara dasar pasangannya.']]]];
    }
    if ($m['kind'] === 'kata') {
        $rows = array_map(fn($w) => [$w[1], $w[0]], array_slice(abWords(), 0, 6));
        return ['title' => 'Membaca kata', 'blocks' => [['p' => 'Tanpa sandhangan, setiap aksara dibaca dengan vokal a, sehingga kata dibaca suku demi suku. Aksara ditulis bersambung tanpa spasi antarkata.'],
            ['table' => ['head' => ['Kata', 'Bacaan'], 'rows' => $rows]], ['ul' => ['Baca dari kiri ke kanan.', 'Kata yang dipakai hanya memuat suku kata berbunyi a.']]]];
    }
    $rows = []; $all = abAllItems(); $half = (int)ceil(count($all) / 2);
    for ($i = 0; $i < $half; $i++) { $a = $all[$i]; $c = $all[$i + $half] ?? null; $rows[] = [abGlyph($a), $a, $c ? abGlyph($c) : '', $c ?? '']; }
    return ['title' => 'Ringkasan aksara dasar', 'blocks' => [['p' => 'Ulasan ini opsional dan tidak menahan unit lain. Tabel ini hanya untuk mengingat.'], ['table' => ['head' => ['Aksara', 'Bacaan', 'Aksara', 'Bacaan'], 'rows' => $rows]]]];
}
