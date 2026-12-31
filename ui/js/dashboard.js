/* Pagina Cruscotto: valori in tempo reale di stringhe, rete e inverter. */
(function () {
'use strict';
const { $, V, t, html, scrivi, f, due, hhmm, inizio, oggi, adesso, nomeGiorno, uno, leggi, leggiGiorno, ripeti, orariSole, mostraStato, leggiLive, rendimento, riga, vuoto, linee, avvia, alRidimensionamento, scelta } = UI;
const inFrase = g => g === t('today') || g === t('yesterday') ? g.toLowerCase() : g; // "Picco, oggi"
const STR = uno.strings, nome = s => t('string', { i: s.i });
const DURATA = 15; // minuti mostrati in "Dal vivo"
const S = { vista: 'giorno', g: null, storia: null, errore: false, vivo: STR.map(() => []), totale: 0 };

/* ---------- Riquadri delle stringhe ---------- */
$('stringhe').innerHTML = STR.map((s, i) => `<section class="stringa">
  <h2><i class="s${s.i}-c"></i><span id="s${i}-nome"></span></h2><p class="tenue" id="s${i}-desc"></p>
  <p class="num"><span id="s${i}-w">–</span> <small>W</small></p>
  <div class="barra"><i class="s${s.i}-c" id="s${i}-barra"></i></div>
  <p class="tenue" id="s${i}-pc">&nbsp;</p>
  <dl><div><dt>${html(t('voltage'))}</dt><dd id="s${i}-v">–</dd></div><div><dt>${html(t('current'))}</dt><dd id="s${i}-a">–</dd></div><div><dt id="s${i}-et">${html(t('max_on', { d: t('today').toLowerCase() }))}</dt><dd id="s${i}-max">–</dd></div><div><dt id="s${i}-eg">${html(t('energy_on', { d: t('today').toLowerCase() }))}</dt><dd id="s${i}-e">–</dd></div></dl>
</section>`).join('');
$('stringhe').style.setProperty('--n', STR.length); $('stringhe').hidden = !STR.length; $('nota-energia').hidden = STR.length < 2;
$('legenda').innerHTML = STR.map((s, i) => `<span><i class="s${s.i}"></i><b id="leg${i}"></b></span>`).join('');
STR.forEach((s, i) => {
  scrivi(`s${i}-nome`, nome(s)); scrivi(`leg${i}`, nome(s));
  scrivi(`s${i}-desc`, [s.about, s.kwp ? f(s.kwp, 1) + ' kWp' : ''].filter(Boolean).join(', '));
});

function mostraLive() {
  const w = mostraStato(), L = V.live;
  if (!L) return;
  const attivo = w > 0, n = '–';
  STR.forEach((s, i) => {
    const k = 'I' + s.i, p = w === null ? null : L[k + 'P'], pc = p === null || !s.kwp ? 0 : p / s.kwp / 10;
    scrivi(`s${i}-w`, p === null ? n : f(p));
    $(`s${i}-barra`).style.width = Math.min(100, Math.max(0, pc)) + '%';
    scrivi(`s${i}-pc`, p === null ? t('not_available') : s.kwp ? t('percent_own', { p: f(pc) }) : ' ');
    scrivi(`s${i}-v`, attivo ? f(L[k + 'V'], 1) + ' V' : n);
    scrivi(`s${i}-a`, attivo ? f(L[k + 'A'], 1) + ' A' : n);
  });

  // Con tre fasi in alto c'è quella con il valore più alto, e tutte nella tabella
  const fasi = uno.phases === 3 ? [1, 2, 3] : [1], alta1 = k => fasi.reduce((a, b) => L['G' + b + k] > L['G' + a + k] ? b : a), v = alta1('V'), a = alta1('A');
  scrivi('rete-v', attivo ? f(L['G' + v + 'V'], 1) : n); scrivi('rete-a', attivo ? f(L['G' + a + 'A'], 1) : n); scrivi('rete-hz', attivo && L.FRQ ? f(L.FRQ, 1) : n);
  const alta = attivo && uno.vmax > 0 && L['G' + v + 'V'] > uno.vmax, quale = x => fasi.length > 1 && attivo ? t('phase', { i: x }) + '. ' : '';
  scrivi('nota-v', quale(v) + (uno.vmax > 0 ? (alta ? '⚠ ' : '') + t(alta ? 'over_v' : 'warn_over_v', { v: f(uno.vmax) }) : ''));
  scrivi('nota-a', quale(a).replace(/\. $/, '') || ' ');
  $('nota-v').classList.toggle('allerta', alta);
  $('fasi').hidden = fasi.length < 2;
  if (fasi.length > 1) $('fasi-dati').replaceChildren(...fasi.map(i => riga(t('phase', { i }), attivo ? f(L['G' + i + 'P']) + ' W, ' + f(L['G' + i + 'V'], 1) + ' V, ' + f(L['G' + i + 'A'], 1) + ' A' : n)));

  const g = S.g === null || S.g === oggi() ? t('today') : nomeGiorno(S.g);
  if (L.KWHT) S.totale = L.KWHT;
  $('inverter').replaceChildren(...[
    (!attivo || L.EFF) && [t('efficiency'), attivo ? rendimento(L) : n],
    (!attivo || L.INVT) && [t('temp_inverter'), attivo ? f(L.INVT, 1) + ' °C' : n],
    (!attivo || L.BOOT) && [t('temp_booster'), attivo ? f(L.BOOT, 1) + ' °C' : n],
    L.SSR && [t('sensor'), f(L.SSR, 1)],
    [t('peak_on', { d: inFrase(g) }), L.PMAXOTD > 0 ? f(L.PMAXOTD) + ' W, ' + L.PMAXOTDTIME : n],
    V.stato && V.stato.PPEAK && [t('peak_ever'), f(V.stato.PPEAK) + ' W'],
    [t('total_energy'), S.totale ? f(S.totale) + ' kWh' : n]
  ].filter(Boolean).map(r => riga(...r)));

  // L'ultimo controllo resta valido anche di notte; manca solo se 123solar non fornisce letture recenti
  const controllo = L.KWHT !== undefined && (L.riso > 0 || L.ileak > 0);
  if (controllo) $('blocco-sicurezza').hidden = false; // molti inverter non danno queste misure
  if (controllo) $('sicurezza').replaceChildren(
    riga(t('insulation'), L.riso > 0 ? f(L.riso, 1) + ' MΩ' : n),
    riga(t('leakage'), f(L.ileak, 1) + ' mA'),
    riga(t('last_check'), L.awdate));

  const m = V.stato && V.stato.STATE ? String(V.stato.STATE).trim() : '';
  scrivi('messaggi', m || t('no_messages'));

  // Accumula i punti per la vista dal vivo
  if (w !== null && V.errori === 0) {
    const ora = adesso();
    S.vivo.forEach((v, i) => {
      if (v.length && ora < v[v.length - 1][0]) v.length = 0; // passata la mezzanotte
      v.push([ora, Math.max(0, L['I' + STR[i].i + 'P'])]);
      while (v[0][0] < ora - DURATA) v.shift();
    });
  }
  if (S.vista === 'vivo') disegna();
}

/* ---------- Grafico ---------- */
function disegna() {
  const vivo = S.vista === 'vivo', punti = vivo ? S.vivo : S.storia;
  scrivi('nota-grafico', vivo ? t('live_note', { n: DURATA }) : S.g === null ? ' ' : t('day_note', { d: nomeGiorno(S.g) }));
  if (!punti || !punti.length || !punti.some(p => p.length)) return vuoto('g-stringhe', vivo ? t('waiting_first') : S.errore ? t('no_data_retry') : S.storia ? t('no_records') : t('loading'));
  const serie = punti.map((p, i) => ({ nome: nome(STR[i]), punti: p, classe: 's' + STR[i].i, punto: true }));
  const primo = Math.min(...punti.filter(p => p.length).map(p => p[0][0])), fine = Math.max(...punti.filter(p => p.length).map(p => p[p.length - 1][0]));
  linee('g-stringhe', serie, vivo
    ? { da: Math.min(primo, fine - 2), a: fine, passo: fine - primo > 5 ? 3 : 1, tolleranza: .2, ora: m => hhmm(m) + ':' + due(Math.floor(m * 60 % 60)), aria: t('aria_strings') }
    : { da: Math.floor(Math.min(primo, V.sole ? V.sole[0] : 1440) / 60) * 60, a: Math.ceil(Math.max(fine, V.sole ? V.sole[2] : 0) / 60) * 60, passo: 60, tolleranza: 5, aria: t('aria_strings') });
}

/* ---------- Aggiornamento periodico ---------- */
async function aggiornaLive() { await leggiLive(); mostraLive(); }
async function aggiornaStoria() {
  try {
    const d = await leggi('programday');
    V.sole = orariSole(d) || V.sole;
    const p = d.data && d.data[0] && d.data[0].data;
    if (!p || !p.length) return vuoto('g-stringhe', t('no_records'));
    S.g = inizio(p[0][0]);
    const j = await leggiGiorno(S.g);
    S.storia = STR.map(s => ((j && j.P['I' + s.i + 'P']) || []).map(x => [x[0], Math.max(0, x[1])]));
    S.errore = false;
    STR.forEach((s, i) => {
      const e = j && j.stringhe && j.stringhe[s.i - 1];
      scrivi(`s${i}-eg`, t('energy_on', { d: inFrase(nomeGiorno(S.g)) }));
      scrivi(`s${i}-e`, e === null || e === undefined ? '–' : f(e, e < 10 ? 2 : 1) + ' kWh');
    });
    S.storia.forEach((q, i) => {
      if (!q.length) return;
      const m = q.reduce((a, b) => b[1] > a[1] ? b : a);
      scrivi(`s${i}-et`, t('max_on', { d: inFrase(nomeGiorno(S.g)) }));
      scrivi(`s${i}-max`, f(m[1]) + ' W, ' + hhmm(m[0]));
    });
  } catch (e) { S.errore = true; throw e; } finally { if (S.vista === 'giorno') disegna(); mostraStato(); }
}

avvia();
scrivi('nome-inverter', uno.name);
scelta('vista', v => { S.vista = v; disegna(); });
alRidimensionamento(disegna);
ripeti(aggiornaLive, 2000);
ripeti(aggiornaStoria, 120000);
})();
