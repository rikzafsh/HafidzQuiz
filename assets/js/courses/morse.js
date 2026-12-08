'use strict';
// Modul course Morse: peta belajar bersection, layar pengantar (dengan contoh bunyi), pemutar bunyi (Web Audio), dan hint istilah. Sesi kuis memakai quiz.js.
// Memakai pembantu peta dari courses/tahfidz.js (nodeSvg, chestSvg) yang dimuat dalam halaman yang sama.
const MR_CLS = { 101: 6, 102: 1, 103: 2, 104: 4, 105: 5, 106: 7, 107: 8, 108: 10, 201: 3, 202: 9, 203: 5, 204: 7, 205: 10, 301: 1, 302: 2, 303: 4, 304: 6, 305: 8, 306: 10, 401: 3, 402: 5, 403: 6, 404: 7, 405: 10 };   // warna unit: kelas .uN di app.css

// ---------- Pemutar bunyi ----------
// Jadwal dari server: {ev:[[mulai_ms, durasi_ms], ...], total}. Dijadwalkan sekaligus pada jam AudioContext (bukan setTimeout) agar irama tepat.
const MorseAudio = (() => {
  let ctx = null, osc = null;
  const ensure = () => {
    if (!ctx) { const C = window.AudioContext || window.webkitAudioContext; if (!C) throw new Error('Peramban ini tidak mendukung bunyi.'); ctx = new C(); }
    if (ctx.state === 'suspended') ctx.resume();
    return ctx;
  };
  const unlock = () => { try { const c = ensure(), s = c.createBufferSource(); s.buffer = c.createBuffer(1, 1, 22050); s.connect(c.destination); s.start(0); } catch {} };   // sentuhan pertama membuka izin bunyi (iOS/Safari)
  addEventListener('pointerdown', unlock, { passive: true }); addEventListener('keydown', unlock);
  const stop = () => { if (osc) { try { osc.stop(); } catch {} osc = null; } };
  const play = (spec, { slow = false, tone = 650 } = {}) => new Promise((res, rej) => {
    let c; try { c = ensure(); } catch (e) { return rej(e); }
    stop(); const k = slow ? 1.6 : 1, t0 = c.currentTime + 0.08, R = 0.005;   // R = naik-turun 5 ms agar tidak berbunyi "klik"
    const o = c.createOscillator(), g = c.createGain(); o.type = 'sine'; o.frequency.value = tone; g.gain.value = 0; o.connect(g).connect(c.destination);
    for (const [s, d] of spec.ev) {
      const a = t0 + s * k / 1000, b = a + d * k / 1000;
      g.gain.setValueAtTime(0, a); g.gain.linearRampToValueAtTime(0.5, a + R); g.gain.setValueAtTime(0.5, b - R); g.gain.linearRampToValueAtTime(0, b);
    }
    o.onended = () => { if (osc === o) osc = null; res(); };
    osc = o; o.start(t0); o.stop(t0 + spec.total * k / 1000 + 0.12);
  });
  const hold = (tone = 650) => {   // nada pengiring selama kunci ditekan; release() menghentikannya
    const c = ensure(); stop(); const o = c.createOscillator(), g = c.createGain(); o.type = 'sine'; o.frequency.value = tone; g.gain.value = 0; o.connect(g).connect(c.destination);
    const t = c.currentTime; g.gain.setValueAtTime(0, t); g.gain.linearRampToValueAtTime(0.5, t + 0.005); o.start(t);
    return { release() { const t1 = c.currentTime; g.gain.setValueAtTime(0.5, t1); g.gain.linearRampToValueAtTime(0, t1 + 0.01); o.stop(t1 + 0.02); } };
  };
  return { play, stop, hold, ready: () => !!ctx && ctx.state === 'running' };
})();

