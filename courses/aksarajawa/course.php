<?php
// Manifest course Aksara Jawa (mesin bersama: courses/_abugida; paket data: data/abugida/jawa.json). Lihat src/courses.php untuk arti tiap kunci.
return [
    'id' => 'aksarajawa', 'name' => 'Aksara Jawa', 'subtitle' => 'Hanacaraka', 'icon' => 'scroll', 'color' => '#c8553d', 'order' => 5, 'status' => 'ready',
    'description' => 'Belajar membaca dan menulis aksara Jawa dari aksara dasar (nglegena), lalu sandhangan dan angka, dengan latihan membaca kata.',
    'boot' => 'boot.php', 'api' => 'aksarajawa_api', 'finish' => 'aksarajawa_finish', 'profile' => 'aksarajawa_profile', 'stats' => 'aksarajawa_stats',
    'categories' => ['budaya', 'keterampilan'],
];
