/* Pagina Oggi: valori istantanei, stringhe, rete e inverter, ultimi giorni. Le parti comuni sono in common.js. */
(function () {
'use strict';
const { GIORNO, $, V, t, html, scrivi, f, due, data, hhmm, minuti, inizio, oggi, adesso, nomeGiorno, scelti, uno, tutti, kwp, pagina, giorno, leggi, leggiGiorno, ripeti, orariSole, mostraStato, leggiLive, rendimento, riga, vuoto, linee, colonne, avvia, alRidimensionamento, scelta } = UI;
const inFrase = g => g === t('today') || g === t('yesterday') ? g.toLowerCase() : g; // "Massimo, oggi"
const STR = tutti ? [] : uno.strings, nome = s => t('string', { i: s.i });
const DURATA = 15; // minuti mostrati in "Dal vivo"
const S = { giorno: null, prec: null, periodo: 'giorni', ultimi: null, storico: null, erroreEnergia: false, vista: 'impianto', storia: null, lettaStoria: 0, erroreStoria: false, vivo: STR.map(() => []) };

/* ---------- Riquadri delle stringhe ---------- */
$('stringhe').innerHTML = STR.map((s, i) => `<section class="stringa">
  <h2><i class="s${s.i}-c"></i><span id="s${i}-nome"></span></h2><p class="tenue" id="s${i}-desc"></p>
  <p class="num"><span id="s${i}-w">–</span> <small>W</small></p>
  <div class="barra"><i class="s${s.i}-c" id="s${i}-barra"></i></div>
  <p class="tenue" id="s${i}-pc">&nbsp;</p>
  <dl><div><dt>${html(t('voltage'))}</dt><dd id="s${i}-v">–</dd></div><div><dt>${html(t('current'))}</dt><dd id="s${i}-a">–</dd></div><div><dt id="s${i}-et">${html(t('max_on', { d: t('today').toLowerCase() }))}</dt><dd id="s${i}-max">–</dd></div><div title="${html(t('strings_calc'))}"><dt id="s${i}-eg">${html(t('energy_on', { d: t('today').toLowerCase() }))}</dt><dd id="s${i}-e">–</dd></div></dl>
</section>`).join('');
$('stringhe').style.setProperty('--n', STR.length); $('stringhe').hidden = $('viste').hidden = !STR.length;
STR.forEach((s, i) => {
  scrivi(`s${i}-nome`, nome(s));
  scrivi(`s${i}-desc`, [s.about, s.kwp ? f(s.kwp, 1) + ' kWp' : ''].filter(Boolean).join(', '));
});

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
  const attivo = w > 0, n = '–';
  if (tutti) return $('inverter').replaceChildren(...scelti.map((x, i) => { const l = V.singoli[i]; return riga(x.name, w === null || l.KWHT === undefined ? n : f(l.G1P + l.G2P + l.G3P) + ' W'); }));
  STR.forEach((s, i) => {
    const k = 'I' + s.i, p = w === null ? null : L[k + 'P'], pc = p === null || !s.kwp ? 0 : p / s.kwp / 10;
    scrivi(`s${i}-w`, p === null ? n : f(p));
    $(`s${i}-barra`).style.width = Math.min(100, Math.max(0, pc)) + '%';
    scrivi(`s${i}-pc`, p === null ? t('not_available') : s.kwp ? t('percent_own', { p: f(pc) }) : ' ');
    scrivi(`s${i}-v`, attivo ? f(L[k + 'V'], 1) + ' V' : n);
    scrivi(`s${i}-a`, attivo ? f(L[k + 'A'], 1) + ' A' : n);
  });

  // Con tre fasi ogni fase ha la sua riga nella tabella sotto
  const tre = uno.phases === 3, fasi = tre ? [1, 2, 3] : [1], oltre = i => attivo && uno.vmax > 0 && L['G' + i + 'V'] > uno.vmax, alta = fasi.some(oltre);
  $('nota-v').hidden = !(uno.vmax > 0);
  if (uno.vmax > 0) scrivi('nota-v', (alta ? '⚠ ' + t('grid_voltage') + ': ' : '') + t(alta ? 'over_v' : 'warn_over_v', { v: f(uno.vmax) }));
  $('nota-v').classList.toggle('allerta', alta);
  $('fasi').hidden = !tre;
  if (tre) $('fasi-dati').replaceChildren(...fasi.map(i => riga(t('phase', { i }), attivo ? (oltre(i) ? '⚠ ' : '') + f(L['G' + i + 'P']) + ' W, ' + f(L['G' + i + 'V'], 1) + ' V, ' + f(L['G' + i + 'A'], 1) + ' A' : n)));
  // L'ultimo controllo resta valido anche di notte; molti inverter non danno queste misure
  const controllo = L.KWHT !== undefined && (L.riso > 0 || L.ileak > 0);
  if (controllo) S.controllo = [L.riso > 0 && [t('insulation'), f(L.riso, 1) + ' MΩ'], [t('leakage'), f(L.ileak, 1) + ' mA'], [t('last_check'), L.awdate]];
  $('inverter').replaceChildren(...[
    !tre && [t('grid_voltage'), attivo ? (alta ? '⚠ ' : '') + f(L.G1V, 1) + ' V' : n],
    !tre && [t('current'), attivo ? f(L.G1A, 1) + ' A' : n],
    (!attivo || L.FRQ) && [t('frequency'), attivo ? f(L.FRQ, 1) + ' Hz' : n],
    (!attivo || L.EFF) && [t('efficiency'), attivo ? rendimento(L) : n],
    (!attivo || L.INVT) && [t('temp_inverter'), attivo ? f(L.INVT, 1) + ' °C' : n],
    attivo && L.BOOT && [t('temp_booster'), f(L.BOOT, 1) + ' °C'],
    L.SSR && [t('sensor'), f(L.SSR, 1)],
    ...(S.controllo || []),
    V.stato && V.stato.PPEAK && [t('peak_ever'), f(V.stato.PPEAK) + ' W']
  ].filter(Boolean).map(r => riga(...r)));
  const m = V.stato && V.stato.STATE ? String(V.stato.STATE).trim() : '';
  $('blocco-messaggi').hidden = false; scrivi('messaggi', m || t('no_messages'));

  // Accumula i punti per la vista dal vivo
  if (w !== null && V.errori === 0) {
    const ora = adesso();
    S.vivo.forEach((v, i) => {
      if (v.length && ora < v[v.length - 1][0]) v.length = 0; // passata la mezzanotte
      v.push([ora, Math.max(0, L['I' + STR[i].i + 'P'])]);
      while (v[0][0] < ora - DURATA) v.shift();
    });
  }
  if (S.vista === 'vivo') disegnaPotenza();
}

function mostraGiornata() {
  const A = S.giorno, B = S.prec;
  if (!A) return;
  const nA = nomeGiorno(A.g), nB = B ? nomeGiorno(B.g) : '', eOggi = A.g === oggi();
  scrivi('et-energia', eOggi ? t('produced_today') : A.g === oggi() - GIORNO ? t('produced_yesterday') : t('produced_on', { d: nA }));
  scrivi('energia', f(A.tot, A.tot < 1 ? 2 : 1));
  scrivi('resa', f(A.tot / kwp(A.g), 2));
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
const legenda = voci => { const h = voci.map(([c, x]) => `<span><i class="${c}"></i><b>${html(x)}</b></span>`).join(''); if ($('legenda').dataset.h !== h) { $('legenda').innerHTML = h; $('legenda').dataset.h = h; } };
function disegnaPotenza() {
  if (S.vista !== 'impianto') return disegnaStringhe();
  const A = S.giorno, B = S.prec;
  if (!A) return vuoto('g-potenza', S.vuoto || t('loading'));
  legenda([['l1', nomeGiorno(A.g)], ...(B ? [['l2', nomeGiorno(B.g)]] : [])]);
  scrivi('nota-grafico', t('power_avg'));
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
function disegnaStringhe() {
  const vivo = S.vista === 'vivo', punti = vivo ? S.vivo : S.storia;
  legenda(STR.map(s => ['s' + s.i, nome(s)]));
  scrivi('nota-grafico', vivo ? t('live_note', { n: DURATA }) : S.giorno ? t('day_note', { d: nomeGiorno(S.giorno.g) }) : ' ');
  if (!punti || !punti.some(p => p.length)) return vuoto('g-potenza', vivo ? t('waiting_first') : S.erroreStoria ? t('no_data_retry') : S.vuoto || (S.storia ? t('no_records') : t('loading')));
  const serie = punti.map((p, i) => ({ nome: nome(STR[i]), punti: p, classe: 's' + STR[i].i, punto: true })), pieni = punti.filter(p => p.length);
  const primo = Math.min(...pieni.map(p => p[0][0])), fine = Math.max(...pieni.map(p => p[p.length - 1][0]));
  linee('g-potenza', serie, vivo
    ? { da: Math.min(primo, fine - 2), a: fine, passo: fine - primo > 5 ? 3 : 1, tolleranza: .2, ora: m => hhmm(m) + ':' + due(Math.floor(m * 60 % 60)), aria: t('aria_strings') }
    : { da: Math.floor(Math.min(primo, V.sole ? V.sole[0] : 1440) / 60) * 60, a: Math.ceil(Math.max(fine, V.sole ? V.sole[2] : 0) / 60) * 60, passo: 60, tolleranza: 5, aria: t('aria_strings') });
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
      href: D.giorni ? giorno(x.g) : pagina('production', '#' + d.getUTCFullYear() + '-' + due(d.getUTCMonth() + 1))
    };
  }), { media, largo: D.giorni ? (D.mese && largo ? 50 : 24) : 32, aria: t('aria_energy'), toccoMostra: D.giorni });
}
/* ---------- Aggiornamento periodico ---------- */
async function aggiornaLive() { await leggiLive(); mostraLive(); }
async function aggiornaGiornata() {
  let a, b;
  try { [a, ...b] = await Promise.all([leggi('programday'), ...scelti.map(i => leggi('programyesterday', i.n))]); }
  catch (e) { if (!S.giorno) { S.vuoto = t('no_data_retry'); disegnaPotenza(); } throw e; }
  V.sole = orariSole(a) || V.sole;
  S.giorno = giornata([a]); S.prec = giornata(b); S.vuoto = S.giorno ? '' : t('no_records');
  if (S.prec && S.giorno && S.prec.g >= S.giorno.g) S.prec = null;
  if (S.giorno) mostraGiornata(); else disegnaPotenza();
  mostraLive();
  if (S.giorno && STR.length && Date.now() - S.lettaStoria > 110000) await aggiornaStoria(S.giorno.g);
}
/* Potenza di ogni stringa nella giornata, con il massimo e l'energia */
async function aggiornaStoria(g) {
  try {
    const j = await leggiGiorno(g), d = inFrase(nomeGiorno(g));
    S.storia = STR.map(s => ((j && j.P['I' + s.i + 'P']) || []).map(x => [x[0], Math.max(0, x[1])]));
    S.lettaStoria = Date.now(); S.erroreStoria = false;
    STR.forEach((s, i) => {
      const e = j && j.stringhe && j.stringhe[s.i - 1], q = S.storia[i];
      scrivi(`s${i}-eg`, t('energy_on', { d }));
      scrivi(`s${i}-e`, e === null || e === undefined ? '–' : f(e, e < 10 ? 2 : 1) + ' kWh');
      if (!q.length) return;
      const m = q.reduce((a, b) => b[1] > a[1] ? b : a);
      scrivi(`s${i}-et`, t('max_on', { d }));
      scrivi(`s${i}-max`, f(m[1]) + ' W, ' + hhmm(m[0]));
    });
  } catch (e) { S.erroreStoria = !S.storia; throw e; } finally { if (S.vista === 'stringhe') disegnaPotenza(); }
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
if (tutti) scrivi('et-inverter', t('inverters'));
scelta('vista', v => { S.vista = v; disegnaPotenza(); });
scelta('periodo', p => { S.periodo = p; disegnaEnergia(); aggiornaEnergia().catch(console.warn); });
alRidimensionamento(() => { disegnaPotenza(); disegnaEnergia(); });
ripeti(aggiornaLive, 3000);
ripeti(aggiornaGiornata, 60000);
ripeti(aggiornaEnergia, 600000);
})();
