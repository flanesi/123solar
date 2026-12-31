/* Pagina Ricerca dati: tutte le misure registrate in un giorno.
 * Il giorno si scarica intero, quindi cambiare grandezza non richiede altre letture.
 * Il giorno mostrato sta nell'indirizzo (#2026-08-10). */
(function () {
'use strict';
const { GIORNO, $, t, html, scrivi, f, data, iso, hhmm, inizio, oggi, uno, kwp, leggi, leggiGiorno, tabellaStringhe, ripeti, tela, monta, fumetto, avvia, alRidimensionamento } = UI;
const BUCO = 30; // minuti senza letture oltre i quali la linea si interrompe
const MEMORIA = '123solar-measures', INIZIALE = ['media', 'energia'];
const ampliamento = Date.parse(uno.history[uno.history.length - 1].from);

/* Ogni unità di misura ha il suo grafico. zero: la scala parte da zero */
const UNITA = {
  W: { nome: t('power'), dec: 0, zero: true }, kWh: { nome: t('energy'), dec: 1, zero: true },
  'W/kWp': { nome: t('power_kwp'), dec: 0, zero: true }, V: { nome: t('voltage'), dec: 1 },
  A: { nome: t('current'), dec: 2, zero: true }, Hz: { nome: t('frequency'), dec: 2 }, '%': { nome: t('efficiency'), dec: 1 }, '°C': { nome: t('temperature'), dec: 1 }, 'W/m²': { nome: t('sensor'), dec: 0, zero: true }
};
/* chiave, gruppo, voce nella scelta, nome nel grafico, unità, stile della linea, colonna registrata da 123solar.
 * Le stringhe sono sempre quattro: si mostrano solo le misure presenti nel giorno scelto */
const fasi = uno.phases === 3 ? [1, 2, 3] : [1], str = i => t('string', { i }), fase = i => fasi.length > 1 ? t('phase', { i }) : t('grid');
const G = [
  ['media', t('plant'), t('power_avg'), t('power_avg'), 'W', 'imp'],
  ['energia', t('plant'), t('energy'), t('energy'), 'kWh', 'imp'],
  ['perf', t('plant'), t('power_kwp'), t('plant'), 'W/kWp', 'imp'],
  ...[1, 2, 3, 4].flatMap(i => [['P', 'power', 'W'], ['V', 'voltage', 'V'], ['A', 'current', 'A'], ['K', 'power_kwp', 'W/kWp']].map(x => ['I' + i + x[0], str(i), t(x[1]), str(i), x[2], 's' + i])),
  ...fasi.flatMap(i => [['P', 'power', 'W'], ['V', 'voltage', 'V'], ['A', 'current', 'A']].map(x => ['G' + i + x[0], fase(i), t(x[1]), fase(i), x[2], 'rt' + i])),
  ['FRQ', t('grid'), t('frequency'), t('grid'), 'Hz', 'rt1'],
  ['EFF', t('inverter'), t('efficiency'), t('efficiency'), '%', 'imp'], ['INVT', t('inverter'), t('temp_inverter'), t('inverter'), '°C', 'imp'], ['BOOT', t('inverter'), t('temp_booster'), t('booster'), '°C', 'rt1'],
  ['SR', t('inverter'), t('sensor'), t('sensor'), 'W/m²', 'imp']
].map(([id, gruppo, voce, nome, u, stile]) => ({ id, gruppo, voce, nome, u, stile }));

const S = { g: null, primo: null, dati: null, stato: 'attesa', scelte: new Set(INIZIALE), giro: 0, pannelli: [] };
try { const m = JSON.parse(localStorage.getItem(MEMORIA)); if (Array.isArray(m)) S.scelte = new Set(m.filter(x => G.some(y => y.id === x))); } catch (e) { /* memoria non disponibile */ }

/* ---------- Lettura ---------- */
function prepara(j, g) {
  if (!j) return null;
  const D = { ...j.P, media: j.media, energia: j.energia, tot: j.tot, stringhe: j.stringhe, n: j.n, da: j.da, a: j.a };
  D.EFF = (D.EFF || []).filter(p => p[1] > 0 && p[1] <= 100); // a bassa potenza l'inverter può indicare valori impossibili
  D.perf = D.media.map(p => [p[0], p[1] / kwp(g)]);
  uno.strings.forEach(s => { if (s.kwp && g >= ampliamento) D['I' + s.i + 'K'] = (D['I' + s.i + 'P'] || []).map(p => [p[0], p[1] / s.kwp]); });
  // Potenza in uscita: somma delle fasi, letta agli stessi istanti
  const p = fasi.map(i => D['G' + i + 'P']).filter(Boolean);
  D.uscita = p.length ? p[0].map(([m], k) => [m, p.reduce((s, q) => s + (q[k] ? q[k][1] : 0), 0)]) : D.media;
  D.istanti = (D.uscita.length ? D.uscita : D.energia).map(x => x[0]);
  return D;
}
const ha = (D, x) => D && D[x.id] && D[x.id].length > 0;

async function carica(g) {
  const giro = ++S.giro;
  if (g !== S.g) { S.g = g; S.dati = null; S.stato = 'attesa'; }
  mostra();
  try {
    const j = await leggiGiorno(g);
    if (giro !== S.giro) return; // nel frattempo è stato scelto un altro giorno
    S.dati = prepara(j, g); S.stato = S.dati ? 'ok' : 'vuoto';
  } catch (e) {
    if (giro !== S.giro) return;
    if (!S.dati) S.stato = 'errore';
    mostra(); throw e;
  }
  mostra();
}

/* ---------- Riepilogo ---------- */
function mostra() {
  const D = S.dati, og = oggi(), n = '–';
  $('data').value = iso(S.g);
  $('data').max = iso(og); if (S.primo !== null) $('data').min = iso(S.primo);
  $('prima').disabled = S.primo !== null && S.g <= S.primo; $('dopo').disabled = S.g >= og;
  $('oggi').setAttribute('aria-pressed', S.g === og);
  const nome = data(S.g, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
  scrivi('quale', nome[0].toUpperCase() + nome.slice(1));
  scrivi('su', t('on_kwp', { k: f(kwp(S.g), 1) }));
  scrivi('energia', D ? f(D.tot, D.tot < 10 ? 2 : 1) : n); scrivi('resa', D ? f(D.tot / kwp(S.g), 2) : n);
  const m = D && D.uscita.length ? D.uscita.reduce((a, b) => b[1] > a[1] ? b : a) : null;
  scrivi('massimo', m ? f(m[1]) : n); scrivi('ora-massimo', m && m[1] > 0 ? t('at', { h: hhmm(m[0]) }) : ' ');
  scrivi('letture', D ? f(D.n) : n); scrivi('orario', D ? t('from_to', { a: hhmm(D.da), b: hhmm(D.a) }) : ' ');
  $('blocco-stringhe').hidden = !D || !D.stringhe || uno.strings.length < 2 || S.g < ampliamento; // prima le stringhe erano altre
  if (!$('blocco-stringhe').hidden) tabellaStringhe('stringhe', D.stringhe, true);
  // Le misure assenti in questo giorno non si propongono
  G.forEach(x => { $('c-' + x.id).closest('label').hidden = !!D && !ha(D, x); });
  document.querySelectorAll('#gruppi fieldset').forEach(e => { e.hidden = !e.querySelector('label:not([hidden])'); });
  // La potenza delle singole stringhe è nota solo dalla configurazione attuale
  scrivi('nota-stringhe', S.g < ampliamento ? t('strings_note', { d: data(ampliamento, { day: 'numeric', month: 'long', year: 'numeric' }) }) : '');
  disegna();
}

/* ---------- Grafici ---------- */
function intervallo(min, max, zero, n) {
  if (zero) min = Math.min(0, min);
  if (max - min < 1e-9) { max += zero ? 1 : .5; if (!zero) min -= .5; }
  const g = (max - min) / n, b = 10 ** Math.floor(Math.log10(g)), passo = [1, 2, 5, 10].map(x => x * b).find(x => x >= g - 1e-12);
  return { passo, da: Math.floor(min / passo + 1e-9) * passo, a: Math.ceil(max / passo - 1e-9) * passo, dec: Math.min(2, Math.max(0, -Math.floor(Math.log10(passo) + 1e-9))) };
}
const vicino = (p, m) => p.reduce((x, y) => Math.abs(y[0] - m) < Math.abs(x[0] - m) ? y : x);

function disegna() {
  const D = S.dati, attive = G.filter(x => S.scelte.has(x.id) && ha(D, x)), unita = Object.keys(UNITA).filter(u => attive.some(x => x.u === u));
  const testo = { attesa: t('loading'), vuoto: t('no_records_day'), errore: t('no_data_retry'), ok: unita.length ? '' : t('pick_measure') }[S.stato];
  scrivi('messaggio', testo); $('messaggio').hidden = !testo;
  scrivi('quante', '(' + t('n_chosen', { n: D ? attive.length : S.scelte.size }) + ')');
  $('sintesi').hidden = !unita.length;
  const P = $('pannelli'), firma = unita.join();
  if (P.dataset.unita !== firma) { // ricrea i riquadri solo se cambiano le unità
    P.dataset.unita = firma;
    P.innerHTML = unita.map((u, i) => `<section class="pannello"><div class="titolo"><h2>${html(UNITA[u].nome)} (${u})</h2><p class="legenda" id="l-${i}"></p></div><div class="grafico" id="g-${i}"></div></section>`).join('');
  }
  S.pannelli = [];
  if (!unita.length) return;
  const da = Math.floor(D.da / 60) * 60, a = Math.max(da + 60, Math.ceil(D.a / 60) * 60);
  unita.forEach((u, i) => pannello(i, u, attive.filter(x => x.u === u), da, a));

  $('righe').replaceChildren(...attive.map(x => {
    const p = D[x.id], d = UNITA[x.u].dec, mn = p.reduce((q, r) => r[1] < q[1] ? r : q), mx = p.reduce((q, r) => r[1] > q[1] ? r : q);
    const tr = document.createElement('tr'), th = document.createElement('th'); th.scope = 'row';
    th.textContent = /^[IG]\d/.test(x.id) ? x.gruppo + ', ' + x.voce[0].toLowerCase() + x.voce.slice(1) : x.voce;
    const cella = (v, o) => { const td = document.createElement('td'); td.textContent = v; if (o) { const s = document.createElement('small'); s.textContent = o; td.append(' ', s); } return td; };
    tr.append(th, cella(f(mn[1], d) + ' ' + x.u, hhmm(mn[0])), cella(f(mx[1], d) + ' ' + x.u, hhmm(mx[0])), cella(x.id === 'energia' ? '–' : f(p.reduce((s, q) => s + q[1], 0) / p.length, d) + ' ' + x.u));
    return tr;
  }));
}

function pannello(i, u, serie, da, a) {
  const tl = tela('g-' + i), U = UNITA[u], D = S.dati;
  $('l-' + i).innerHTML = serie.map(x => `<span><i class="${x.stile}"></i>${html(x.nome)} <b></b></span>`).join('');
  if (!tl.w) return;
  const v = serie.flatMap(x => D[x.id].map(p => p[1])), I = intervallo(Math.min(...v), Math.max(...v), U.zero, 5);
  const L = 48, R = 14, T = 10, B = 24, X = m => L + (m - da) / (a - da) * (tl.w - L - R), Y = n => T + (I.a - n) / (I.a - I.da) * (tl.h - T - B);
  let s = '';
  for (let k = 0, n = I.da; n <= I.a + I.passo / 9; n = I.da + ++k * I.passo) s += `<line class="${k ? 'gr' : 'base'}" x1="${L}" x2="${tl.w - R}" y1="${Y(n)}" y2="${Y(n)}"/><text x="${L - 8}" y="${Y(n) + 4}" text-anchor="end">${f(n, I.dec)}</text>`;
  const ogni = Math.max(1, Math.ceil((a - da) / 60 / ((tl.w - L - R) / 62))) * 60;
  for (let m = Math.ceil(da / ogni) * ogni; m <= a; m += ogni) s += `<text x="${X(m)}" y="${tl.h - 5}" text-anchor="${X(m) > tl.w - 20 ? 'end' : 'middle'}">${hhmm(m)}</text>`;
  [...serie].reverse().forEach(x => {
    const p = D[x.id];
    s += `<path class="${x.stile}" d="${p.map((q, k) => (k && q[0] - p[k - 1][0] <= BUCO ? 'L' : 'M') + X(q[0]).toFixed(1) + ',' + Y(q[1]).toFixed(1)).join('')}"/>`;
  });
  s += `<line class="mirino" y1="${T}" y2="${tl.h - B}"/>`;
  const svg = monta(tl, s, t('aria_day', { u: U.nome }));
  svg.setAttribute('tabindex', '0');
  const mir = svg.querySelector('.mirino'), val = [...$('l-' + i).querySelectorAll('b')];
  const io = {
    // m: minuto da evidenziare, null per togliere. qui: il puntatore è su questo grafico
    segna(m, qui) {
      const pt = serie.map(x => { if (m === null) return null; const p = vicino(D[x.id], m); return Math.abs(p[0] - m) < 3 ? p : null; });
      val.forEach((e, k) => { e.textContent = pt[k] ? f(pt[k][1], U.dec) + ' ' + u : ''; });
      mir.style.visibility = m === null ? 'hidden' : 'visible'; tl.fum.style.visibility = 'hidden';
      if (m === null) return;
      mir.setAttribute('x1', X(m)); mir.setAttribute('x2', X(m));
      const su = pt.filter(Boolean).map(p => p[1]);
      if (qui) fumetto(tl, X(m), su.length ? Y(Math.max(...su)) : tl.h / 2, [hhmm(m), ...serie.map((x, k) => pt[k] && x.nome + ': ' + f(pt[k][1], U.dec) + ' ' + u).filter(Boolean)]);
    }
  };
  S.pannelli.push(io);
  const tutti = m => { S.segno = m; S.pannelli.forEach(p => p.segna(m, p === io)); };
  const muovi = e => {
    const m = da + (e.clientX - svg.getBoundingClientRect().left - L) / (tl.w - L - R) * (a - da), p = D.istanti.reduce((x, y) => Math.abs(y - m) < Math.abs(x - m) ? y : x);
    tutti(Math.abs(p - m) <= BUCO ? p : null);
  };
  svg.onpointermove = muovi; svg.onpointerdown = muovi; svg.onpointerleave = () => tutti(null); svg.onblur = () => tutti(null);
  svg.onkeydown = e => {
    const d = { ArrowLeft: -1, ArrowRight: 1 }[e.key]; if (!d) return;
    e.preventDefault();
    const k = S.segno === null || S.segno === undefined ? (d > 0 ? -1 : D.istanti.length) : D.istanti.indexOf(S.segno);
    tutti(D.istanti[Math.min(D.istanti.length - 1, Math.max(0, k + d))]);
  };
}

/* ---------- Scelta delle grandezze ---------- */
$('gruppi').innerHTML = [...new Set(G.map(x => x.gruppo))].map(g => `<fieldset><legend>${html(g)}</legend>${G.filter(x => x.gruppo === g).map(x => `<label><input type="checkbox" id="c-${x.id}" value="${x.id}"> ${html(x.voce)}</label>`).join('')}</fieldset>`).join('');
const caselle = () => G.forEach(x => { $('c-' + x.id).checked = S.scelte.has(x.id); });
const ricorda = () => { try { localStorage.setItem(MEMORIA, JSON.stringify([...S.scelte])); } catch (e) { /* memoria non disponibile */ } };
$('gruppi').addEventListener('change', e => { S.scelte[e.target.checked ? 'add' : 'delete'](e.target.value); ricorda(); disegna(); });
$('iniziale').onclick = () => { S.scelte = new Set(INIZIALE); caselle(); ricorda(); disegna(); };

/* ---------- Giorno ---------- */
function dallIndirizzo() {
  const m = /^#(\d{4}-\d{2}-\d{2})$/.exec(location.hash), g = m ? Date.parse(m[1]) : NaN;
  return g && iso(g) === m[1] && g <= oggi() ? g : null;
}
const vai = g => { location.hash = '#' + iso(g); };
$('prima').onclick = () => vai(S.g - GIORNO);
$('dopo').onclick = () => vai(S.g + GIORNO);
$('oggi').onclick = () => vai(oggi());
$('data').addEventListener('change', e => { const g = Date.parse(e.target.value); if (g && g <= oggi() && g >= (S.primo || 0)) vai(g); else if (S.g !== null) e.target.value = iso(S.g); });
addEventListener('hashchange', () => { const g = dallIndirizzo(); if (g !== null && g !== S.g) carica(g).catch(console.warn); });

async function aggiorna() {
  if (S.g === null) {
    let g = dallIndirizzo();
    if (g === null) { // ultimo giorno registrato: prima dell'alba è ieri
      try { g = inizio((await leggi('programday', uno.n)).data[0].data[0][0]); } catch (e) { g = oggi(); }
      if (S.g !== null) return;
    }
    return carica(g);
  }
  if (S.g === oggi() || S.stato === 'errore') return carica(S.g);
}
async function primoGiorno() {
  if (S.primo !== null) return;
  const j = await leggi('programproduction', uno.n), gg = j.drilldown.series.filter(s => /^m\d/.test(s.id)).flatMap(s => s.data).filter(d => +d[1] > 0).map(d => d[0]);
  if (gg.length) { S.primo = gg.reduce((a, b) => Math.min(a, b)); if (S.g !== null) { $('data').min = iso(S.primo); $('prima').disabled = S.g <= S.primo; } }
}

avvia();
$('grandezze').open = matchMedia('(min-width: 861px)').matches;
caselle();
alRidimensionamento(() => { if (S.dati) disegna(); });
ripeti(aggiorna, 60000);
ripeti(primoGiorno, 3600000);
})();
