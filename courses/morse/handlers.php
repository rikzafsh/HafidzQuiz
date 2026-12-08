<?php
// Aksi API khusus course Morse dan hook hasil sesi/profil/statistik. Dipanggil api.php lewat manifest (course.php).
function morse_api(string $a, array $u, array $in, array $c): bool {
    switch ($a) {
    case 'glossary': out(mrKamus());

    case 'sections':   // ringkasan section dan unit
        $pr = mrProgress($u['id']); $res = [];
        foreach (mrSections() as $s => $sec) {
            $units = []; foreach (mrUnits() as $id => $_) if (intdiv($id, 100) === $s) { $m = mrUnitMeta($id); $units[] = ['i' => $id, 'name' => $m['name'], 'core' => $m['core'], 'done' => mrUnitDone($pr, $id), 'open' => mrUnitOpen($pr, $id)]; }
            $core = array_filter($units, fn($x) => $x['core']);
            $res[] = ['n' => $s, 'name' => $sec['name'], 'open' => mrSectionOpen($pr, $s), 'done' => count(array_filter($core, fn($x) => $x['done'])), 'total' => count($core), 'units' => $units];
        }
        out(['user' => pub($u), 'sections' => $res]);

    case 'units':   // unit, level, chest, dan tombol lompat satu section
        $s = (int)($_GET['section'] ?? 1); if (!isset(mrSections()[$s])) fail('Section tidak ditemukan.', 404);
        $pr = mrProgress($u['id']); $res = [];
        foreach (mrUnits() as $id => $_) {
            if (intdiv($id, 100) !== $s) continue;
            $m = mrUnitMeta($id); $open = mrUnitOpen($pr, $id); $skip = mrSkipUnits($pr, $id); $nodes = mrLevelNodes($pr, $id, $open);
            $res[] = ['i' => $id, 'kind' => $m['kind'], 'core' => $m['core'], 'label' => $m['core'] ? 'Unit ' . ($id % 100) : 'Ulasan', 'title' => $m['name'], 'sub' => $m['sub'], 'open' => $open, 'done' => mrUnitDone($pr, $id),
                      'nodes' => $nodes, 'chests' => mrChests($pr, $id, $nodes, $open), 'jump' => count($skip) > 0, 'skip' => count($skip)];
        }
        out(['user' => pub($u), 'section' => ['n' => $s, 'name' => mrSections()[$s]['name'], 'open' => mrSectionOpen($pr, $s)], 'units' => $res]);

    case 'quiz':
        $un = (int)($_GET['unit'] ?? -1); if (!isset(mrUnits()[$un])) fail('Unit tidak ditemukan.', 404); $pr = mrProgress($u['id']); $m = mrUnitMeta($un);
        if (isset($_GET['jump'])) {   // tes "Lompat ke sini": 25 soal dari unit yang akan dilewati
            $skip = mrSkipUnits($pr, $un); if (!$skip) fail('Tidak ada unit yang perlu dilewati.', 404);
            out(newAttempt($u['id'], MR, 'jump', $un, 0, 0, mrJumpQuestions($skip)));
        }
        $lv = (int)($_GET['level'] ?? 0); $les = (int)($_GET['lesson'] ?? 1);
        if ($lv < 1 || $lv > $m['levels'] || $les < 1 || $les > 4) fail('Lesson tidak ditemukan.', 404);
        if (!DEV_MODE) {   // penegakan buka-kunci di server: unit harus terbuka dan level sebelumnya selesai
            if (!mrUnitOpen($pr, $un)) fail('Unit ini masih terkunci.', 403);
            for ($j = 1; $lv > 1 && $j <= 4; $j++) if (!isset($pr["$un:V" . ($lv - 1) . ".$j"]) && !isset($pr["$un:JUMP"])) fail('Selesaikan level sebelumnya dulu.', 403);
        }
        $n = ($lv === $m['exam'] && $les === 4) ? 15 : 10;
        $QS = mrGenQuestions($un, $lv, $n); $cal = mrCal((int)$u['id']);
        foreach ($QS as &$qq) if ($qq['t'] === 'key') $qq['cal'] = $cal ?? 100; unset($qq);   // satuan waktu tersimpan (ms) untuk pratinjau di klien
        if ($un === 402 && $lv === 1 && $les === 1) array_unshift($QS, mrCalibQuestion());   // kalibrasi di awal unit kunci tunggal
        out(newAttempt($u['id'], MR, 'lesson', $un, $lv, $les, $QS));

    case 'intro':   // isi pengantar + apakah sudah dilihat
        $un = (int)($_GET['unit'] ?? -1); $lv = (int)($_GET['level'] ?? 0); if (!isset(mrUnits()[$un])) fail('Unit tidak ditemukan.', 404);
        $it = mrIntro($un, $lv); if (!$it) fail('Level ini tidak punya pengantar.', 404);
        out($it + ['seen' => isset(mrProgress($u['id'])["$un:I$lv"])]);

    case 'intro_seen':
        $un = (int)($in['unit'] ?? -1); $lv = (int)($in['level'] ?? 0); if (!isset(mrUnits()[$un]) || !mrIntro($un, $lv)) fail('Pengantar tidak valid.');
        db()->prepare('INSERT OR IGNORE INTO progress(user_id,course,unit,node,stars,best) VALUES(?,?,?,?,1,0)')->execute([$u['id'], MR, $un, "I$lv"]);
        out(['ok' => true]);

    case 'claim':   // buka chest (setelah level 4, 7, 10, ...): 10-20 dirham acak, sekali per chest
        $un = (int)($in['unit'] ?? -1); $ch = (int)($in['chest'] ?? 0); if (!isset(mrUnits()[$un]) || !in_array($ch, mrChestLevels(mrUnitMeta($un)), true)) fail('Chest tidak valid.');
        $pr = mrProgress($u['id']); for ($j = 1; $j <= 4; $j++) if (!isset($pr["$un:V$ch.$j"])) fail("Selesaikan Level $ch dulu untuk membuka chest ini.");
        $amt = random_int(10, 20); $pdo = db(); $pdo->beginTransaction();
        $s = $pdo->prepare('INSERT OR IGNORE INTO progress(user_id,course,unit,node,stars,best) VALUES(?,?,?,?,?,0)');   // jumlah dirham disimpan di kolom stars
        $s->execute([$u['id'], MR, $un, "C$ch", $amt]);
        if ($s->rowCount() === 0) { $pdo->rollBack(); fail('Chest ini sudah dibuka.'); }
        $pdo->prepare('UPDATE users SET dirham=dirham+?, dirham_total=dirham_total+? WHERE id=?')->execute([$amt, $amt, $u['id']]); $pdo->commit();
        out(['amount' => $amt, 'dirham' => (int)$u['dirham'] + $amt]);

    case 'dev_mark':   // SEMENTARA: tandai level (dan semua level sebelumnya) selesai
        if (!DEV_MODE) fail('Mode developer nonaktif.', 403);
        $un = (int)($in['unit'] ?? -1); $lv = (int)($in['level'] ?? 0); if (!isset(mrUnits()[$un]) || $lv < 1 || $lv > mrUnitMeta($un)['levels']) fail('Data tidak valid.');
        $s = db()->prepare('INSERT OR IGNORE INTO progress(user_id,course,unit,node,stars,best) VALUES(?,?,?,?,3,100)');
        for ($l = 1; $l <= $lv; $l++) for ($j = 1; $j <= 4; $j++) $s->execute([$u['id'], MR, $un, "V$l.$j"]);
        out(['ok' => true]);

    case 'dev_reset':  // SEMENTARA: hapus seluruh progres satu unit (termasuk chest, lompat, pengantar)
        if (!DEV_MODE) fail('Mode developer nonaktif.', 403);
        db()->prepare('DELETE FROM progress WHERE user_id=? AND course=? AND unit=?')->execute([$u['id'], MR, (int)($in['unit'] ?? -1)]);
        out(['ok' => true]);
    }
    return false;
}

