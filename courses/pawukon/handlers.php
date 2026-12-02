<?php
// Aksi API khusus course Pawukon dan hook hasil sesi/profil/statistik. Dipanggil api.php lewat manifest (course.php).
function pawukon_api(string $a, array $u, array $in, array $c): bool {
    switch ($a) {
    case 'glossary': out(pwKamus());

    case 'sections':   // ringkasan section dan unit
        $pr = pwProgress($u['id']); $res = [];
        foreach (pwSections() as $s => $sec) {
            $units = []; foreach (pwUnits() as $id => $_) if (intdiv($id, 100) === $s) { $m = pwUnitMeta($id); $units[] = ['i' => $id, 'name' => $m['name'], 'core' => $m['core'], 'done' => pwUnitDone($pr, $id), 'open' => pwUnitOpen($pr, $id)]; }
            $core = array_filter($units, fn($x) => $x['core']);
            $res[] = ['n' => $s, 'name' => $sec['name'], 'open' => pwSectionOpen($pr, $s), 'done' => count(array_filter($core, fn($x) => $x['done'])), 'total' => count($core), 'units' => $units];
        }
        out(['user' => pub($u), 'sections' => $res]);

    case 'units':   // unit, level, chest, dan tombol lompat satu section
        $s = (int)($_GET['section'] ?? 1); if (!isset(pwSections()[$s])) fail('Section tidak ditemukan.', 404);
        $pr = pwProgress($u['id']); $res = [];
        foreach (pwUnits() as $id => $_) {
            if (intdiv($id, 100) !== $s) continue;
            $m = pwUnitMeta($id); $open = pwUnitOpen($pr, $id); $skip = pwSkipUnits($pr, $id); $nodes = pwLevelNodes($pr, $id, $open);
            $res[] = ['i' => $id, 'kind' => $m['kind'], 'core' => $m['core'], 'label' => $m['core'] ? 'Unit ' . ($id % 100) : 'Ulasan', 'title' => $m['name'], 'sub' => $m['sub'], 'open' => $open, 'done' => pwUnitDone($pr, $id),
                      'nodes' => $nodes, 'chests' => pwChests($pr, $id, $nodes, $open), 'jump' => count($skip) > 0, 'skip' => count($skip)];
        }
        out(['user' => pub($u), 'section' => ['n' => $s, 'name' => pwSections()[$s]['name'], 'open' => pwSectionOpen($pr, $s)], 'units' => $res]);

    case 'quiz':
        $un = (int)($_GET['unit'] ?? -1); if (!isset(pwUnits()[$un])) fail('Unit tidak ditemukan.', 404); $pr = pwProgress($u['id']); $m = pwUnitMeta($un);
        if (isset($_GET['jump'])) {   // tes "Lompat ke sini": 25 soal dari unit yang akan dilewati
            $skip = pwSkipUnits($pr, $un); if (!$skip) fail('Tidak ada unit yang perlu dilewati.', 404);
            out(newAttempt($u['id'], PW, 'jump', $un, 0, 0, pwJumpQuestions($skip)));
        }
        $lv = (int)($_GET['level'] ?? 0); $les = (int)($_GET['lesson'] ?? 1);
        if ($lv < 1 || $lv > $m['levels'] || $les < 1 || $les > 4) fail('Lesson tidak ditemukan.', 404);
        if (!DEV_MODE) {   // penegakan buka-kunci di server: unit harus terbuka dan level sebelumnya selesai
            if (!pwUnitOpen($pr, $un)) fail('Unit ini masih terkunci.', 403);
            for ($j = 1; $lv > 1 && $j <= 4; $j++) if (!isset($pr["$un:V" . ($lv - 1) . ".$j"]) && !isset($pr["$un:JUMP"])) fail('Selesaikan level sebelumnya dulu.', 403);
        }
        $n = ($lv === $m['exam'] && $les === 4) ? 15 : 10;
        out(newAttempt($u['id'], PW, 'lesson', $un, $lv, $les, pwGenQuestions($un, $lv, $n)));

    case 'intro':   // isi pengantar + apakah sudah dilihat
        $un = (int)($_GET['unit'] ?? -1); $lv = (int)($_GET['level'] ?? 0); if (!isset(pwUnits()[$un])) fail('Unit tidak ditemukan.', 404);
        $it = pwIntro($un, $lv); if (!$it) fail('Level ini tidak punya pengantar.', 404);
        out($it + ['seen' => isset(pwProgress($u['id'])["$un:I$lv"])]);

    case 'intro_seen':
        $un = (int)($in['unit'] ?? -1); $lv = (int)($in['level'] ?? 0); if (!isset(pwUnits()[$un]) || !pwIntro($un, $lv)) fail('Pengantar tidak valid.');
        db()->prepare('INSERT OR IGNORE INTO progress(user_id,course,unit,node,stars,best) VALUES(?,?,?,?,1,0)')->execute([$u['id'], PW, $un, "I$lv"]);
        out(['ok' => true]);

    case 'claim':   // buka chest (setelah level 4, 7, 10, ...): 10-20 dirham acak, sekali per chest
        $un = (int)($in['unit'] ?? -1); $ch = (int)($in['chest'] ?? 0); if (!isset(pwUnits()[$un]) || !in_array($ch, pwChestLevels(pwUnitMeta($un)), true)) fail('Chest tidak valid.');
        $pr = pwProgress($u['id']); for ($j = 1; $j <= 4; $j++) if (!isset($pr["$un:V$ch.$j"])) fail("Selesaikan Level $ch dulu untuk membuka chest ini.");
        $amt = random_int(10, 20); $pdo = db(); $pdo->beginTransaction();
        $s = $pdo->prepare('INSERT OR IGNORE INTO progress(user_id,course,unit,node,stars,best) VALUES(?,?,?,?,?,0)');   // jumlah dirham disimpan di kolom stars
        $s->execute([$u['id'], PW, $un, "C$ch", $amt]);
        if ($s->rowCount() === 0) { $pdo->rollBack(); fail('Chest ini sudah dibuka.'); }
        $pdo->prepare('UPDATE users SET dirham=dirham+?, dirham_total=dirham_total+? WHERE id=?')->execute([$amt, $amt, $u['id']]); $pdo->commit();
        out(['amount' => $amt, 'dirham' => (int)$u['dirham'] + $amt]);

    case 'dev_mark':   // SEMENTARA: tandai level (dan semua level sebelumnya) selesai
        if (!DEV_MODE) fail('Mode developer nonaktif.', 403);
        $un = (int)($in['unit'] ?? -1); $lv = (int)($in['level'] ?? 0); if (!isset(pwUnits()[$un]) || $lv < 1 || $lv > pwUnitMeta($un)['levels']) fail('Data tidak valid.');
        $s = db()->prepare('INSERT OR IGNORE INTO progress(user_id,course,unit,node,stars,best) VALUES(?,?,?,?,3,100)');
        for ($l = 1; $l <= $lv; $l++) for ($j = 1; $j <= 4; $j++) $s->execute([$u['id'], PW, $un, "V$l.$j"]);
        out(['ok' => true]);

    case 'dev_reset':  // SEMENTARA: hapus seluruh progres satu unit (termasuk chest, lompat, pengantar)
        if (!DEV_MODE) fail('Mode developer nonaktif.', 403);
        db()->prepare('DELETE FROM progress WHERE user_id=? AND course=? AND unit=?')->execute([$u['id'], PW, (int)($in['unit'] ?? -1)]);
        out(['ok' => true]);
    }
    return false;
}

