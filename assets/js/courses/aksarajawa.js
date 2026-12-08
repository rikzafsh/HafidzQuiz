'use strict';
// Modul course Aksara Jawa: seluruh tampilan dari pabrik abugidaCourse (assets/js/courses/_abugida.js); di sini hanya konfigurasi.
Courses.aksarajawa = abugidaCourse({
  short: 'Aksara Jawa', unitTotal: 10, levelTotal: 43,
  achievements: s => [{ icon: 'scroll', title: 'Pembaca Aksara', steps: [1, 4, 10, 20], text: n => `Selesaikan ${n} level Aksara Jawa`, val: () => s.levelDone ?? 0 },
    { icon: 'trophy', title: 'Nglegena Lengkap', steps: [1, 4, 7], text: n => `Selesaikan ${n} unit aksara dasar`, val: () => s.nglegenaDone ?? 0 }],
});
