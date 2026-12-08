<?php
// Manifest course Morse (huruf, angka, kata, dan mengirim). Lihat src/courses.php untuk arti tiap kunci.
return [
    'id' => 'morse', 'name' => 'Morse', 'subtitle' => 'Kode bunyi', 'icon' => 'bolt', 'color' => '#7c4dff', 'order' => 4, 'status' => 'ready',
    'description' => 'Belajar mendengar dan membaca kode Morse: huruf, ritme, dan kelompok huruf, dengan metode jeda lebar yang dirapatkan bertahap.',
    'boot' => 'boot.php', 'api' => 'morse_api', 'finish' => 'morse_finish', 'profile' => 'morse_profile', 'decode' => 'morse_decode', 'judge' => 'morse_judge', 'stats' => 'morse_stats',
    'categories' => ['sandi', 'keterampilan'],
];
