<?php
// Memuat course Aksara Jawa: mesin abugida bersama dengan paket data 'jawa'.
require_once __DIR__ . '/../_abugida/path.php';
abInit('aksarajawa', 'jawa');
require_once __DIR__ . '/../_abugida/boot.php';
function aksarajawa_api(string $a, array $u, array $in, array $c): bool { return ab_api($a, $u, $in, $c); }
function aksarajawa_finish(array $u, array $at, int $correct, int $total): array { return ab_finish($u, $at, $correct, $total); }
function aksarajawa_profile(array $u): array { return ab_profile($u); }
function aksarajawa_stats(int $uid): array { return ab_stats($uid); }