// ---------- Layar pengantar: tampil sekali per level; tombol "Lihat lagi" di popup membukanya kembali ----------
async function mrIntroView(u, n, onDone, replay = false) {
  const d = await api('intro', null, `&unit=${u.i}&level=${n.level}`);
  const cell = t => hintify(t);
  const block = b => b.h ? el('h3', {}, cell(b.h)) : b.p ? el('p', {}, cell(b.p)) : b.ex ? el('div', { class: 'iex' }, cell(b.ex))
    : b.audio ? el('div', { class: 'aex' }, b.audio.map(x => el('button', { class: 'abtn alt', type: 'button', onclick: () => MorseAudio.play(x.audio, { slow: store.get('hq_slow') === '1' }).catch(e => toast(e.message)) }, '▶ ' + x.label, x.sub ? el('small', {}, ' ' + x.sub) : '')))
    : b.ul ? el('ul', {}, b.ul.map(t => el('li', {}, cell(t)))) : b.ol ? el('ol', {}, b.ol.map(t => el('li', {}, cell(t))))
    : b.table ? el('table', { class: 'itab' }, el('thead', {}, el('tr', {}, b.table.head.map(h => el('th', {}, cell(h))))), el('tbody', {}, b.table.rows.map(r => el('tr', {}, r.map(c => el('td', {}, cell(c))))))) : '';
  const go = async () => { if (!replay && !d.seen) { try { await api('intro_seen', { unit: u.i, level: n.level }); } catch (e) { toast(e.message); } } onDone(); };
  mount(el('div', { class: 'wrap intro' },
    el('div', { class: 'sh' }, el('button', { class: 'ico', 'aria-label': 'Kembali', onclick: () => mrHome() }, ic('arrowLeft', 22))),
    el('small', { class: 'mut' }, `${u.title} · Level ${n.level}`), el('h2', {}, d.title), d.blocks.map(block),
    el('div', { class: 'foot' }, el('button', { class: 'btn', onclick: go }, replay ? 'Kembali' : 'Mengerti, mulai'))));
  onEnter(go);
}

