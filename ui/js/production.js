/* Pagina Storico: anni, mesi e giorni. Il confronto è in comparison.js, il singolo giorno in detailed.js.
 * Tutto si ricava dai valori giornalieri di programproduction. Il periodo mostrato
 * sta nell'indirizzo (#2026, #2026-08, #2026-08-10, #2026-08_2025-08), così funziona il tasto Indietro. */
(function () {
'use strict';
const { $, t, html, scrivi, f, due, data, iso, oggi, scelti, uno, tutti, kwp, pagina, giorno, viste, leggi, leggiDati, ripartisci, tabellaStringhe, ripeti, giorniProduzione, vuoto, colonne, avvia, alRidimensionamento, scelta } = UI;
const S = { anni: null, primo: 0, unita: 'kwh', vista: { anno: null, mese: null }, errore: false, modo: null };

const maiuscola = s => s[0].toUpperCase() + s.slice(1);
const nomeMese = (a, m, stile = 'long') => data(Date.UTC(a, m, 1), { month: stile });
const val = x => S.unita === 'resa' ? x.r : x.k;
const unita = () => S.unita === 'resa' ? 'kWh/kWp' : 'kWh';
const num = (v, grande) => f(v, S.unita === 'resa' ? (v >= 100 ? 0 : v >= 20 ? 1 : 2) : grande || v >= 1000 ? 0 : 1);
const somma = g => g.reduce((s, x) => ({ k: s.k + x.k, r: s.r + x.r }), { k: 0, r: 0 });

/* Da programproduction a { anno: [12 mesi di giorni {g, k: kWh, r: kWh/kWp}] } */
function prepara(j) {
  const giorni = giorniProduzione(j);
  if (!giorni.length) return false;
  S.primo = giorni[0].g; S.anni = {}; S.tutti = giorni;
  giorni.forEach(x => {
    const d = new Date(x.g), a = d.getUTCFullYear();
    (S.anni[a] = S.anni[a] || Array.from({ length: 12 }, () => []))[d.getUTCMonth()].push(x);
  });
  return true;
}
const elenco = () => Object.keys(S.anni).map(Number);

/* ---------- Riepilogo ---------- */
function mostraNumeri() {
  document.querySelectorAll('.u').forEach(e => { e.textContent = unita(); });
  const anni = elenco(), a = anni[anni.length - 1], questo = S.anni[a].flat(), fine = questo[questo.length - 1].g;
  const tot = val(somma(questo));
  scrivi('et-anno', t('year_n', { y: a })); scrivi('anno', num(tot, true));
  if (S.anni[a - 1]) {
    const d = new Date(fine), limite = Date.UTC(a - 1, d.getUTCMonth(), d.getUTCDate());
    const p = val(somma(S.anni[a - 1].flat().filter(x => x.g <= limite)));
    // Se l'anno prima è cominciato a impianto spento il confronto non avrebbe senso
    if (p > 0 && S.primo <= Date.UTC(a - 1, 0, 1)) { const q = Math.round((tot / p - 1) * 100); scrivi('cfr-anno', (q > 0 ? '+' : q < 0 ? '−' : '') + Math.abs(q) + t('percent_same_date', { y: a - 1 })); }
    else scrivi('cfr-anno', ' ');
  }
  const tutti = anni.flatMap(x => S.anni[x].flat());
  scrivi('totale', num(val(somma(tutti)), true)); scrivi('dal', t('since', { d: data(S.primo, { day: 'numeric', month: 'long', year: 'numeric' }) }));
  const mesi = anni.flatMap(x => S.anni[x].map((g, m) => ({ a: x, m, v: val(somma(g)) }))), mm = mesi.reduce((x, y) => y.v > x.v ? y : x);
  scrivi('mese', num(mm.v)); scrivi('quale-mese', nomeMese(mm.a, mm.m) + ' ' + mm.a);
  const gg = tutti.reduce((x, y) => val(y) > val(x) ? y : x);
  scrivi('giorno', num(val(gg))); scrivi('quale-giorno', data(gg.g, { day: 'numeric', month: 'long', year: 'numeric' }));
  const cambi = [...new Set(scelti.flatMap(i => i.history.map(p => Date.parse(p.from))))].filter(x => x > S.primo).sort((x, y) => x - y);
  scrivi('nota-potenza', cambi.length ? t('extension_note', { l: cambi.map(x => t('kwp_from', { k: f(kwp(x), 1), d: data(x, { day: 'numeric', month: 'long', year: 'numeric' }) })).join(', ') }) : '');
}

/* ---------- Grafico ---------- */
function leggiIndirizzo() {
  const m = /^#(\d{4})(?:-(\d{2}))?$/.exec(location.hash), a = m && +m[1], n = m && m[2] ? +m[2] - 1 : null;
  S.vista = a && S.anni[a] ? { anno: a, mese: n !== null && n < 12 && S.anni[a][n].length ? n : null } : { anno: null, mese: null };
}
const indirizzo = (a, m) => a === null ? '#' : '#' + a + (m === null || m === undefined ? '' : '-' + due(m + 1));

function vicini() {
  const { anno: a, mese: m } = S.vista;
  if (a === null) return [null, null];
  if (m === null) return [S.anni[a - 1] ? indirizzo(a - 1) : null, S.anni[a + 1] ? indirizzo(a + 1) : null];
  const passo = d => { const t = new Date(Date.UTC(a, m + d, 1)), y = t.getUTCFullYear(), n = t.getUTCMonth(); return S.anni[y] && S.anni[y][n].length ? indirizzo(y, n) : null; };
  return [passo(-1), passo(1)];
}

function disegna() {
  if (S.modo !== 'periodi') return;
  if (!S.anni) return vuoto('g-storico', S.errore ? t('no_data_retry') : t('loading'));
  const { anno: a, mese: m } = S.vista, og = new Date(oggi()), u = ' ' + unita();
  let voci, corso, o, giorni;
  if (a === null) {
    giorni = elenco().flatMap(x => S.anni[x].flat());
    voci = elenco().map(x => {
      const g = S.anni[x].flat(), z = g.filter(y => !y.k).length, parziale = g[0].g > Date.UTC(x, 0, 1) || x === og.getUTCFullYear();
      return { v: val(somma(g)), sotto: String(x), nome: String(x), href: indirizzo(x), parziale, righe: z ? [t('days_zero', { n: z })] : [] };
    });
    o = { largo: 40, aria: t('aria_years') }; corso = 'year';
  } else if (m === null) {
    giorni = S.anni[a].flat();
    voci = S.anni[a].map((g, i) => {
      const prec = S.anni[a - 1] && S.anni[a - 1][i], rif = prec && prec.length ? val(somma(prec)) : null;
      const righe = rif === null ? [] : [(a - 1) + ': ' + num(rif) + u], z = g.filter(y => !y.k).length;
      if (z) righe.push(t('days_zero', { n: z }));
      return { v: g.length ? val(somma(g)) : null, rif, sotto: nomeMese(a, i, 'short'), nome: maiuscola(nomeMese(a, i)) + ' ' + a, href: g.length ? indirizzo(a, i) : null, righe,
        parziale: a === og.getUTCFullYear() && i === og.getUTCMonth() || g.length > 0 && g[0].g > Date.UTC(a, i, 1) };
    });
    o = { largo: 32, aria: t('aria_months', { y: a }) }; corso = 'month';
  } else {
    giorni = S.anni[a][m];
    voci = giorni.map(x => ({ v: val(x), sotto: data(x.g, { day: 'numeric' }), nome: data(x.g, { weekday: 'long', day: 'numeric', month: 'long' }), href: giorno(x.g), parziale: x.g === oggi(), righe: [S.unita === 'kwh' ? f(x.r, 2) + ' kWh/kWp' : f(x.k, 1) + ' kWh'] }));
    o = { largo: 24, aria: t('aria_days', { m: nomeMese(a, m) + ' ' + a }), toccoMostra: true }; corso = 'day';
  }
  voci.forEach(x => { x.testo = x.v === null ? t('no_value') : num(x.v) + u; if (x.v !== null) x.cima = m !== null ? f(x.v, S.unita === 'resa' ? 2 : 1) : f(x.v, S.unita === 'resa' && a !== null ? 1 : 0); if (x.parziale) x.nome += ' (' + t('partial') + ')'; });
  // I periodi incompleti restano fuori dalla media
  const chiusi = voci.filter(x => x.v !== null && !x.parziale), media = chiusi.length > 1 ? chiusi.reduce((s, x) => s + x.v, 0) / chiusi.length : 0;
  const zeri = giorni.filter(x => !x.k && x.g !== oggi()).length;
  scrivi('riepilogo', t(media ? 'total_avg_' + corso : 'total_is', { t: num(val(somma(giorni))) + u, a: num(media) }) + (m !== null && zeri ? ', ' + t('days_zero', { n: zeri }) : ''));
  const rif = voci.some(x => x.rif);
  $('legenda').hidden = !rif; if (rif) scrivi('leg-rif', t('same_month', { y: a - 1 }));
  scrivi('aiuto', t(a === null ? 'pick_year' : m === null ? 'pick_month' : matchMedia('(pointer: coarse)').matches ? 'touch_day' : 'pick_day'));
  colonne('g-storico', voci, { ...o, media });
  mostraStringhe(giorni);
}

/* ---------- Energia delle stringhe ----------
 * Un anno alla volta, solo quando serve: la prima volta il calcolo può richiedere tempo.
 * Prima dell'ultimo ampliamento le stringhe erano altre, o collegate in un altro modo: quei giorni non si contano */
const STR = { anni: {}, attesa: false }, ampliamento = Date.parse(uno.history[uno.history.length - 1].from);
function mostraStringhe(giorni) {
  if (tutti || uno.strings.length < 2) return;
  S.giorni = giorni;
  const primi = giorni.length; giorni = giorni.filter(x => x.g >= ampliamento);
  if (!giorni.length) { $('blocco-stringhe').hidden = true; return; }
  const anni = [...new Set(giorni.map(x => new Date(x.g).getUTCFullYear()))], manca = anni.reverse().find(a => !STR.anni[a] || !STR.anni[a].fine);
  if (manca !== undefined) leggiStringhe(manca);
  const e = [null, null, null, null], noti = giorni.filter(x => {
    const d = STR.anni[new Date(x.g).getUTCFullYear()], v = d && d.giorni[iso(x.g).replace(/-/g, '')], p = v && ripartisci(v, x.k);
    if (p) p.forEach((k, i) => { if (k !== null) e[i] = (e[i] || 0) + k; });
    return p;
  });
  $('blocco-stringhe').hidden = manca === undefined && !noti.length;
  $('stringhe').hidden = !noti.length;
  if (noti.length) tabellaStringhe('stringhe', e, true);
  const lungo = g => data(g, { day: 'numeric', month: 'long', year: 'numeric' }), prodotti = giorni.filter(x => x.k > 0).length, coperti = noti.filter(x => x.k > 0).length;
  const solo = giorni.length < primi ? t('strings_since', { d: lungo(ampliamento) }) + ' ' : '';
  scrivi('periodo-stringhe', solo + (manca !== undefined ? t(STR.errore ? 'no_data_retry' : 'loading') : noti.length && coperti < prodotti ? t('strings_part', { a: lungo(noti[0].g), b: lungo(noti[noti.length - 1].g), n: noti.length, m: giorni.length }) : ''));
}
async function leggiStringhe(anno) {
  if (STR.attesa) return;
  STR.attesa = true;
  try {
    const j = await leggiDati('strings', '&year=' + anno);
    const n = Object.keys(j.days).length, prima = STR.anni[anno] ? STR.anni[anno].n : -1; // se non avanza non si insiste
    STR.anni[anno] = { giorni: j.days, n, fine: !j.more || n <= prima }; STR.errore = false;
  } catch (x) { console.warn(x); STR.errore = true; }
  STR.attesa = false;
  if (!STR.errore) mostraStringhe(S.giorni);
  else scrivi('periodo-stringhe', t('no_data_retry'));
}

/* ---------- Tabella mese per mese ---------- */
function mostraMesi() {
  const anni = elenco().reverse(), mesi = {}, S0 = [255, 246, 226], S1 = [240, 160, 32];
  let max = 0;
  anni.forEach(a => { mesi[a] = S.anni[a].map(g => g.length ? val(somma(g)) : null); max = Math.max(max, ...mesi[a].map(v => v || 0)); });
  const dec = S.unita === 'resa' ? 1 : 0;
  const cella = (a, v, i) => {
    if (v === null) return '<td></td>';
    const q = v / max, c = S0.map((x, k) => Math.round(x + (S1[k] - x) * q)).join();
    return `<td style="background:rgb(${c})"><a href="${indirizzo(a, i)}" aria-label="${nomeMese(a, i)} ${a}: ${num(v)} ${unita()}">${f(v, dec)}</a></td>`;
  };
  $('mesi').innerHTML = `<thead><tr><th scope="col">${html(t('year'))}</th>${Array.from({ length: 12 }, (_, i) => `<th scope="col">${nomeMese(2024, i, 'short')}</th>`).join('')}<th scope="col">${html(t('total'))}</th></tr></thead><tbody>${anni.map(a => `<tr><th scope="row"><a href="${indirizzo(a)}">${a}</a></th>${mesi[a].map((v, i) => cella(a, v, i)).join('')}<td class="tot">${f(mesi[a].reduce((s, v) => s + (v || 0), 0))}</td></tr>`).join('')}</tbody>`;
}

/* ---------- Che cosa si mostra ----------
 * Il percorso, le frecce e il confronto valgono per tutte le viste */
const leggiModo = () => /^#(day|\d{4}-\d\d-\d\d)$/.test(location.hash) ? 'giorno' : /^#(compare$|\d{4}.*_)/.test(location.hash) ? 'confronto' : 'periodi';
viste.barra = () => {
  const g = S.modo === 'giorno' ? viste.giorno.giorno() : null, x = g !== null ? new Date(g) : null, p = S.modo === 'confronto' && viste.confronto.periodo();
  const [a, m] = x ? [x.getUTCFullYear(), x.getUTCMonth()] : p ? [p.anno, p.mese] : S.modo === 'periodi' ? [S.vista.anno, S.vista.mese] : [null, null];
  const passi = [[t('all_years'), '#']];
  if (a !== null) passi.push([String(a), indirizzo(a)]);
  if (a !== null && m !== null) passi.push([maiuscola(nomeMese(a, m)), indirizzo(a, m)]);
  if (x) passi.push([data(g, { weekday: 'short', day: 'numeric' }), '#']);
  const u = passi.length - 1, h = passi.map(([n, i], k) => k === u ? `<b aria-current="page">${html(n)}</b>` : `<a href="${i}">${html(n)}</a>`).join('<span aria-hidden="true">/</span>');
  if ($('percorso').dataset.h !== h) { $('percorso').innerHTML = h; $('percorso').dataset.h = h; }
  const [prima, dopo] = S.modo === 'periodi' ? S.anni ? vicini() : [null, null] : S.modo === 'giorno' || S.anni ? viste[S.modo].vicini() : [null, null];
  $('frecce').hidden = a === null; $('prima').disabled = !prima; $('dopo').disabled = !dopo; S.vicini = [prima, dopo];
  $('confronta').hidden = !S.anni || a === null || S.modo === 'giorno';
  if (S.anni && !$('confronta').hidden) {
    const c = $('con'); c.value = S.modo === 'confronto' ? viste.confronto.scelta() : '';
    c.querySelector('[value=prima]').disabled = !S.anni[a - 1]; c.querySelector('[value=attesa]').hidden = !scelti.some(i => i.expected.some(v => v > 0));
  }
  if (document.activeElement !== $('data') || g !== null) $('data').value = g === null ? '' : iso(g);
  $('data').max = iso(oggi()); if (S.anni) $('data').min = iso(S.primo);
};
function mostraVista() {
  const modo = leggiModo();
  if (modo === 'giorno' && tutti) return location.replace(pagina('production', location.hash, 1));
  if (modo !== S.modo) {
    if (S.modo && viste[S.modo]) viste[S.modo].nascondi();
    S.modo = modo; document.querySelector('main').dataset.mostra = modo;
    $('blocco-stringhe').hidden = true;
  }
  if (modo === 'periodi') { if (S.anni) leggiIndirizzo(); viste.barra(); disegna(); } else { viste[modo].mostra(); viste.barra(); }
}
function mostra() { mostraNumeri(); mostraMesi(); mostraVista(); }
async function aggiorna() {
  try {
    const j = await leggi('programproduction'), ok = prepara(j);
    viste.confronto.dati(ok ? S.tutti : []); if (ok) viste.giorno.dati(S.primo);
    S.errore = false;
    if (!ok) { mostraVista(); return S.modo === 'periodi' && vuoto('g-storico', t('no_records')); }
    const a = STR.anni[new Date(oggi()).getUTCFullYear()]; if (a) a.fine = false; // la giornata in corso cresce
    mostra();
  } catch (e) { S.errore = true; viste.confronto.errore(); if (!S.anni) disegna(); throw e; }
}

avvia();
// Dai vecchi indirizzi detailed.php e comparison.php
const da = new URLSearchParams(location.search).get('view');
if (da) history.replaceState(null, '', pagina('production', location.hash || (da === 'day' ? '#day' : '#compare')));
scelta('unita', x => { S.unita = x; if (S.anni) { mostraNumeri(); mostraMesi(); disegna(); } viste.confronto.unita(x); });
$('prima').onclick = () => { location.hash = S.vicini[0]; };
$('dopo').onclick = () => { location.hash = S.vicini[1]; };
$('con').onchange = e => {
  const p = S.modo === 'confronto' ? viste.confronto.periodo() : S.vista, h = e.target.value ? viste.confronto.verso(p, e.target.value) : indirizzo(p.anno, p.mese);
  if (h && h !== location.hash) location.hash = h; else mostraVista();
};
$('data').addEventListener('change', e => { const g = Date.parse(e.target.value); if (g && g <= oggi() && g >= (S.primo || 0)) location.href = giorno(g); else viste.barra(); });
$('mesi').addEventListener('click', e => { if (e.target.closest('a')) $('strumenti').scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); });
addEventListener('hashchange', mostraVista);
alRidimensionamento(disegna);
mostraVista();
ripeti(aggiorna, 1800000);
})();
