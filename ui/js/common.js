/* Parti comuni a tutte le pagine: menu, lettura dei dati, stato, grafici a linee.
 * Configurazione e testi arrivano dal server in window.SOLAR (ui/head.php).
 * Nessuna libreria esterna.
 *
 * Nota sulle date: nei grafici 123solar fornisce l'ora locale "come se fosse UTC",
 * quindi qui quei valori si leggono sempre con i metodi getUTC*. */
window.UI = (function () {
'use strict';
const C = window.SOLAR, GIORNO = 86400000;
const $ = id => document.getElementById(id);
const scrivi = (id, t) => { const e = $(id); if (e.textContent !== t) e.textContent = t; };
/* Testi: t('chiave', {nome: valore}). Con {n} il testo può avere due forme, [singolare, plurale] */
const PLURALE = new Intl.PluralRules(C.txt.locale); // singolare, (pochi), plurale
const t = (k, o = {}) => {
  let x = C.txt[k];
  if (Array.isArray(x)) x = x[{ one: 0, few: x.length - 2 }[PLURALE.select(o.n)] ?? x.length - 1];
  if (o.n !== undefined) o = { ...o, n: f(o.n) };
  return x.replace(/\{(\w+)\}/g, (m, c) => c in o ? o[c] : m);
};
const html = s => String(s).replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
const LINGUA = C.txt.locale;
/* Numeri con i separatori scelti in 123solar */
const f = (n, d = 0) => {
  const [i, x] = Math.abs(n).toFixed(d).split('.');
  return (n < 0 && +n.toFixed(d) !== 0 ? '-' : '') + i.replace(/\B(?=(\d{3})+$)/g, C.thousands) + (x ? C.decimal + x : '');
};
const due = n => String(n).padStart(2, '0');
const data = (t, o) => new Intl.DateTimeFormat(LINGUA, { timeZone: 'UTC', ...o }).format(t);
const hhmm = m => due(Math.floor(m / 60)) + ':' + due(Math.floor(m % 60));
const minuti = t => (t % GIORNO) / 60000;
const inizio = t => t - t % GIORNO;
const iso = g => new Date(g).toISOString().slice(0, 10);
const oggi = () => { const d = new Date(); return Date.UTC(d.getFullYear(), d.getMonth(), d.getDate()); };
const adesso = () => { const d = new Date(); return d.getHours() * 60 + d.getMinutes() + d.getSeconds() / 60; };
const nomeGiorno = g => g === oggi() ? t('today') : g === oggi() - GIORNO ? t('yesterday') : data(g, { day: 'numeric', month: 'short' });
/* Inverter mostrati: uno, oppure tutti */
const scelti = C.inverters.filter(i => !C.inverter || i.n === C.inverter), uno = scelti[0], tutti = !C.inverter;
const kwpDi = (i, g) => i.history.filter(p => Date.parse(p.from) <= g).pop().kwp;
const kwp = g => scelti.reduce((s, i) => s + kwpDi(i, g), 0);
/* Indirizzo di una pagina, per lo stesso inverter */
const pagina = (nome, ancora = '', inv = C.inverter) => nome + '.php' + (inv && C.inverters.length > 1 ? '?inv=' + inv : '') + ancora;

/* Un giorno nello Storico: è sempre di un solo inverter */
const giorno = g => pagina('production', '#' + iso(g), C.inverter || 1);

/* ---------- Lettura ---------- */
async function scarica(indirizzo) {
  const stop = new AbortController(), scade = setTimeout(() => stop.abort(), 12000);
  try {
    const r = await fetch(indirizzo, { cache: 'no-store', signal: stop.signal });
    if (!r.ok) throw new Error(indirizzo + ': ' + r.status);
    return await r.json();
  } finally { clearTimeout(scade); }
}
/* Programmi di 123solar. inv 0: tutti gli inverter, per i programmi che lo permettono */
const leggi = (programma, inv = C.inverter) => scarica('../programs/' + programma + '.php' + (inv ? '?invtnum=' + inv : ''));
const leggiDati = (cosa, altro = '') => scarica('data.php?get=' + cosa + '&inv=' + uno.n + altro);
/* Misure di un giorno: { P: {colonna: [[minuto, valore]]}, media, energia, tot } oppure null */
async function leggiGiorno(g) {
  const j = await leggiDati('day', '&date=' + iso(g).replace(/-/g, '')), n = j.t.length, k = j.cols.KWHT;
  if (!n) return null;
  const P = {};
  for (const c in j.cols) P[c] = j.t.map((m, i) => [m, j.cols[c][i]]).filter(p => p[1] !== null);
  const media = [], energia = [];
  if (k) {
    // Il contatore può ripartire da zero dopo il valore massimo
    const diff = (a, b) => k[b] >= k[a] ? k[b] - k[a] : k[b] - k[a] + (k[a] > j.passo / 2 ? j.passo : 0);
    let prec = -1, e = 0;
    j.t.forEach((m, i) => {
      if (k[i] === null) return;
      if (prec >= 0) { const d = diff(prec, i), min = m - j.t[prec]; e += d; if (min > 0) media.push([m, d * 60000 / min]); }
      energia.push([m, e * j.factor]); prec = i;
    });
  }
  const tot = energia.length ? energia[energia.length - 1][1] : 0;
  return { P, media, energia, tot, stringhe: ripartisci([1, 2, 3, 4].map(i => area(P['I' + i + 'P'])), tot), n, da: j.t[0], a: j.t[n - 1] };
}
/* ---------- Energia delle stringhe ----------
 * L'inverter conta solo il totale: si divide in proporzione alla potenza di ogni stringa,
 * sommata nel tempo. Stesso calcolo di scripts/strings.php */
function area(p) {
  if (!p || !p.length) return null;
  let e = 0;
  for (let i = 1; i < p.length; i++) { const d = p[i][0] - p[i - 1][0]; if (d > 0 && d <= 30) e += (Math.max(0, p[i][1]) + Math.max(0, p[i - 1][1])) / 2 * d / 60000; }
  return e;
}
/* e: energia calcolata di ogni stringa, null se manca. null se non si può dividere il totale */
function ripartisci(e, tot) {
  const s = e.reduce((a, b) => a + (b || 0), 0);
  return e.every(x => x === null) || (tot > 0 && !(s > 0)) ? null : e.map(x => x === null ? null : s > 0 ? x / s * tot : 0);
}
/* Tabella: energia, quota e, se richiesta, resa per ogni stringa */
function tabellaStringhe(id, e, resa) {
  const tot = e.reduce((a, b) => a + (b || 0), 0), st = [1, 2, 3, 4].filter(i => e[i - 1] !== null && (e[i - 1] > 0 || uno.strings.some(s => s.i === i))), dec = tot < 1000 ? 1 : 0;
  const di = i => (uno.strings.find(s => s.i === i) || {}).kwp;
  resa = resa && st.some(di);
  $(id).innerHTML = `<thead><tr><th></th><th scope="col">kWh</th><th scope="col">${html(t('share'))}</th>${resa ? '<th scope="col">kWh/kWp</th>' : ''}</tr></thead><tbody>${st.map(i => {
    const v = e[i - 1], q = tot ? v / tot * 100 : 0;
    return `<tr><th scope="row"><i class="s${i}-c"></i>${html(t('string', { i }))}</th><td>${f(v, tot < 10 ? 2 : dec)}</td><td class="quota"><span><b class="s${i}-c" style="width:${q.toFixed(1)}%"></b></span>${f(q)}%</td>${resa ? `<td>${di(i) ? f(v / di(i), v / di(i) < 20 ? 2 : 0) : '–'}</td>` : ''}</tr>`;
  }).join('')}</tbody>`;
}
/* Ripete senza sovrapporsi e si ferma quando la pagina non è visibile */
function ripeti(fn, ogni) {
  let prossimo = 0, occupato = false;
  const giro = async () => {
    if (occupato || document.hidden || Date.now() < prossimo) return;
    occupato = true;
    let attesa = ogni;
    try { await fn(); } catch (e) { console.warn(e); attesa = Math.min(ogni, 60000); }
    prossimo = Date.now() + attesa; occupato = false;
  };
  setInterval(giro, 1000); document.addEventListener('visibilitychange', giro); giro();
}
/* Giorni di programproduction dal primo con produzione a oggi: [{g, k: kWh, r: kWh/kWp}].
 * La resa usa la potenza installata in quella data */
function giorniProduzione(j) {
  const og = oggi(), giorni = [];
  j.drilldown.series.forEach(s => { if (/^m\d/.test(s.id)) s.data.forEach(d => { if (d[0] <= og) giorni.push({ g: d[0], k: +d[1] || 0 }); }); });
  giorni.sort((a, b) => a.g - b.g);
  const i = giorni.findIndex(x => x.k > 0);
  return i < 0 ? [] : giorni.slice(i).map(x => ({ ...x, r: x.k / kwp(x.g) }));
}
/* [alba, mezzogiorno solare, tramonto] in minuti, dal sottotitolo di programday */
function orariSole(j) {
  const h = (j.subtitle || '').match(/\d{1,2}:\d{2}/g);
  return h && h.length === 3 ? h.map(x => { const [o, m] = x.split(':'); return +o * 60 + +m; }) : null;
}

/* ---------- Stato e valori istantanei ----------
 * V = { live, stato, errori, ultimo, sole } */
const V = { live: null, singoli: null, stato: null, errori: 0, ultimo: 0, sole: null };
const potenza = () => V.live.G1P + V.live.G2P + V.live.G3P;
function calcolaStato() {
  if (V.errori > 1) return ['avviso', t('state_no_answer')];
  if (!V.live || !V.stato) return ['attesa', t('connecting')];
  const m = adesso(), giorno = V.sole && m > V.sole[0] + 20 && m < V.sole[2] - 20;
  if (/zzz/i.test(V.stato.STATUS || '')) return giorno ? ['avviso', t('state_stopped'), true] : ['notte', t('state_night')];
  // Senza KWHT la lettura ha più di 30 secondi: 123solar restituisce zeri, non valori veri
  if (V.live.KWHT === undefined) return giorno ? ['avviso', t('state_old')] : ['attesa', t('state_waiting')];
  return potenza() > 0 ? ['ok', t('state_ok')] : ['attesa', t('state_zero')];
}
/* Il pallino si accende a ogni nuova lettura dell'inverter. Senza KWHT la risposta non è una lettura */
let letture = null;
function battito(attivo) {
  const e = $('battito'), l = tutti ? V.singoli : [V.live];
  if (!e) return;
  e.classList.toggle('attivo', !!attivo);
  if (!attivo || !l) return;
  const ora = l.map(x => x && x.KWHT !== undefined ? x.SDTE : 0).join();
  if (letture !== null && ora !== letture) e.animate([{ background: '#35c27a', boxShadow: '0 0 0 0 rgba(53,194,122,.75)' }, { background: '#35c27a', boxShadow: '0 0 0 9px rgba(53,194,122,0)', offset: .55 }, {}], { duration: 1300, easing: 'ease-out' });
  letture = ora;
}
function mostraTestata() {
  const s = calcolaStato();
  $('stato').dataset.tipo = s[0]; $('stato').title = s[1]; scrivi('stato-testo', s[1]);
  return s;
}
/* Potenza istantanea della pagina Oggi. Restituisce i W, oppure null se non sono attendibili */
function mostraStato() {
  const [tipo, , fermo] = mostraTestata();
  if (V.ultimo) {
    const d = new Date(V.ultimo), g = new Intl.DateTimeFormat(LINGUA, { weekday: 'long', day: 'numeric', month: 'long' }).format(d);
    scrivi('aggiornato', t('read_at', { d: g[0].toUpperCase() + g.slice(1), h: due(d.getHours()) + ':' + due(d.getMinutes()) + ':' + due(d.getSeconds()) }));
  }
  const valido = V.live && V.errori < 2 && (tipo === 'notte' || V.live.KWHT !== undefined) && !fermo;
  const massima = scelti.reduce((s, i) => s + i.power, 0), w = valido ? potenza() : null, pc = w === null ? 0 : w / massima * 100;
  scrivi('potenza', w === null ? '–' : f(w));
  $('barra').style.width = Math.min(100, Math.max(0, pc)) + '%';
  battito(valido && tipo !== 'notte');
  scrivi('percento', w === null ? t('not_available') : t('percent_of', { p: f(pc), k: f(massima / 1000, 1) }));
  return w;
}
/* Con tutti gli inverter, V.live è la somma e V.singoli il dettaglio */
async function leggiTutti() {
  const [m, s, ...l] = await Promise.all([leggi('programmultilive', 0), leggi('programdashboard', 1), ...scelti.map(i => leggi('programlive', i.n))]);
  const letti = l.filter(x => x && x.KWHT !== undefined);
  if (!m || l.some(x => !x || x.G1P === undefined)) throw new Error('programlive');
  V.singoli = l;
  return [{ G1P: m.GPTOT, G2P: 0, G3P: 0, KWHT: letti.length ? letti.reduce((q, x) => q + x.KWHT, 0) : undefined, completo: letti.length === l.length, PMAXOTD: m.PMAXOTD, PMAXOTDTIME: m.PMAXOTDTIME }, s];
}
async function leggiLive() {
  try {
    const [l, s] = tutti ? await leggiTutti() : await Promise.all([leggi('programlive'), leggi('programdashboard')]);
    if (!l || l.G1P === undefined) throw new Error('programlive vuoto');
    V.live = l; V.stato = s; V.errori = 0; V.ultimo = Date.now();
  } catch (e) { V.errori++; console.warn(e); }
}
/* A bassa potenza le misure in ingresso e in uscita non sono simultanee
 * e il rendimento calcolato dall'inverter può superare il 100%: in quel caso non si mostra */
const rendimento = L => L.EFF > 0 && L.EFF <= 100 ? f(L.EFF, 1) + '%' : '–';
function riga(nome, valore) {
  const r = document.createElement('tr'), a = document.createElement('th'), b = document.createElement('td');
  a.scope = 'row'; a.textContent = nome; b.textContent = valore; r.append(a, b); return r;
}

/* ---------- Grafici ---------- */
function scala(max, passi = [50, 100, 200, 250, 500, 1000, 2000, 5000], n = 5) {
  const p = passi.find(x => max / x <= n) || passi[passi.length - 1] * 2;
  return { passo: p, max: Math.max(p, Math.ceil(max / p) * p) };
}
function tela(id) {
  const c = $(id); let fum = c.querySelector('.fumetto');
  if (!fum) { fum = document.createElement('div'); fum.className = 'fumetto'; }
  fum.style.visibility = 'hidden';
  return { c, fum, w: c.clientWidth, h: c.clientHeight };
}
function monta(t, svg, etichetta) {
  t.c.innerHTML = `<svg viewBox="0 0 ${t.w} ${t.h}" role="group" aria-label="${html(etichetta)}">${svg}</svg>`;
  t.c.append(t.fum); return t.c.firstChild;
}
function vuoto(id, testo) { const d = document.createElement('p'); d.className = 'vuoto'; d.textContent = testo; $(id).replaceChildren(d); }
function fumetto(t, x, y, righe) {
  t.fum.replaceChildren(...righe.map(r => { const d = document.createElement('div'); d.textContent = r; return d; }));
  const w = t.fum.offsetWidth, h = t.fum.offsetHeight;
  t.fum.style.transform = `translate(${Math.min(Math.max(0, x - w / 2), t.w - w)}px,${Math.max(0, y - h - 10)}px)`;
  t.fum.style.visibility = 'visible';
}
/* Linee nel tempo. serie: [{nome, punti:[[minuto, W]], classe, area, punto}], dalla più importante.
 * o: {da, a, passo (minuti fra le tacche), tolleranza, ora (testo dell'istante), aria} */
function linee(id, serie, o) {
  const t = tela(id);
  serie = serie.filter(s => s.punti.length);
  if (!t.w || !serie.length) return;
  const L = 44, R = 14, T = 12, G = 26, { da, a } = o, ora = o.ora || hhmm;
  const { passo, max } = scala(Math.max(100, ...serie.map(s => Math.max(...s.punti.map(p => p[1])))));
  const X = m => L + (m - da) / (a - da) * (t.w - L - R), Y = v => T + (1 - v / max) * (t.h - T - G);
  const linea = p => p.map(([m, v], i) => (i ? 'L' : 'M') + X(m).toFixed(1) + ',' + Y(v).toFixed(1)).join('');
  let s = '';
  for (let v = 0; v <= max; v += passo) s += `<line class="${v ? 'gr' : 'base'}" x1="${L}" x2="${t.w - R}" y1="${Y(v)}" y2="${Y(v)}"/><text x="${L - 8}" y="${Y(v) + 4}" text-anchor="end">${f(v)}</text>`;
  const ogni = Math.max(1, Math.ceil((a - da) / o.passo / ((t.w - L - R) / 62))) * o.passo;
  for (let m = Math.ceil(da / ogni - 1e-9) * ogni; m <= a; m += ogni) s += `<text x="${X(m)}" y="${t.h - 6}" text-anchor="${X(m) > t.w - 20 ? 'end' : 'middle'}">${hhmm(m)}</text>`;
  [...serie].reverse().forEach(q => {
    const l = linea(q.punti), u = q.punti[q.punti.length - 1];
    if (q.area) s += `<path class="area" d="${l}L${X(u[0])},${Y(0)}L${X(q.punti[0][0])},${Y(0)}Z"/>`;
    s += `<path class="${q.classe}" d="${l}"/>`;
    if (q.punto) s += `<circle class="punto ${q.classe}-p" r="5" cx="${X(u[0])}" cy="${Y(u[1])}"/>`;
  });
  s += `<line class="mirino" y1="${T}" y2="${t.h - G}"/>`;
  const svg = monta(t, s, o.aria), mir = svg.querySelector('.mirino');
  const vicino = (p, m) => p.reduce((x, y) => Math.abs(y[0] - m) < Math.abs(x[0] - m) ? y : x);
  const esci = () => { mir.style.visibility = 'hidden'; t.fum.style.visibility = 'hidden'; };
  const muovi = e => {
    const m = da + (e.clientX - svg.getBoundingClientRect().left - L) / (t.w - L - R) * (a - da);
    const c = serie.map(q => vicino(q.punti, m)).filter(p => Math.abs(p[0] - m) <= o.tolleranza);
    if (!c.length) return esci();
    const x = vicino(c, m)[0], r = [ora(x)]; let alto = 0;
    serie.forEach(q => { const p = vicino(q.punti, x); if (Math.abs(p[0] - x) <= o.tolleranza) { r.push(q.nome + ': ' + f(p[1]) + ' W'); alto = Math.max(alto, p[1]); } });
    mir.setAttribute('x1', X(x)); mir.setAttribute('x2', X(x)); mir.style.visibility = 'visible';
    fumetto(t, X(x), Y(alto), r);
  };
  svg.onpointermove = muovi; svg.onpointerdown = muovi; svg.onpointerleave = esci;
}

/* Colonne. voci: [{v (o null), sotto, cima, nome, testo, righe, href, rif}]
 * o: {media, largo (px minimi per etichetta), aria, toccoMostra (il primo tocco mostra il valore, il secondo apre il collegamento)} */
function colonne(id, voci, o) {
  const t = tela(id);
  if (!t.w || !voci.length) return;
  const noti = voci.filter(x => x.v !== null), alto = Math.max(.05, ...noti.map(x => x.v), ...voci.map(x => x.rif || 0));
  const { passo, max } = scala(alto, [.05, .1, .2, .5, 1, 2, 5, 10, 20, 50, 100, 200, 500, 1000, 2000, 5000], 4);
  const L = 44, R = 6, T = 22, G = 26, st = (t.w - L - R) / voci.length, bw = Math.min(48, st * .64);
  const Y = v => T + (1 - v / max) * (t.h - T - G), dec = passo < .1 ? 2 : passo < 1 ? 1 : 0;
  let s = '';
  for (let i = 0; i * passo <= max + passo / 9; i++) { const v = i * passo; s += `<line class="${i ? 'gr' : 'base'}" x1="${L}" x2="${t.w - R}" y1="${Y(v)}" y2="${Y(v)}"/><text x="${L - 8}" y="${Y(v) + 4}" text-anchor="end">${f(v, dec)}</text>`; }
  if (o.media) s += `<line class="media" x1="${L}" x2="${t.w - R}" y1="${Y(o.media)}" y2="${Y(o.media)}"/>`;
  const lungo = Math.max(...noti.map(x => String(x.cima || '').length), 0), tutte = st >= lungo * 7 + 6, mx = Math.max(...noti.map(x => x.v)), ogni = Math.ceil(o.largo / st);
  voci.forEach((x, i) => {
    const cx = L + st * (i + .5), x0 = cx - bw / 2, y = Y(x.v || 0), r = Math.min(4, Y(0) - y, bw / 2), tag = x.href ? 'a' : 'g';
    s += `<${tag}${x.href ? ` href="${x.href.replace(/&/g, '&amp;')}"` : ''} data-i="${i}" aria-label="${html(x.nome + ': ' + x.testo)}"><rect class="presa" x="${cx - st / 2}" y="${T}" width="${st}" height="${t.h - T - G}"/>`;
    if (x.v) s += `<path class="colonna" d="M${x0},${Y(0)}V${y + r}q0,${-r} ${r},${-r}h${bw - 2 * r}q${r},0 ${r},${r}V${Y(0)}Z"/>`;
    s += `</${tag}>`;
    if (x.rif) s += `<line class="rif" x1="${cx - bw * .68}" x2="${cx + bw * .68}" y1="${Y(x.rif)}" y2="${Y(x.rif)}"/>`;
    // L'etichetta sta sopra la colonna e, se il riferimento la toccherebbe, sopra anche a quello
    const ye = x.rif && Y(x.rif) < y + 2 && Y(x.rif) > y - 20 ? Y(x.rif) : y;
    if (x.v !== null && x.cima && (tutte || x.v === mx)) s += `<text class="forte alone" x="${cx}" y="${ye - 6}" text-anchor="middle" pointer-events="none">${x.cima}</text>`;
    if (i % ogni === 0) s += `<text x="${cx}" y="${t.h - 6}" text-anchor="middle">${x.sotto}</text>`;
  });
  const svg = monta(t, s, o.aria), via = () => { t.fum.style.visibility = 'hidden'; };
  let dito = false, toccata = null;
  const su = e => {
    const a = e.target.closest && e.target.closest('[data-i]'); if (!a) return via();
    const i = +a.dataset.i, x = voci[i];
    fumetto(t, L + st * (i + .5), Y(Math.max(x.v || 0, x.rif || 0)) - 8, [x.nome, x.testo, ...(x.righe || [])]);
  };
  svg.onpointerdown = e => { dito = e.pointerType !== 'mouse'; su(e); };
  svg.onpointermove = su; svg.onpointerleave = () => { if (!dito) via(); };
  svg.addEventListener('focusin', e => { if (!dito) su(e); });
  svg.addEventListener('focusout', () => { if (!dito) via(); });
  svg.addEventListener('click', e => {
    if (!o.toccoMostra || !dito || !e.detail) return;
    const a = e.target.closest('[data-i]');
    if (a !== toccata) { e.preventDefault(); toccata = a; }
  });
}

/* ---------- Struttura della pagina ---------- */
const COMANDI = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/></svg>';
function avvia() {
  const indice = './' + pagina('index').replace(/^index\.php/, '');
  const voce = p => `<a href="${p === 'index' ? indice : pagina(p)}"${p === C.page ? ' class="attiva" aria-current="page"' : ''}>${html(t('page_' + p))}</a>`;
  const fuori = (u, k) => u ? `<a href="${html(u)}">${html(t(k))}</a>` : '';
  $('menu').innerHTML = `<div class="cima-dentro"><a class="marca" href="${indice}"><strong id="titolo"></strong><span id="impianto"></span></a>
    <nav class="voci" aria-label="${html(t('main_menu'))}">${['index', 'production', 'info'].map(voce).join('')}</nav>
    <div class="destra"><p class="stato" id="stato" data-tipo="attesa" role="status"><i></i><span id="stato-testo">${html(t('connecting'))}</span></p>
    <details class="altro" id="altro"><summary aria-label="${html(t('more'))}" title="${html(t('more'))}">${COMANDI}</summary><div>${fuori('../admin/', 'admin')}${fuori(C.metern, 'metern')}${fuori(C.home, 'server_home')}${fuori('../index.php?ui=classic', 'classic')}</div></details></div></div>`;
  scrivi('titolo', C.title); scrivi('impianto', C.subtitle || t('plant_of', { k: f(C.inverters.reduce((s, i) => s + kwpDi(i, oggi()), 0), 1) }));
  if (C.inverters.length > 1) {
    const d = document.createElement('div'); d.className = 'quale';
    d.innerHTML = `<select id="quale-inverter" aria-label="${html(t('inverter'))}">${C.page === 'info' ? '' : `<option value="0">${html(t('all_inverters'))}</option>`}${C.inverters.map(i => `<option value="${i.n}">${html(i.name)}</option>`).join('')}</select>`;
    document.querySelector('main').prepend(d); $('quale-inverter').value = C.inverter;
    // Un giorno si vede per un solo inverter: con tutti si passa al suo mese
    $('quale-inverter').onchange = e => { location.href = pagina(C.page, +e.target.value ? location.hash : location.hash.replace(/^(#\d{4}-\d\d)-\d\d$/, '$1'), +e.target.value); };
  }
  const altro = $('altro');
  document.addEventListener('click', e => { if (!altro.contains(e.target)) altro.open = false; });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && altro.open) { altro.open = false; altro.firstElementChild.focus(); } });
  if (C.page !== 'index') { // la pagina Oggi legge già di suo
    ripeti(async () => { if (!V.sole) V.sole = orariSole(await leggi('programday')); }, 3600000);
    ripeti(async () => { await leggiLive(); mostraTestata(); }, 30000);
  }
}
/* Ridisegna i grafici quando cambia la larghezza */
function alRidimensionamento(fn) {
  let prima = '';
  new ResizeObserver(() => {
    const w = innerWidth + ':' + [...document.querySelectorAll('.grafico')].map(g => g.clientWidth).join();
    if (w !== prima) { prima = w; fn(); }
  }).observe(document.querySelector('main'));
}
/* Gruppo di pulsanti con una sola scelta attiva */
function scelta(attributo, fn) {
  const b = [...document.querySelectorAll('[data-' + attributo + ']')];
  b.forEach(x => x.addEventListener('click', () => { b.forEach(y => y.setAttribute('aria-pressed', y === x)); fn(x.dataset[attributo]); }));
}

return { C, GIORNO, $, V, t, html, scrivi, f, due, data, iso, hhmm, minuti, inizio, oggi, adesso, nomeGiorno, scelti, uno, tutti, kwpDi, kwp, pagina, giorno, viste: {}, leggi, leggiDati, leggiGiorno, ripartisci, tabellaStringhe, ripeti, giorniProduzione, orariSole, mostraStato, leggiLive, potenza, rendimento, riga, scala, tela, monta, vuoto, fumetto, linee, colonne, avvia, alRidimensionamento, scelta };
})();