// ---------- Peta belajar ----------
async function mrHome() {
  redraw = () => mrHome();
  Courses.morse.glossary ??= await api('glossary');
  const sc = await api('sections'); me = sc.user;
  const data = await Promise.all(sc.sections.map(s => api('units', null, '&section=' + s.n)));
  const off = [0, 38, 58, 38, 0, -38, -58, -38];
  let pop = null;
  const closePop = () => { pop?.remove(); pop = null; };
  const reload = async () => { const y = scrollY; await mrHome(); scrollTo(0, y); };
  const place = (row, key, start, btn) => { pop._start = start; pop._key = key; row.after(pop); btn?.focus?.({ preventScroll: true }); pop.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); };
  const play = (u, n) => session(u.i, n.level, n.lesson, mrHome, 'Unit');
  const popup = (row, u, n, ox) => {
    closePop();
    const forced = n.state === 'locked' && devOn, lock = n.state === 'locked' && !devOn, done = n.state === 'done';
    const start = () => n.intro && !n.introSeen ? mrIntroView(u, n, () => play(u, n)) : play(u, n);   // pengantar tampil sekali per level
    const btn = lock ? '' : el('button', { class: 'pbtn', onclick: start }, `${done ? 'Latih lagi' : forced ? 'Mulai (dev)' : 'Mulai'} +${n.xp} XP`);
    const again = !lock && n.intro && n.introSeen ? el('button', { class: 'pbtn alt', onclick: () => mrIntroView(u, n, () => mrHome(), true) }, 'Lihat pengantar lagi') : '';
    const dev = devOn ? el('div', { class: 'devrow' },
      el('button', { onclick: async () => { await api('dev_mark', { unit: u.i, level: n.level }); reload(); } }, 'Tandai selesai s.d. level ini'),
      el('button', { onclick: async () => { if (confirm('Hapus semua progres unit ini (termasuk chest, lompat, dan pengantar)?')) { await api('dev_reset', { unit: u.i }); reload(); } } }, 'Reset unit')) : '';
    pop = el('div', { class: 'pop' + (lock ? ' lk' : ''), style: `--ox:${ox}px`, onclick: e => e.stopPropagation() },
      el('b', {}, `Level ${n.level} dari ${n.levels} · ${n.phase}`),
      el('span', {}, lock ? 'Selesaikan level sebelumnya dulu.' : `${n.skipped ? 'Dilewati lewat tes lompat · ' : done ? 'Selesai · ' : ''}Lesson ${n.lesson} dari ${n.lessons}`),
      lock ? '' : el('small', {}, [n.desc, n.exam ? ' Ujian akhir unit: 15 soal, lulus dengan skor ≥ 80%.' : '']),
      forced ? el('small', { class: 'dv' }, ic('cog', 14), 'Mode developer: level ini sebenarnya masih terkunci.') : '',
      lock ? '' : el('small', {}, `Bonus +${n.bonus} XP jika semua benar di percobaan pertama`), btn, again, dev);
    place(row, u.i + n.id, lock ? null : start, btn);
  };
  const popupJump = (row, u) => {   // "Lompat ke sini": tes 25 soal, semua harus benar (hanya di dalam satu section)
    closePop();
    const start = () => session(u.i, 0, 0, mrHome, 'Unit', { jump: true });
    const btn = el('button', { class: 'pbtn', onclick: start }, 'Mulai tes +20 XP');
    pop = el('div', { class: 'pop', style: '--ox:0px', onclick: e => e.stopPropagation() },
      el('b', {}, 'Lompat ke sini?'), el('span', {}, `Tes 25 soal dari ${u.skip} unit yang dilewati.`),
      el('small', {}, 'Semua jawaban harus benar. Satu salah berarti tes gagal (tanpa nyawa).'),
      el('small', {}, 'Jika berhasil, unit yang dilewati ditandai selesai (tanpa chest) dan unit ini terbuka.'), btn);
    place(row, 'J' + u.i, start, btn);
  };
  const jumpRow = u => {
    const b = el('button', { class: 'node jumpn open', 'aria-label': 'Lompat ke unit ini', onclick: ev => { ev.stopPropagation(); pop && pop._key === 'J' + u.i ? closePop() : popupJump(row, u); } }, el('span', { class: 'ic' }, ic('ff', 34)));
    b.insertAdjacentHTML('afterbegin', nodeSvg(false, 0));
    const row = el('div', { class: 'row' }, el('div', { class: 'nw' }, el('div', { class: 'jbub' }, 'LOMPAT KE SINI?'), b));
    return row;
  };
  const nodeRow = (u, n, k) => {
    const ox = off[k % 8], locked = n.state === 'locked';
    const b = el('button', { class: 'node ' + n.state + (locked && devOn ? ' dev' : ''), 'aria-label': `Level ${n.level}: ${n.phase}`,
      onclick: ev => { ev.stopPropagation(); pop && pop._key === u.i + n.id ? closePop() : popup(row, u, n, ox); } },
      el('span', { class: 'ic' }, locked ? ic(devOn ? 'unlock' : 'lock', 32) : n.state === 'done' ? ic('check', 34) : n.final ? ic('trophy', 34) : String(n.level)));
    b.insertAdjacentHTML('afterbegin', nodeSvg(locked, n.state === 'done' ? 100 : 100 * n.done / n.lessons));
    const row = el('div', { class: 'row' }, el('div', { class: 'nw', style: `transform:translateX(${ox}px)` }, b,
      el('div', { class: 'stars' }, n.skipped ? ic('ff', 16) : n.state === 'done' ? stars(n.stars) : n.state === 'open' ? `${n.done}/${n.lessons}` : '')));
    return row;
  };
  const chestRow = (u, c, k) => {   // chest: terkunci -> siap dibuka -> terbuka (10-20 dirham)
    const b = el('button', { class: 'chest ' + c.state, 'aria-label': `Chest setelah level ${c.after}`, onclick: async ev => {
      ev.stopPropagation(); closePop();
      if (c.state === 'locked') return toast(`Selesaikan Level ${c.after} untuk membuka chest ini`);
      if (c.state === 'opened') return toast(`Chest sudah dibuka: +${c.amount} dirham`);
      const r = await api('claim', { unit: u.i, chest: c.after }); toast(`Chest terbuka! +${r.amount} dirham`); reload();
    } });
    b.insertAdjacentHTML('afterbegin', chestSvg(c.state === 'opened'));
    return el('div', { class: 'row' }, el('div', { class: 'nw', style: `transform:translateX(${off[k % 8]}px)` }, b,
      el('div', { class: 'stars' }, c.state === 'ready' ? 'Buka!' : c.state === 'opened' ? ['+' + c.amount, ic('coin', 14)] : `Level ${c.after}`)));
  };
  const rowsOf = u => { const r = []; u.nodes.forEach(n => { r.push(['n', n]); const c = (u.chests || []).find(c => c.after === n.level); if (c) r.push(['c', c]); }); return r; };
  const unit = u => el('section', { class: 'unit u' + MR_CLS[u.i] },
    el('div', { class: 'uh' }, el('small', {}, u.label + (u.core ? '' : ' · opsional')), el('b', {}, u.title), el('small', { class: 'usub' }, u.sub)),
    el('div', { class: 'path' }, u.jump ? jumpRow(u) : '', rowsOf(u).map(([t, x], k) => t === 'n' ? nodeRow(u, x, k) : chestRow(u, x, k))));
  shell('learn', topbar(), el('div', { class: 'wrap', onclick: closePop },
    data.map((d, i) => el('div', { class: 'psec' + (d.section.open ? '' : ' lk') },
      el('div', { class: 'sechead' }, el('small', {}, `Section ${d.section.n}`), el('b', {}, d.section.name),
        d.section.open ? '' : el('span', { class: 'mut' }, `Selesaikan unit inti Section ${d.section.n - 1} untuk membuka section ini.`)),
      d.units.map(unit)))));
  keys = e => { if (e.key === 'Escape') closePop(); else if (e.key === 'Enter' && pop?._start) { e.preventDefault(); pop._start(); } };
  document.querySelector('.node.open:not(.jumpn)')?.scrollIntoView({ block: 'center' });
}

