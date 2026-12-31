/* Pagina Panoramica (Home). Le parti comuni sono in comune.js. */
(function () {
'use strict';
const { GIORNO, $, V, t, scrivi, f, due, data, iso, hhmm, minuti, inizio, oggi, nomeGiorno, scelti, uno, tutti, kwp, pagina, leggi, ripeti, orariSole, mostraStato, leggiLive, rendimento, riga, vuoto, linee, colonne, avvia, alRidimensionamento, scelta } = UI;
const S = { giorno: null, prec: null, periodo: 'giorni', ultimi: null, storico: null, erroreEnergia: false, totale: 0 };

/* Dati di una giornata: punti [minuto, W], energia totale e funzione "energia fino al minuto m".
 * lista: risposte di programday o programyesterday; le serie dei diversi inverter si sommano */
function giornata(lista) {
  let serie = [], tot = 0, titolo = false;
  const g = Math.max(...lista.flatMap(j => ((j && j.data) || []).map(s => s.data && s.data.length ? inizio(s.data[0][0]) : 0)));
  if (!(g > 0)) return null;
  lista.forEach(j => {
    const buone = ((j && j.data) || []).filter(s => s.data && s.data.length > 1 && inizio(s.data[0][0]) === g).map(s => {
      const d = s.data.slice().sort((a, b) => a[0] - b[0]);
      // 123solar chiude la giornata in corso con punti finti a zero: il primo dista 1 ms
      const finto = d.findIndex((p, i) => i && p[0] - d[i - 1][0] === 1);
      return (finto > 0 ? d.slice(0, finto) : d).map(p => [minuti(p[0]), Math.max(0, p[1])]);
    });
    if (!buone.length) return;
    serie.push(...buone);
    // Il totale ufficiale (con il fattore di correzione) è nel titolo, es. "Oggi (2,1 kWh)"
    const x = /\(([\d.,' ]+) kWh\)/.exec(j.title || '');
    if (x) {
      const n = x[1].trim(), i = Math.max(n.lastIndexOf(','), n.lastIndexOf('.'));
      const v = i < 0 ? +n : +(n.slice(0, i).replace(/\D/g, '') + '.' + n.slice(i + 1));
      if (isFinite(v)) { tot += v; titolo = true; }
    }
  });
  if (!serie.length) return null;
  // Gli inverter non sono letti nello stesso minuto: ogni serie si interpola fra le sue letture
  const valore = (p, m) => {
    if (m < p[0][0] || m > p[p.length - 1][0]) return 0;
    const i = p.findIndex(q => q[0] >= m), b = p[i], a = p[i - 1];
    return !a || b[0] === m ? b[1] : a[1] + (b[1] - a[1]) * (m - a[0]) / (b[0] - a[0]);
  };
  const punti = serie.length === 1 ? serie[0] : [...new Set(serie.flatMap(p => p.map(q => q[0])))].sort((a, b) => a - b).map(m => [m, serie.reduce((s, p) => s + valore(p, m), 0)]);
  const fino = m => {
    let e = 0;
    for (let i = 1; i < punti.length; i++) {
      const a = punti[i - 1][0], b = punti[i][0];
      if (a >= m) break;
      e += punti[i][1] * (Math.min(b, m) - a) / 60000;
    }
    return e;
  };
  const somma = fino(1441); if (!titolo) tot = somma;
  const k = somma > 0.5 ? tot / somma : 1;
  return { g, punti, tot, fino: m => fino(m) * k, fine: punti[punti.length - 1][0] };
}

/* ---------- Valori ---------- */
function mostraLive() {
  const w = mostraStato(), L = V.live;
  if (!L) return;
  if (L.PMAXOTD > 0) { const d = S.giorno && S.giorno.g !== oggi() ? nomeGiorno(S.giorno.g) : null; scrivi('picco', f(L.PMAXOTD)); scrivi('ora-picco', d ? t('day_at', { d, h: L.PMAXOTDTIME }) : t('at', { h: L.PMAXOTDTIME })); }
  const attivo = w > 0, n = '–', righe = [];
  if (tutti) {
    scelti.forEach((x, i) => { const l = V.singoli[i]; righe.push(riga(x.name, w === null || l.KWHT === undefined ? n : f(l.G1P + l.G2P + l.G3P) + ' W')); });
  } else {
    uno.strings.forEach(s => righe.push(riga(t('string', { i: s.i }), attivo ? f(L['I' + s.i + 'V']) + ' V, ' + f(L['I' + s.i + 'P']) + ' W' : n)));
    if (uno.phases === 3) [1, 2, 3].forEach(i => righe.push(riga(t('phase', { i }), attivo ? f(L['G' + i + 'V']) + ' V, ' + f(L['G' + i + 'P']) + ' W' : n)));
    else righe.push(riga(t('grid'), attivo ? f(L.G1V) + ' V' + (L.FRQ ? ', ' + f(L.FRQ, 1) + ' Hz' : '') : n));
    if (!attivo || L.EFF) righe.push(riga(t('efficiency'), attivo ? rendimento(L) : n));
    if (!attivo || L.INVT) righe.push(riga(t('temperature'), attivo ? f(L.INVT) + ' °C' : n));
    if (V.stato && V.stato.PPEAK) righe.push(riga(t('peak_ever'), f(V.stato.PPEAK) + ' W'));
  }
  if (L.KWHT && L.completo !== false) S.totale = L.KWHT;
  if (S.totale) righe.push(riga(t('total_energy'), f(S.totale) + ' kWh'));
  $('inverter').replaceChildren(...righe);
}

function mostraGiornata() {
  const A = S.giorno, B = S.prec;
  if (!A) return;
  const nA = nomeGiorno(A.g), nB = B ? nomeGiorno(B.g) : '', eOggi = A.g === oggi();
  scrivi('et-energia', eOggi ? t('produced_today') : A.g === oggi() - GIORNO ? t('produced_yesterday') : t('produced_on', { d: nA }));
  scrivi('energia', f(A.tot, A.tot < 1 ? 2 : 1));
  scrivi('resa', f(A.tot / kwp(A.g), 2));
  scrivi('leg1', nA); scrivi('leg2', nB); $('leg2').parentNode.hidden = !B;
  if (B) {
    const finita = !eOggi || (V.sole && A.fine > V.sole[2] - 15), e = finita ? B.tot : B.fino(A.fine);
    const p = (!eOggi ? t('day_before') : finita ? nB : t('day_at', { d: nB, h: hhmm(A.fine) })) + ': ';
    scrivi('cfr-energia', p + f(e, e < 1 ? 2 : 1));
    scrivi('cfr-resa', p + f(e / kwp(B.g), 2));
  }
  if (V.sole) scrivi('sole', t('sun', { a: hhmm(V.sole[0]), b: hhmm(V.sole[2]) }));
  disegnaPotenza();
}

/* ---------- Grafici ---------- */
function disegnaPotenza() {
  const A = S.giorno, B = S.prec;
  if (!A) return;
  const g = [A, B].filter(Boolean);
  linee('g-potenza', [
    { nome: nomeGiorno(A.g), punti: A.punti, classe: 'oggi', area: true, punto: true },
    { nome: B ? nomeGiorno(B.g) : '', punti: B ? B.punti : [], classe: 'ieri' }
  ], {
    da: Math.floor(Math.min(...g.map(s => s.punti[0][0]), V.sole ? V.sole[0] : 1440) / 60) * 60,
    a: Math.ceil(Math.max(...g.map(s => s.fine), V.sole ? V.sole[2] : 0) / 60) * 60,
    passo: 60, tolleranza: 5, aria: t('aria_power')
  });
}

function barre() {
  const og = oggi();
  if (S.periodo === 'giorni') {
    if (!S.ultimi || !S.ultimi.length) return null;
    const m = new Map(S.ultimi), ts = [...m.keys()], fine = Math.max(...ts), b = [];
    for (let g = Math.max(Math.min(...ts), fine - 19 * GIORNO); g <= fine; g += GIORNO) b.push({ g, v: m.has(g) ? m.get(g) : null });
    return { b, giorni: true, mese: true };
  }
  if (!S.storico) return null;
  const serie = S.storico.drilldown.series, d = new Date(og);
  const cerca = id => { const s = serie.find(x => x.id === id); return s && s.data; };
  if (S.periodo === 'mese') {
    let y = d.getUTCFullYear(), m = d.getUTCMonth() + 1, v = cerca('m' + y + m);
    if (!v || !v.some(p => p[1] > 0)) { m--; if (!m) { m = 12; y--; } v = cerca('m' + y + m); }
    return v ? { b: v.filter(p => p[0] <= og).map(p => ({ g: p[0], v: p[1] })), giorni: true, nome: data(Date.UTC(y, m - 1, 1), { month: 'long', year: 'numeric' }) } : null;
  }
  let y = d.getUTCFullYear(), v = cerca('y' + y);
  if (!v || !v.some(p => p[1] > 0)) v = cerca('y' + --y);
  return v ? { b: v.filter(p => p[0] <= og).map(p => ({ g: p[0], v: p[1] })), nome: t('year_n', { y }) } : null;
}

function disegnaEnergia() {
  const D = barre();
  if (!D || !D.b.length) { scrivi('riepilogo', ' '); return vuoto('g-energia', S.erroreEnergia ? t('no_data_retry') : t('loading')); }
  // Il giorno (o il mese) in corso è incompleto: resta fuori dalla media
  const og = oggi(), d0 = new Date(og), incorso = g => D.giorni ? g === og : g === Date.UTC(d0.getUTCFullYear(), d0.getUTCMonth(), 1);
  const noti = D.b.filter(x => x.v !== null), tot = noti.reduce((s, x) => s + x.v, 0), chiusi = noti.filter(x => !incorso(x.g));
  const media = chiusi.length ? chiusi.reduce((s, x) => s + x.v, 0) / chiusi.length : 0;
  const dm = D.giorni ? 1 : 0;
  scrivi('riepilogo', (D.nome ? D.nome[0].toUpperCase() + D.nome.slice(1) + ': ' : '') + t(D.giorni ? 'total_avg_day' : 'total_avg_month', { t: f(tot, tot < 1000 ? 1 : 0) + ' kWh', a: f(media, dm) }));
  const largo = $('g-energia').clientWidth > 600, corto = { day: 'numeric', month: 'short' };
  colonne('g-energia', D.b.map(x => {
    const d = new Date(x.g);
    return {
      v: x.v, cima: x.v === null ? '' : f(x.v, dm), testo: x.v === null ? t('no_value') : f(x.v, 1) + ' kWh',
      nome: data(x.g, D.giorni ? { weekday: 'short', day: 'numeric', month: 'long' } : { month: 'long', year: 'numeric' }) + (incorso(x.g) ? ' (' + t('in_progress') + ')' : ''),
      sotto: data(x.g, !D.giorni ? { month: 'short' } : D.mese && largo ? corto : { day: 'numeric' }),
      righe: D.giorni && x.v ? [f(x.v / kwp(x.g), 2) + ' kWh/kWp'] : [],
      href: D.giorni ? pagina('detailed', '#' + iso(x.g)) : pagina('production', '#' + d.getUTCFullYear() + '-' + due(d.getUTCMonth() + 1))
    };
  }), { media, largo: D.giorni ? (D.mese && largo ? 50 : 24) : 32, aria: t('aria_energy'), toccoMostra: D.giorni });
}
/* ---------- Aggiornamento periodico ---------- */
async function aggiornaLive() { await leggiLive(); mostraLive(); }
async function aggiornaGiornata() {
  let a, b;
  try { [a, ...b] = await Promise.all([leggi('programday'), ...scelti.map(i => leggi('programyesterday', i.n))]); }
  catch (e) { if (!S.giorno) vuoto('g-potenza', t('no_data_retry')); throw e; }
  V.sole = orariSole(a) || V.sole;
  S.giorno = giornata([a]); S.prec = giornata(b);
  if (S.prec && S.giorno && S.prec.g >= S.giorno.g) S.prec = null;
  if (S.giorno) mostraGiornata(); else vuoto('g-potenza', t('no_records'));
  mostraLive();
}
/* programlastdays è di un solo inverter: [[giorno, kWh]] sommati */
function sommaGiorni(liste) {
  const m = new Map();
  liste.forEach(l => l.forEach(([g, k]) => m.set(g, (m.get(g) || 0) + k)));
  return [...m];
}
async function aggiornaEnergia() {
  try {
    if (S.periodo === 'giorni') S.ultimi = sommaGiorni(await Promise.all(scelti.map(i => leggi('programlastdays', i.n)))); else S.storico = await leggi('programproduction');
    S.erroreEnergia = false;
  } catch (e) { S.erroreEnergia = true; throw e; } finally { disegnaEnergia(); }
}

avvia();
scrivi('et-inverter', tutti ? t('inverters') : t('inverter') + ' ' + uno.name);
scelta('periodo', p => { S.periodo = p; disegnaEnergia(); aggiornaEnergia().catch(console.warn); });
alRidimensionamento(() => { disegnaPotenza(); disegnaEnergia(); });
ripeti(aggiornaLive, 4000);
ripeti(aggiornaGiornata, 60000);
ripeti(aggiornaEnergia, 600000);
})();
