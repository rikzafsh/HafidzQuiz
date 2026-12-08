'use strict';
// Pabrik modul course abugida (Jawa, dan nanti Kawi, Bali, dll.): peta belajar bersection, layar pengantar, dan pendaftaran modul.
// Dimuat sebelum modul tiap course (berkas ini berawalan garis bawah sehingga urut lebih awal). Sesi kuis memakai quiz.js.
// Memakai pembantu peta dari courses/tahfidz.js (nodeSvg, chestSvg) yang dimuat dalam halaman yang sama.
// cfg: { short: 'Aksara Jawa', unitTotal, levelTotal, achievements: s => [...] }
function abugidaCourse(cfg) {
  const C = {
    nav: [['learn', 'Belajar', 'home', () => home()]],
    home: () => home(),
    glossary: null,   // diisi dari api glossary saat peta dibuka; dipakai hintify untuk [[istilah]]
    statCards: (s, card) => [card('check', `${s.unitDone ?? 0}/${s.unitTotal ?? cfg.unitTotal}`, `Unit ${cfg.short} selesai`), card('target', `${s.levelDone ?? 0}/${s.levelTotal ?? cfg.levelTotal}`, `Level ${cfg.short} selesai`)],
    achievements: cfg.achievements,
    summary: s => `${s.unitDone ?? 0}/${s.unitTotal ?? cfg.unitTotal} unit selesai`,
  };
  // ---------- Layar pengantar: tampil sekali per level; tombol "Lihat lagi" di popup membukanya kembali ----------
  async function introView(u, n, onDone, replay = false) {
    const d = await api('intro', null, `&unit=${u.i}&level=${n.level}`);
    const cell = t => hintify(t);
    const block = b => b.h ? el('h3', {}, cell(b.h)) : b.p ? el('p', {}, cell(b.p)) : b.ex ? el('div', { class: 'iex' }, cell(b.ex))
      : b.ul ? el('ul', {}, b.ul.map(t => el('li', {}, cell(t)))) : b.ol ? el('ol', {}, b.ol.map(t => el('li', {}, cell(t))))
      : b.table ? el('table', { class: 'itab' }, el('thead', {}, el('tr', {}, b.table.head.map(h => el('th', {}, cell(h))))), el('tbody', {}, b.table.rows.map(r => el('tr', {}, r.map(c => el('td', {}, cell(c))))))) : '';
    const go = async () => { if (!replay && !d.seen) { try { await api('intro_seen', { unit: u.i, level: n.level }); } catch (e) { toast(e.message); } } onDone(); };
    mount(el('div', { class: 'wrap intro' },
      el('div', { class: 'sh' }, el('button', { class: 'ico', 'aria-label': 'Kembali', onclick: () => home() }, ic('arrowLeft', 22))),
      el('small', { class: 'mut' }, `${u.title} · Level ${n.level}`), el('h2', {}, d.title), d.blocks.map(block),
      el('div', { class: 'foot' }, el('button', { class: 'btn', onclick: go }, replay ? 'Kembali' : 'Mengerti, mulai'))));
    onEnter(go);
  }

  // ---------- Peta belajar ----------
  async function home() {
    redraw = () => home();
    C.glossary ??= await api('glossary');
    const sc = await api('sections'); me = sc.user;
    const data = await Promise.all(sc.sections.map(s => api('units', null, '&section=' + s.n)));
    const off = [0, 38, 58, 38, 0, -38, -58, -38];
    let pop = null;
    const closePop = () => { pop?.remove(); pop = null; };
    const reload = async () => { const y = scrollY; await home(); scrollTo(0, y); };
    const place = (row, key, start, btn) => { pop._start = start; pop._key = key; row.after(pop); btn?.focus?.({ preventScroll: true }); pop.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); };
    const play = (u, n) => session(u.i, n.level, n.lesson, home, 'Unit');
    const popup = (row, u, n, ox) => {
      closePop();
      const forced = n.state === 'locked' && devOn, lock = n.state === 'locked' && !devOn, done = n.state === 'done';
      const start = () => n.intro && !n.introSeen ? introView(u, n, () => play(u, n)) : play(u, n);   // pengantar tampil sekali per level
      const btn = lock ? '' : el('button', { class: 'pbtn', onclick: start }, `${done ? 'Latih lagi' : forced ? 'Mulai (dev)' : 'Mulai'} +${n.xp} XP`);
      const again = !lock && n.intro && n.introSeen ? el('button', { class: 'pbtn alt', onclick: () => introView(u, n, () => home(), true) }, 'Lihat pengantar lagi') : '';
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
      const start = () => session(u.i, 0, 0, home, 'Unit', { jump: true });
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
    const unit = u => el('section', { class: 'unit u' + u.cls },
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


  return C;
}
