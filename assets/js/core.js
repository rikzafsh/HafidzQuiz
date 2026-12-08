'use strict';
// Inti klien: pembantu DOM, panggilan API, state global (me), keyboard, dan registry modul course (Courses).
const app = document.getElementById('app');
const el = (t, a = {}, ...c) => {
  const e = document.createElement(t);
  for (const k in a) { if (a[k] == null || a[k] === false) continue; k === 'class' ? e.className = a[k] : k.startsWith('on') ? e.addEventListener(k.slice(2), a[k]) : e.setAttribute(k, a[k]); }
  c.flat(9).forEach(x => e.append(x instanceof Node ? x : String(x ?? '')));
  return e;
};
const api = async (a, body, qs = '') => {
  const r = await fetch('api.php?a=' + a + qs + (me?.course ? '&course=' + encodeURIComponent(me.course) : ''), body ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) } : {});
  let j; try { j = JSON.parse(await r.text()); } catch { throw Object.assign(new Error('Respons server tidak valid'), { status: r.status || 500 }); }
  if (!r.ok || j.error) throw Object.assign(new Error(j.error || 'Terjadi kesalahan'), { status: r.status });
  return j;
};
const toast = m => { const t = el('div', { class: 'toast' }, m); document.body.append(t); setTimeout(() => t.remove(), 2400); };

// ---------- Keyboard, layar, navigasi ----------
let keys = null; // penangan keyboard milik layar yang sedang tampil
const onEnter = fn => { keys = e => { if (e.key === 'Enter') { e.preventDefault(); if (!e.repeat) fn(); } }; };
addEventListener('keydown', e => { if (keys && !e.ctrlKey && !e.metaKey && !e.altKey && !e.target.matches('input,textarea,select')) keys(e); });
let keyup = null;   // pelepasan tombol (untuk soal ketuk yang mengukur lama tekan)
addEventListener('keyup', e => { if (keyup && !e.ctrlKey && !e.metaKey && !e.altKey && !e.target.matches('input,textarea,select')) keyup(e); });
let leaveScreen = null;   // dipanggil saat layar diganti (mis. melepas pendengar 'resize' milik layar tertentu)
let ddClose = null;       // menutup dropdown pemilih kursus bila sedang terbuka
const mount = (...n) => { keys = null; keyup = null; leaveScreen?.(); leaveScreen = null; ddClose?.(); app.replaceChildren(...n); scrollTo(0, 0); };
let me = null;
addEventListener('unhandledrejection', e => e.reason?.status === 401 ? authView() : toast(e.reason?.message || 'Terjadi kesalahan'));
const store = { get: k => { try { return localStorage.getItem(k); } catch { return null; } }, set: (k, v) => { try { localStorage.setItem(k, v); } catch {} } };
let devOn = store.get('hq_dev') === '1', redraw = null;   // devOn: mode developer sementara (hanya efektif bila server DEV_MODE = true)

const fmtTime = s => Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');

// Registry modul course. Setiap berkas assets/js/courses/<id>.js mendaftarkan modulnya, mis.:
//   Courses.<id> = { nav: [[idMenu, label, ikon, fungsi]], home(), statCards?(stats, card), achievements?(stats), summary?(stats), profileActions?() }
// 'me.course' (id kursus aktif) menentukan modul yang dipakai untuk layar Belajar dan menu.
const Courses = {};

// ---------- Hint istilah (garis bawah putus-putus + balon penjelasan) ----------
// Teks soal/pengantar boleh memuat [[istilah]]; penjelasannya dari Courses.<id>.glossary (kunci huruf kecil).
// hintify(teks) -> array simpul DOM/teks siap disisipkan lewat el(). Hanya dipakai pada judul, konteks, dan pengantar (bukan pada opsi jawaban).
let glPop = null;
const glHide = () => { glPop?.remove(); glPop = null; };
const glShow = (a, tip) => {
  glHide(); glPop = el('div', { class: 'gl-pop', role: 'tooltip' }, tip); document.body.append(glPop);
  const r = a.getBoundingClientRect(), w = glPop.offsetWidth, x = Math.min(Math.max(8, r.left + r.width / 2 - w / 2), innerWidth - w - 8);
  const below = r.bottom + 8 + glPop.offsetHeight < innerHeight || r.top < glPop.offsetHeight + 12;
  glPop.style.left = x + 'px'; glPop.style.top = (below ? r.bottom + 8 : r.top - glPop.offsetHeight - 8) + 'px';
};
addEventListener('click', e => { if (!e.target.closest?.('.gl')) glHide(); });
addEventListener('keydown', e => { if (e.key === 'Escape') glHide(); });
const hintify = (text, gloss = Courses[me?.course]?.glossary) => {
  const parts = String(text ?? '').split(/\[\[(.+?)\]\]/g);   // genap = teks biasa, ganjil = istilah
  return parts.map((p, i) => {
    if (i % 2 === 0) return p;
    const tip = gloss?.[p.toLowerCase()]; if (!tip) return p;
    const a = el('span', { class: 'gl', tabindex: 0, role: 'button', 'aria-label': `${p}: ${tip}` }, p);
    if (matchMedia('(hover: hover)').matches) { a.addEventListener('mouseenter', () => glShow(a, tip)); a.addEventListener('mouseleave', glHide); }   // layar sentuh: ketuk (click) membuka, ketuk di luar menutup
    a.addEventListener('focus', () => glShow(a, tip)); a.addEventListener('blur', glHide);
    a.addEventListener('click', e => { e.stopPropagation(); glShow(a, tip); });
    return a;
  });
};