// Hook 'finish': menerapkan hasil sesi kuis Morse (XP, bintang, progres, streak).
function morse_finish(array $u, array $at, int $correct, int $total): array {
    return $at['kind'] === 'jump' ? mrApplyJump($u, (int)$at['unit'], $correct, $total) : mrApplyLesson($u, (int)$at['unit'], (int)$at['level'], (int)$at['lesson'], $correct, $total);
}

// Hook 'profile': statistik Morse untuk halaman profil.
function morse_profile(array $u): array {
    $pr = mrProgress($u['id']); $st = morse_stats((int)$u['id']); $lessons = 0;
    foreach ($pr as $k => $_) if (preg_match('/:V\d+\.\d+$/', $k)) $lessons++;
    $angka = count(array_filter(mrCoreUnits(2), fn($id) => mrUnitDone($pr, $id)));   // unit inti Section 2 yang selesai (dasar pencapaian Penyalin Angka)
    $kata = count(array_filter(mrCoreUnits(3), fn($id) => mrUnitDone($pr, $id)));   // unit inti Section 3 yang selesai (pencapaian Penyampai Pesan)
    return ['kataDone' => $kata, 'angkaDone' => $angka, 'unitDone' => $st['units'], 'unitTotal' => count(mrUnits()), 'levelDone' => $st['levels'], 'levelTotal' => array_sum(array_column(mrUnits(), 'levels')), 'lessons' => $lessons];
}

// Hook 'stats': level dan unit selesai (dasar pencapaian Pakar Kalender dan Penjaga Budaya).
function morse_stats(int $uid): array {
    $pr = mrProgress($uid);
    return ['levels' => progressLevelsDone($pr), 'units' => count(array_filter(array_keys(mrUnits()), fn($u) => mrUnitDone($pr, $u)))];
}