// Hook 'finish': menerapkan hasil sesi kuis Pawukon (XP, bintang, progres, streak).
function pawukon_finish(array $u, array $at, int $correct, int $total): array {
    return $at['kind'] === 'jump' ? pwApplyJump($u, (int)$at['unit'], $correct, $total) : pwApplyLesson($u, (int)$at['unit'], (int)$at['level'], (int)$at['lesson'], $correct, $total);
}

// Hook 'profile': statistik Pawukon untuk halaman profil.
function pawukon_profile(array $u): array {
    $pr = pwProgress($u['id']); $st = pawukon_stats((int)$u['id']); $lessons = 0;
    foreach ($pr as $k => $_) if (preg_match('/:V\d+\.\d+$/', $k)) $lessons++;
    return ['unitDone' => $st['units'], 'unitTotal' => count(pwUnits()), 'levelDone' => $st['levels'], 'levelTotal' => array_sum(array_column(pwUnits(), 'levels')), 'lessons' => $lessons];
}

// Hook 'stats': level dan unit selesai (dasar pencapaian Pakar Kalender dan Penjaga Budaya).
function pawukon_stats(int $uid): array {
    $pr = pwProgress($uid);
    return ['levels' => progressLevelsDone($pr), 'units' => count(array_filter(array_keys(pwUnits()), fn($u) => pwUnitDone($pr, $u)))];
}