// ---------- Pendaftaran modul course ----------
Courses.morse = {
  nav: [['learn', 'Belajar', 'home', () => mrHome()]],
  home: () => mrHome(),
  glossary: null,   // diisi dari api glossary saat peta dibuka; dipakai hintify untuk [[istilah]]
  audio: MorseAudio,   // dipakai quiz.js untuk soal bersuara
  statCards: (s, card) => [card('check', `${s.unitDone ?? 0}/${s.unitTotal ?? 24}`, 'Unit Morse selesai'), card('target', `${s.levelDone ?? 0}/${s.levelTotal ?? 144}`, 'Level Morse selesai')],
  achievements: s => [{ icon: 'bolt', title: 'Pendengar Pertama', steps: [1, 6, 20, 46], text: n => `Selesaikan ${n} level Morse`, val: () => s.levelDone ?? 0 },
    { icon: 'trophy', title: 'Alfabet Lengkap', steps: [1, 4, 7], text: n => `Selesaikan ${n} unit huruf Morse`, val: () => Math.min(7, s.unitDone ?? 0) },
    { icon: 'target', title: 'Penyalin Angka', steps: [1, 4], text: n => `Selesaikan ${n} unit angka dan tanda baca Morse`, val: () => s.angkaDone ?? 0 },
    { icon: 'check', title: 'Penyampai Pesan', steps: [1, 5], text: n => `Selesaikan ${n} unit kata dan pesan Morse`, val: () => s.kataDone ?? 0 }],
  summary: s => `${s.unitDone ?? 0}/${s.unitTotal ?? 24} unit selesai`,
};
