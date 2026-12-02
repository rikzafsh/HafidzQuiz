<?php
// Manifest course Pawukon (kalender Jawa: saptawara, pancawara, weton, sadwara). Lihat src/courses.php untuk arti tiap kunci.
return [
    'id' => 'pawukon', 'name' => 'Pawukon', 'subtitle' => 'Kalender Jawa', 'icon' => 'calendar', 'color' => '#e8590c', 'order' => 3, 'status' => 'ready',
    'description' => 'Belajar hari, pasaran, weton, neptu, dan paringkelan: urutan, hitungan hari, dan modulo.',
    'boot' => 'boot.php', 'api' => 'pawukon_api', 'finish' => 'pawukon_finish', 'profile' => 'pawukon_profile', 'stats' => 'pawukon_stats',
    'categories' => ['kalender', 'budaya'],
];
