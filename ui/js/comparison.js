/* Storico, confronto: due mesi o due anni, oppure un periodo e la produzione attesa.
 * I giorni arrivano da production.js, che decide anche quando mostrarlo. I periodi stanno nell'indirizzo: #2026-08_2025-08, #2026_2025, #2026-08_expected.
 * I totali contano solo i giorni che entrambi i periodi hanno, e solo giornate concluse. */
(function () {
'use strict';
const { GIORNO, $, t, html, scrivi, f, due, data, iso, oggi, scelti, kwpDi, kwp, giorno, viste, scala, tela, monta, fumetto, colonne, alRidimensionamento } = UI;
const S = { giorni: null, attesa: null, unita: 'kwh', a: null, b: null, stato: 'attesa', attiva: false };
const PASSI = [.05, .1, .2, .5, 1, 2, 5, 10, 20, 50, 100, 200, 500, 1000, 2000, 5000];

const maiuscola = s => s[0].toUpperCase() + s.slice(1);
const nomeMese = (m, stile = 'long') => data(Date.UTC(2024, m, 1), { month: stile });
const val = x => S.unita === 'resa' ? x.r : x.k;
const unita = () => S.unita === 'resa' ? 'kWh/kWp' : 'kWh';
const num = v => { const a = Math.abs(v); return f(v, S.unita === 'resa' ? (a >= 100 ? 0 : a >= 20 ? 1 : 2) : a >= 1000 ? 0 : 1); };
const segno = (v, t) => (v > 0 ? '+' : v < 0 ? '−' : '') + t(Math.abs(v));
const somma = g => g.reduce((s, x) => s + val(x), 0);

/* ---------- Periodi ----------
 * Un periodo è {anno, mese} (mese null = anno intero) oppure 'attesa' */
const testo = p => p === 'attesa' ? 'expected' : p.anno + (p.mese === null ? '' : '-' + due(p.mese + 1));
const indirizzo = (a, b) => '#' + testo(a) + '_' + testo(b);
const nome = p => p === 'attesa' ? t('expected') : p.mese === null ? t('year_n', { y: p.anno }) : maiuscola(nomeMese(p.mese)) + ' ' + p.anno;
const limiti = p => p.mese === null ? [Date.UTC(p.anno, 0, 1), Date.UTC(p.anno, 11, 31)] : [Date.UTC(p.anno, p.mese, 1), Date.UTC(p.anno, p.mese + 1, 0)];
/* Posizione del giorno nel periodo: con gli anni il 29 febbraio ha sempre il suo posto, così le date restano allineate */
const posto = (g, annuale) => { const d = new Date(g); return annuale ? (Date.UTC(2024, d.getUTCMonth(), d.getUTCDate()) - Date.UTC(2024, 0, 1)) / GIORNO : d.getUTCDate() - 1; };
const nomePosto = (i, annuale) => annuale ? data(Date.UTC(2024, 0, 1) + i * GIORNO, { day: 'numeric', month: 'long' }) : t('day_n', { d: i + 1 });

/* Giorni del periodo, con l'inizio e la fine reali se è incompleto */
function estrai(p, annuale) {
  const [da, a] = limiti(p), og = oggi();
  const g = S.giorni.filter(x => x.g >= da && x.g <= a && x.g < og).map(x => ({ ...x, i: posto(x.g, annuale) }));
  if (!g.length) return { g, da: 0, a: -1 };
  return { g, da: g[0].g > da ? g[0].i : 0, a: g[g.length - 1].g < a ? g[g.length - 1].i : Infinity };
}
/* La produzione attesa della configurazione vale per expectedKwp: qui è proporzionata alla potenza installata quel giorno */
function giorniAttesi(p, annuale) {
  const [da, a] = limiti(p), g = [];
  for (let x = da; x <= a; x += GIORNO) {
    const d = new Date(x), m = d.getUTCMonth(), quanti = new Date(Date.UTC(d.getUTCFullYear(), m + 1, 0)).getUTCDate();
    const k = scelti.reduce((s, i) => s + i.expected[m] / quanti / i.expectedKwp * kwpDi(i, x), 0);
    g.push({ g: x, i: posto(x, annuale), k, r: k / kwp(x) });
  }
  return { g, da: 0, a: Infinity };
}

/* ---------- Pagina ---------- */
function mostra() {
  if (!S.attiva) return;
  document.querySelectorAll('.u').forEach(e => { e.textContent = unita(); });
  if (S.giorni) riempiScelte();
  const avviso = x => {
    scrivi('messaggio', x); $('messaggio').hidden = false; $('grafici').hidden = true; scrivi('limite', '');
    ['tot-a', 'tot-b', 'diff', 'media'].forEach(i => scrivi(i, '–')); ['nota-a', 'nota-b', 'diff-pc', 'media-b'].forEach(i => scrivi(i, ' '));
  };
  if (!S.giorni) return avviso(S.stato === 'errore' ? t('no_data_retry') : S.stato === 'vuoto' ? t('no_records') : t('loading'));
  const attesa = S.b === 'attesa', annuale = S.a.mese === null, nA = nome(S.a), nB = nome(S.b);
  scrivi('et-a', nA); scrivi('et-b', nB);
  const rif = scelti.reduce((s, i) => s + i.expectedKwp, 0), adattata = attesa && scelti.some(i => i.history.some(p => Math.abs(p.kwp - i.expectedKwp) > .001));
  scrivi('nota-attesa', attesa ? t(adattata ? 'expected_scaled' : 'expected_note', { k: f(rif, 1) }) : '');
  const A = estrai(S.a, annuale), B = attesa ? giorniAttesi(S.a, annuale) : estrai(S.b, annuale);
  if (!A.g.length || !B.g.length) return avviso(t('no_finished_days', { p: A.g.length ? nB : nA }));
  const da = Math.max(A.da, B.da), a = Math.min(A.a, B.a), comuni = P => P.g.filter(x => x.i >= da && x.i <= a);
  const cA = comuni(A), cB = comuni(B);
  if (!cA.length || !cB.length) return avviso(t('no_common_days'));
  $('messaggio').hidden = true; $('grafici').hidden = false;

  const tA = somma(cA), tB = somma(cB), zeri = g => { const z = g.filter(x => !x.k).length; return z ? ', ' + t('n_zero', { n: z }) : ''; };
  const quanti = g => t('days', { n: g.length });
  scrivi('tot-a', num(tA)); scrivi('nota-a', quanti(cA) + zeri(cA));
  scrivi('tot-b', num(tB)); scrivi('nota-b', quanti(cB) + zeri(cB));
  scrivi('diff', segno(tA - tB, num)); scrivi('diff-pc', tB > 0 ? segno(Math.round((tA / tB - 1) * 100), x => f(x)) + '%' : t('no_percent'));
  scrivi('media', num(tA / cA.length)); scrivi('media-b', nB + ': ' + num(tB / cB.length));
  const parziale = da > 0 || a !== Infinity;
  const inizio = Math.max(da, 0), fine = Math.min(a, cA[cA.length - 1].i);
  scrivi('limite', parziale ? t(inizio === fine ? 'limit_one' : 'limit', { a: nomePosto(inizio, annuale), b: nomePosto(fine, annuale) }) : '');
  ['leg-a', 'leg-a2'].forEach(i => scrivi(i, nA)); ['leg-b', 'leg-b2'].forEach(i => scrivi(i, nB));
  cumulata([{ nome: nA, ...accumula(A.g, da) }, { nome: nB, ...accumula(B.g, da) }], annuale);
  perPeriodo(A, B, da, a, annuale, nB);
}

function accumula(g, da) { let s = 0; return { punti: g.filter(x => x.i >= da).map(x => [x.i, s += val(x)]) }; }

function cumulata([A, B], annuale) {
  const tl = tela('g-cumulata'); if (!tl.w) return;
  const n = annuale ? 366 : Math.max(28, ...[A, B].map(s => s.punti[s.punti.length - 1][0] + 1));
  const { passo, max } = scala(Math.max(.05, ...[A, B].map(s => s.punti[s.punti.length - 1][1])), PASSI, 5);
  const L = 48, R = 14, T = 12, G = 26, X = i => L + i / (n - 1) * (tl.w - L - R), Y = v => T + (1 - v / max) * (tl.h - T - G), dec = passo < .1 ? 2 : passo < 1 ? 1 : 0;
  let s = '';
  for (let k = 0; k * passo <= max + passo / 9; k++) { const v = k * passo; s += `<line class="${k ? 'gr' : 'base'}" x1="${L}" x2="${tl.w - R}" y1="${Y(v)}" y2="${Y(v)}"/><text x="${L - 8}" y="${Y(v) + 4}" text-anchor="end">${f(v, dec)}</text>`; }
  if (annuale) {
    const ogni = Math.ceil(34 / ((tl.w - L - R) / 12));
    for (let m = 0; m < 12; m += ogni) s += `<text x="${X(posto(Date.UTC(2024, m, 1), true))}" y="${tl.h - 6}" text-anchor="${m ? 'middle' : 'start'}">${nomeMese(m, 'short')}</text>`;
  } else {
    const ogni = Math.ceil(24 / ((tl.w - L - R) / (n - 1)));
    for (let i = 0; i < n; i += ogni) s += `<text x="${X(i)}" y="${tl.h - 6}" text-anchor="middle">${i + 1}</text>`;
  }
  const linea = p => p.map(([i, v], k) => (k ? 'L' : 'M') + X(i).toFixed(1) + ',' + Y(v).toFixed(1)).join('');
  const u = A.punti[A.punti.length - 1];
  s += `<path class="area" d="${linea(A.punti)}L${X(u[0])},${Y(0)}L${X(A.punti[0][0])},${Y(0)}Z"/><path class="ieri" d="${linea(B.punti)}"/><path class="oggi" d="${linea(A.punti)}"/><circle class="punto" r="5" cx="${X(u[0])}" cy="${Y(u[1])}"/><line class="mirino" y1="${T}" y2="${tl.h - G}"/>`;
  const svg = monta(tl, s, t('aria_cumulative'));
  svg.setAttribute('tabindex', '0');
  const mir = svg.querySelector('.mirino'), mA = new Map(A.punti), mB = new Map(B.punti), tutti = [...new Set([...mA.keys(), ...mB.keys()])].sort((x, y) => x - y);
  let qui = null;
  const esci = () => { qui = null; mir.style.visibility = 'hidden'; tl.fum.style.visibility = 'hidden'; };
  const segna = k => {
    qui = Math.min(tutti.length - 1, Math.max(0, k));
    const i = tutti[qui], a = mA.get(i), b = mB.get(i), r = [maiuscola(nomePosto(i, annuale))];
    if (a !== undefined) r.push(A.nome + ': ' + num(a) + ' ' + unita());
    if (b !== undefined) r.push(B.nome + ': ' + num(b) + ' ' + unita());
    if (a !== undefined && b !== undefined && b > 0) r.push(t('difference') + ': ' + segno(Math.round((a / b - 1) * 100), x => f(x)) + '%');
    mir.setAttribute('x1', X(i)); mir.setAttribute('x2', X(i)); mir.style.visibility = 'visible';
    fumetto(tl, X(i), Y(Math.max(a || 0, b || 0)), r);
  };
  const muovi = e => {
    const i = (e.clientX - svg.getBoundingClientRect().left - L) / (tl.w - L - R) * (n - 1);
    segna(tutti.reduce((m, x, k) => Math.abs(x - i) < Math.abs(tutti[m] - i) ? k : m, 0));
  };
  svg.onpointermove = muovi; svg.onpointerdown = muovi; svg.onpointerleave = esci; svg.onblur = esci;
  svg.onkeydown = e => { const d = { ArrowLeft: -1, ArrowRight: 1 }[e.key]; if (!d) return; e.preventDefault(); segna(qui === null ? (d > 0 ? 0 : tutti.length - 1) : qui + d); };
}

/* Colonne: mesi se si confrontano anni, altrimenti giorni. La lineetta è il periodo di confronto */
function perPeriodo(A, B, da, a, annuale, nB) {
  scrivi('et-colonne', t(annuale ? 'month_by_month' : 'day_by_day') + ' (' + unita() + ')');
  const quale = x => annuale ? new Date(x.g).getUTCMonth() : x.i, n = annuale ? 12 : Math.max(A.g[A.g.length - 1].i, B.g[B.g.length - 1].i) + 1;
  const dentro = x => x.i >= da && x.i <= a, anno = S.a.anno, u = ' ' + unita();
  const voci = Array.from({ length: n }, (_, i) => {
    let gA = A.g.filter(x => quale(x) === i), gB = B.g.filter(x => quale(x) === i), parziale = false;
    // Un mese incompleto si confronta solo sui giorni comuni
    if (annuale && gA.length && gB.length) { const p = gA.filter(dentro), q = gB.filter(dentro); if (p.length && q.length && (p.length < gA.length || q.length < gB.length)) { gA = p; gB = q; parziale = true; } }
    const v = gA.length ? somma(gA) : null, rif = gB.length ? somma(gB) : null, righe = rif === null ? [] : [nB + ': ' + num(rif) + u];
    if (v !== null && rif > 0) righe.push(t('difference') + ': ' + segno(Math.round((v / rif - 1) * 100), x => f(x)) + '%');
    return {
      v, rif, righe, testo: v === null ? t('no_value') : (annuale ? S.a.anno + ': ' : '') + num(v) + u,
      cima: v === null ? '' : f(v, annuale ? (S.unita === 'resa' ? 1 : 0) : S.unita === 'resa' ? 2 : 1),
      sotto: annuale ? nomeMese(i, 'short') : String(i + 1),
      nome: annuale ? maiuscola(nomeMese(i)) + (parziale ? ' (' + t('partial') + ')' : '') : gA.length ? data(gA[0].g, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) : maiuscola(t('day_n', { d: i + 1 })),
      href: v === null ? null : annuale ? indirizzo({ anno, mese: i }, S.b === 'attesa' ? 'attesa' : { anno: S.b.anno, mese: i }) : giorno(gA[0].g)
    };
  });
  const tocco = matchMedia('(pointer: coarse)').matches;
  scrivi('aiuto-confronto', t((tocco ? 'touch_' : 'pick_') + (annuale ? 'month_compare' : 'day')));
  colonne('g-colonne', voci, { largo: annuale ? 32 : 24, aria: t(annuale ? 'month_by_month' : 'day_by_day'), toccoMostra: true });
}

/* ---------- Scelte ---------- */
const anni = () => [...new Set(S.giorni.map(x => new Date(x.g).getUTCFullYear()))].reverse();
const opzioni = (id, voci, scelto) => { const h = voci.map(([v, x]) => `<option value="${v}">${html(x)}</option>`).join(''), e = $(id); if (e.dataset.h !== h) { e.innerHTML = h; e.dataset.h = h; } e.value = String(scelto); };
const MESI = Array.from({ length: 12 }, (_, i) => [i, maiuscola(nomeMese(i))]);
/* I pulsanti sopra il grafico bastano per l'anno prima e per la produzione attesa: le altre scelte compaiono solo se servono */
const annoPrima = () => S.b !== 'attesa' && S.b.anno === S.a.anno - 1 && S.b.mese === S.a.mese;
function riempiScelte() {
  $('periodi').hidden = S.b === 'attesa' || annoPrima() && !S.altro;
  if (S.b === 'attesa') return;
  const annuale = S.a.mese === null;
  opzioni('mese-b', annuale ? [['', t('whole_year')]] : MESI, annuale ? '' : S.b.mese);
  $('mese-b').disabled = annuale;
  opzioni('anno-b', anni().map(a => [a, a]), S.b.anno);
}
const vai = (a, b) => { location.hash = indirizzo(a, b); };
$('periodi').addEventListener('submit', e => e.preventDefault());
$('periodi').addEventListener('change', () => { S.altro = true; vai(S.a, { anno: +$('anno-b').value, mese: S.a.mese === null ? null : +$('mese-b').value }); });

function dallIndirizzo() {
  const m = /^#(\d{4})(?:-(\d{2}))?_(?:(expected)|(\d{4})(?:-(\d{2}))?)$/.exec(location.hash), an = anni();
  if (m) {
    const mese = x => x === undefined ? null : +x - 1, ok = p => an.includes(p.anno) && (p.mese === null || p.mese >= 0 && p.mese < 12);
    const a = { anno: +m[1], mese: mese(m[2]) }, b = m[3] ? 'attesa' : { anno: +m[4], mese: mese(m[5]) };
    if (ok(a) && (b === 'attesa' ? S.attesa : ok(b) && (a.mese === null) === (b.mese === null))) { S.a = a; S.b = b; return; }
  }
  // Scelta iniziale: il mese di ieri e lo stesso mese dell'anno prima
  const ieri = new Date(oggi() - GIORNO), anno = an.includes(ieri.getUTCFullYear()) ? ieri.getUTCFullYear() : an[0];
  S.a = { anno, mese: ieri.getUTCMonth() }; S.b = { anno: an.includes(anno - 1) ? anno - 1 : anno, mese: S.a.mese };
}

/* Il periodo prima o dopo: si spostano insieme tutti e due */
function vicini() {
  if (!S.a) return [null, null];
  const an = anni(), passo = d => {
    const sposta = p => { if (p === 'attesa') return p; const x = new Date(Date.UTC(p.anno + (p.mese === null ? d : 0), (p.mese || 0) + (p.mese === null ? 0 : d), 1)); return { anno: x.getUTCFullYear(), mese: p.mese === null ? null : x.getUTCMonth() }; };
    const a = sposta(S.a), b = sposta(S.b), c = p => p === 'attesa' || S.giorni.some(x => x.g >= limiti(p)[0] && x.g <= limiti(p)[1]);
    return an.includes(a.anno) && c(a) && c(b) ? indirizzo(a, b) : null;
  };
  return [passo(-1), passo(1)];
}
viste.confronto = {
  dati(g) { S.giorni = g; S.stato = g.length ? 'ok' : 'vuoto'; if (!g.length) S.giorni = null; S.attesa = scelti.some(i => i.expected.some(x => x > 0)); },
  errore() { if (!S.giorni) { S.stato = 'errore'; mostra(); } },
  unita(u) { S.unita = u; mostra(); },
  mostra() { S.attiva = true; if (S.giorni) dallIndirizzo(); mostra(); },
  nascondi() { S.attiva = false; S.altro = false; },
  vicini, periodo: () => S.a,
  scelta: () => !S.b ? '' : S.b === 'attesa' ? 'attesa' : annoPrima() && !S.altro ? 'prima' : 'altro',
  /* Indirizzo del confronto scelto per un periodo; null se non è possibile */
  verso(a, come) {
    S.altro = come === 'altro';
    if (come === 'attesa') return indirizzo(a, 'attesa');
    const b = { anno: a.anno - 1, mese: a.mese }, an = anni();
    if (an.includes(b.anno)) return indirizzo(a, b);
    return come === 'altro' ? indirizzo(a, { anno: an.find(x => x !== a.anno) || a.anno, mese: a.mese }) : null;
  }
};
alRidimensionamento(() => { if (S.giorni) mostra(); });
})();