// Menerjemahkan jawaban "kirim": pola per huruf dipisah spasi, kata dipisah "/" (mis. ".- -... / -.-."). Pola tak dikenal menjadi "?".
function morse_decode(string $raw): array {
    static $INV; $INV ??= array_flip(mrPatterns()); $words = []; $show = [];
    foreach (explode('/', $raw) as $w) {
        $gs = array_values(array_filter(preg_split('/ +/', trim($w)), fn($g) => $g !== '')); if (!$gs) continue;
        $words[] = implode('', array_map(fn($g) => $INV[$g] ?? '?', $gs)); $show[] = implode('  ', array_map('mrDots', $gs));
    }
    return ['text' => implode(' ', $words), 'show' => implode('   /   ', $show)];
}

// ----- soal ketuk (kunci tunggal): kalibrasi dan penilaian di server -----
function mrCal(int $uid): ?int {   // satuan waktu hasil kalibrasi (ms) atau null bila belum
    $q = db()->prepare('SELECT best FROM progress WHERE user_id=? AND course=? AND unit=402 AND node=?'); $q->execute([$uid, MR, 'CAL']); $v = $q->fetchColumn(); return $v ? (int)$v : null;
}
function mrKeyRead(array $ev, float $u, array $th): array {   // ketukan [[tekan, lepas], ...] -> ['text' => teks, 'show' => pola, 'di' => rata-rata di, 'dah' => rata-rata dah]
    static $INV; $INV ??= array_flip(mrPatterns()) + ['.-.-.' => '<AR>', '...-.-' => '<SK>', '.-...' => '<AS>', '...---...' => '<SOS>']; $words = []; $letters = []; $cur = ''; $di = $dah = [];   // prosign dikenali bila berpola persis
    foreach ($ev as $i => [$d, $up]) {
        if ($i) { $g = $d - $ev[$i - 1][1]; if ($g >= $th[1] * $u) { $letters[] = $cur; $cur = ''; if ($g >= $th[2] * $u) { $words[] = $letters; $letters = []; } } }
        $isDah = ($up - $d) >= $th[0] * $u; $cur .= $isDah ? '-' : '.'; if ($isDah) $dah[] = $up - $d; else $di[] = $up - $d;
    }
    $letters[] = $cur; $words[] = $letters; $txt = []; $shw = [];
    foreach ($words as $w) { $txt[] = implode('', array_map(fn($p) => $INV[$p] ?? '?', $w)); $shw[] = implode('  ', array_map('mrDots', $w)); }
    $avg = fn($a) => $a ? (int)round(array_sum($a) / count($a)) : null;
    return ['text' => implode(' ', $txt), 'show' => implode('   /   ', $shw), 'di' => $avg($di), 'dah' => $avg($dah)];
}
function morse_judge(array $q, array $ev, array $u): array {
    if ($q['t'] === 'calib') {
        if (count($ev) !== 5) return ['ok' => false, 'free' => true, 'label' => 'Ulangi kalibrasi', 'prefix' => 'Ketuk tepat 5 kali (kamu mengetuk ' . count($ev) . ' kali). '];
        $d = array_map(fn($e) => $e[1] - $e[0], $ev); sort($d); $med = $d[2];
        if ($d[0] < 15 || $d[4] > 450) return ['ok' => false, 'free' => true, 'label' => 'Ulangi kalibrasi', 'prefix' => 'Ketukan harus pendek (15 sampai 450 ms). '];
        if ($d[4] > 2.2 * $d[0]) return ['ok' => false, 'free' => true, 'label' => 'Ulangi kalibrasi', 'prefix' => 'Ketukanmu belum rata; ulangi dengan ritme yang sama. '];
        $un = (int)round($med); db()->prepare('INSERT INTO progress(user_id,course,unit,node,stars,best) VALUES(?,?,402,?,1,?) ON CONFLICT(user_id,course,unit,node) DO UPDATE SET best=excluded.best')->execute([$u['id'], MR, 'CAL', $un]);
        return ['ok' => true, 'label' => 'Kalibrasi tersimpan', 'prefix' => "Satu di = $un ms (sekitar " . round(1200 / $un) . ' wpm bila ketukan ini dipertahankan). ', 'extra' => ['cal' => $un]];
    }
    $un = (float)(mrCal((int)$u['id']) ?? 100); $r = mrKeyRead($ev, $un, $q['th'] ?? [2, 2.5, 8]); $ok = quiz_norm($r['text']) === quiz_norm($q['ans']);
    $pre = $ok ? '' : 'Kamu kirim ' . $r['show'] . ' (terbaca: ' . ($r['text'] === '' ? 'kosong' : $r['text']) . '). Satuanmu ' . (int)$un . ' ms' . ($r['dah'] ? ", dah rata-rata {$r['dah']} ms" : '') . '. ';
    return ['ok' => $ok, 'prefix' => $pre];
}
