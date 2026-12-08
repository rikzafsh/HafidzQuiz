<?php
// Aksi API, hook hasil sesi, profil, dan statistik mesin abugida. Course memanggilnya lewat pembungkus (mis. aksarajawa_api).
function ab_api(string $a, array $u, array $in, array $c): bool {
    switch ($a) {
    case 'glossary': out(abPack()['glossary'] ?? []);

    case 'sections':   // ringkasan section dan unit
        $pr = abProgress($u['id']); $res = [];
        foreach (abSections() as $s => $sec) {
            $units = []; foreach (abUnits() as $id => $_) if (intdiv($id, 100) === $s) { $m = abUnitMeta($id); $units[] = ['i' => $id, 'name' => $m['name'], 'core' => $m['core'], 'done' => abUnitDone($pr, $id), 'open' => abUnitOpen($pr, $id)]; }
            $core = array_filter($units, fn($x) => $x['core']);
            $res[] = ['n' => $s, 'name' => $sec['name'], 'open' => abSectionOpen($pr, $s), 'done' => count(array_filter($core, fn($x) => $x['done'])), 'total' => count($core), 'units' => $units];
        }
        out(['user' => pub($u), 'sections' => $res]);

    case 'units':   // unit, level, chest, dan tombol lompat satu section
        $s = (int)($_GET['section'] ?? 1); if (!isset(abSections()[$s])) fail('Section tidak ditemukan.', 404);
        $pr = abProgress($u['id']); $res = [];
        foreach (abUnits() as $id => $_) {
            if (intdiv($id, 100) !== $s) continue;
            $m = abUnitMeta($id); $open = abUnitOpen($pr, $id); $skip = abSkipUnits($pr, $id); $nodes = abLevelNodes($pr, $id, $open);
            $res[] = ['i' => $id, 'kind' => $m['kind'], 'cls' => $m['cls'] ?? 1, 'core' => $m['core'], 'label' => $m['core'] ? 'Unit ' . ($id % 100) : 'Ulasan', 'title' => $m['name'], 'sub' => $m['sub'], 'open' => $open, 'done' => abUnitDone($pr, $id),
                      'nodes' => $nodes, 'chests' => abChests($pr, $id, $nodes, $open), 'jump' => count($skip) > 0, 'skip' => count($skip)];
        }
        out(['user' => pub($u), 'section' => ['n' => $s, 'name' => abSections()[$s]['name'], 'open' => abSectionOpen($pr, $s)], 'units' => $res]);

    case 'quiz':
        $un = (int)($_GET['unit'] ?? -1); if (!isset(abUnits()[$un])) fail('Unit tidak ditemukan.', 404); $pr = abProgress($u['id']); $m = abUnitMeta($un);
        if (isset($_GET['jump'])) {   // tes "Lompat ke sini": 25 soal dari unit yang akan dilewati
            $skip = abSkipUnits($pr, $un); if (!$skip) fail('Tidak ada unit yang perlu dilewati.', 404);
            out(newAttempt($u['id'], abId(), 'jump', $un, 0, 0, abJumpQuestions($skip)));
        }
        $lv = (int)($_GET['level'] ?? 0); $les = (int)($_GET['lesson'] ?? 1);
        if ($lv < 1 || $lv > $m['levels'] || $les < 1 || $les > 4) fail('Lesson tidak ditemukan.', 404);
        if (!DEV_MODE) {   // penegakan buka-kunci di server: unit harus terbuka dan level sebelumnya selesai
            if (!abUnitOpen($pr, $un)) fail('Unit ini masih terkunci.', 403);
            for ($j = 1; $lv > 1 && $j <= 4; $j++) if (!isset($pr["$un:V" . ($lv - 1) . ".$j"]) && !isset($pr["$un:JUMP"])) fail('Selesaikan level sebelumnya dulu.', 403);
        }
        $n = ($lv === $m['exam'] && $les === 4) ? 15 : 10;
        out(newAttempt($u['id'], abId(), 'lesson', $un, $lv, $les, abGenQuestions($un, $lv, $n)));

    case 'intro':
        $un = (int)($_GET['unit'] ?? -1); $lv = (int)($_GET['level'] ?? 0); if (!isset(abUnits()[$un])) fail('Unit tidak ditemukan.', 404);
        $it = abIntro($un, $lv); if (!$it) fail('Level ini tidak punya pengantar.', 404);
        out($it + ['seen' => isset(abProgress($u['id'])["$un:I$lv"])]);

    case 'intro_seen':
        $un = (int)($in['unit'] ?? -1); $lv = (int)($in['level'] ?? 0); if (!isset(abUnits()[$un]) || !abIntro($un, $lv)) fail('Pengantar tidak valid.');
        db()->prepare('INSERT OR IGNORE INTO progress(user_id,course,unit,node,stars,best) VALUES(?,?,?,?,1,0)')->execute([$u['id'], abId(), $un, "I$lv"]);
        out(['ok' => true]);

    case 'claim':   // buka chest (setelah level 4, 7, 10, ...): 10-20 dirham acak, sekali per chest
        $un = (int)($in['unit'] ?? -1); $ch = (int)($in['chest'] ?? 0); if (!isset(abUnits()[$un]) || !in_array($ch, abChestLevels(abUnitMeta($un)), true)) fail('Chest tidak valid.');
        $pr = abProgress($u['id']); for ($j = 1; $j <= 4; $j++) if (!isset($pr["$un:V$ch.$j"])) fail("Selesaikan Level $ch dulu untuk membuka chest ini.");
        $amt = random_int(10, 20); $pdo = db(); $pdo->beginTransaction();
        $s = $pdo->prepare('INSERT OR IGNORE INTO progress(user_id,course,unit,node,stars,best) VALUES(?,?,?,?,?,0)');   // jumlah dirham disimpan di kolom stars
        $s->execute([$u['id'], abId(), $un, "C$ch", $amt]);
        if ($s->rowCount() === 0) { $pdo->rollBack(); fail('Chest ini sudah dibuka.'); }
        $pdo->prepare('UPDATE users SET dirham=dirham+?, dirham_total=dirham_total+? WHERE id=?')->execute([$amt, $amt, $u['id']]); $pdo->commit();
        out(['amount' => $amt, 'dirham' => (int)$u['dirham'] + $amt]);

    case 'dev_mark':   // SEMENTARA: tandai level (dan semua level sebelumnya) selesai
        if (!DEV_MODE) fail('Mode developer nonaktif.', 403);
        $un = (int)($in['unit'] ?? -1); $lv = (int)($in['level'] ?? 0); if (!isset(abUnits()[$un]) || $lv < 1 || $lv > abUnitMeta($un)['levels']) fail('Data tidak valid.');
        $s = db()->prepare('INSERT OR IGNORE INTO progress(user_id,course,unit,node,stars,best) VALUES(?,?,?,?,3,100)');
        for ($l = 1; $l <= $lv; $l++) for ($j = 1; $j <= 4; $j++) $s->execute([$u['id'], abId(), $un, "V$l.$j"]);
        out(['ok' => true]);

    case 'dev_reset':  // SEMENTARA: hapus seluruh progres satu unit
        if (!DEV_MODE) fail('Mode developer nonaktif.', 403);
        db()->prepare('DELETE FROM progress WHERE user_id=? AND course=? AND unit=?')->execute([$u['id'], abId(), (int)($in['unit'] ?? -1)]);
        out(['ok' => true]);
    }
    return false;
}
function ab_finish(array $u, array $at, int $correct, int $total): array {
    return $at['kind'] === 'jump' ? abApplyJump($u, (int)$at['unit'], $correct, $total) : abApplyLesson($u, (int)$at['unit'], (int)$at['level'], (int)$at['lesson'], $correct, $total);
}
function ab_stats(int $uid): array {
    $pr = abProgress($uid);
    return ['levels' => progressLevelsDone($pr), 'units' => count(array_filter(array_keys(abUnits()), fn($u) => abUnitDone($pr, $u)))];
}
function ab_profile(array $u): array {
    $pr = abProgress($u['id']); $st = ab_stats((int)$u['id']); $lessons = 0;
    foreach ($pr as $k => $_) if (preg_match('/:V\d+\.\d+$/', $k)) $lessons++;
    $nglegena = count(array_filter(abCoreUnits(1), fn($id) => abUnits()[$id]['kind'] === 'baris' && abUnitDone($pr, $id)));   // unit baris aksara dasar yang selesai
    return ['nglegenaDone' => $nglegena, 'unitDone' => $st['units'], 'unitTotal' => count(abUnits()), 'levelDone' => $st['levels'], 'levelTotal' => array_sum(array_column(abUnits(), 'levels')), 'lessons' => $lessons];
}
