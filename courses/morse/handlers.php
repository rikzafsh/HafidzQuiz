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
        out(newAttempt($u['id'], MR, 'lesson', $un, $lv, $les, mrGenQuestions($un, $lv, $n)));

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
