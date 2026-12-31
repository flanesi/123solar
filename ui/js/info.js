/* Pagina Informazioni: impianto, inverter, stato del server ed eventi (data.php?get=info). */
(function () {
'use strict';
const { C, $, t, scrivi, f, data, uno, kwp, oggi, giorno, leggi, leggiDati, ripeti, riga, avvia } = UI;
const S = { eventi: null, filtro: 'controllare', giorni: 15, info: false };
const maiuscola = s => s[0].toUpperCase() + s.slice(1);
const tabella = (id, righe) => $(id).replaceChildren(...righe.filter(r => r && r[1]).map(r => riga(...r)));

/* ---------- Stato del Raspberry ---------- */
const giga = s => { const m = /^([\d.,]+)\s*([KMGT]?)/i.exec(s || ''); return m ? parseFloat(m[1].replace(',', '.')) * { K: 1e-6, M: 1e-3, G: 1, T: 1000, '': 1e-9 }[m[2].toUpperCase()] : NaN; };
function misura(id, pc, nota, soglia) {
  const ok = isFinite(pc), alto = ok && pc >= soglia;
  scrivi(id, ok ? f(pc) : '–');
  $(id + '-b').style.width = (ok ? Math.min(100, Math.max(0, pc)) : 0) + '%';
  $(id + '-b').classList.toggle('pieno', alto);
  const n = $(id + '-nota'); if (n) { scrivi(id + '-nota', (alto ? '⚠ ' : '') + nota); n.classList.toggle('allerta', alto); }
}
function acceso(x) { // "up 1 week, 2 days, 3 hours" oppure "10:02 up 9 days, 3:04, 1 user, load...": bastano le due unità maggiori
  const s = (x || '').replace(/^.*?\bup\s+/, '').replace(/,?\s*\d+\s+users?\b.*$/, '').replace(/,?\s*load average.*$/, '')
    .replace(/\b(\d+):(\d\d)\b/, (_, o, m) => +o + ' hour, ' + +m + ' min');
  const p = [...s.matchAll(/(\d+)\s*(year|month|week|day|hour|hr|minute|min)s?\b/g)].filter(m => +m[1])
    .map(m => t(({ hr: 'hour', min: 'minute' }[m[2]] || m[2]) + 's', { n: +m[1] }));
  return [p[0] || s || '–', p[1] ? t('and', { x: p[1] }) : ' '];
}
async function aggiornaStato() {
  let r;
  try { r = await leggi('programloggerinfo'); }
  catch (e) { scrivi('acceso', '–'); scrivi('acceso-nota', ' '); misura('cpu', NaN); ['mem', 'disco'].forEach(i => misura(i, NaN, ' ')); throw e; }
  const [a, b] = acceso(r.uptime); scrivi('acceso', a); scrivi('acceso-nota', b);
  misura('cpu', parseFloat(r.cpuuse), '', 85);
  misura('mem', r.memuse / r.memtot * 100, t('mb_of', { a: f(+r.memuse), b: f(+r.memtot) }), 85);
  const u = giga(r.diskuse), l = giga(r.diskfree);
  misura('disco', u / (u + l) * 100, isFinite(l) ? t('gb_free', { x: f(l, 1) }) : ' ', 85);
}

/* ---------- Schede ---------- */
function mostraInfo(j, stato) {
  const piu = uno.strings.length > 1;
  tabella('impianto-dati', [
    [t('panels_power'), f(kwp(oggi()), 1) + ' kWp'],
    ...uno.strings.map(s => [t('string', { i: s.i }) + (s.kwp ? ', ' + f(s.kwp, 1) + ' kWp' : ''), s.about || (s.kwp ? '–' : '')]),
    ...(piu ? [] : j.panels.filter(Boolean).map((x, i) => [i ? '' : t('panels'), x])),
    [t('reference_power'), f(uno.power / 1000, 1) + ' kW']
  ]);
  $('mappa').hidden = false; $('mappa').href = 'https://www.openstreetmap.org/?mlat=' + j.position[0] + '&mlon=' + j.position[1] + '#map=16/' + j.position.join('/');

  // Ogni inverter scrive i suoi dati a modo suo: "nome: valore" va in tabella, il resto sotto
  const NOMI = { 'part number': 'part_number', 'serial number': 'serial_number', 'manufacturing date': 'made_on', 'inverter version': 'model' };
  const pulito = s => s.replace(/^[\s-]+|[\s-]+$/g, '').replace(/\s*--\s*/g, ', '), note = [];
  const dati = j.infos.split(/\r?\n|<br\s*\/?>/).map(x => x.replace(/\s+/g, ' ').trim()).filter(Boolean).map(x => {
    const p = /^([^:]{2,40}):\s*(.+)$/.exec(x);
    if (!p) { note.push(pulito(x)); return null; }
    const k = NOMI[p[1].toLowerCase()], d = /Year (\d+) Week (\d+)/i.exec(p[2]);
    return [k ? t(k) : p[1], d ? t('week_of', { w: +d[2], y: '20' + d[1].padStart(2, '0') }) : pulito(p[2])];
  });
  tabella('inverter', dati); scrivi('inverter-nota', note.filter(Boolean).join('\n') || (dati.length ? '' : t('no_info')));

  const tot = j.total || 0, co2 = kg => kg >= 1000 ? f(kg / 1000, 2) + ' t' : f(kg) + ' kg';
  tabella('contatori', tot ? [[t('total_energy'), f(tot) + ' kWh'], [t('co2_avoided'), co2(tot * .49)], [t('co2_panels'), co2(tot * .045)]] : [[t('total_energy'), '–']]);

  const zzz = stato && /zzz/i.test(stato.STATUS || '');
  tabella('software', [['123Solar', C.version], [t('status'), stato && t(zzz ? 'resting' : 'running')], [t('system'), j.os], ['PHP', j.php]]);
  $('pvoutput').hidden = !j.pvoutput.length; if (j.pvoutput.length) $('pvoutput').href = 'https://pvoutput.org/list.jsp?sid=' + encodeURIComponent(j.pvoutput[0]);
}

/* ---------- Eventi ----------
 * 123solar li scrive in inglese: qui si riconoscono e si traducono. Terzo valore: normale con poca luce */
const GUASTI = [[/Sun Low/i, 'ev_sun_low', 1], [/Bulk UV/i, 'ev_bulk_uv', 1], [/Ramp Fail/i, 'ev_ramp_fail'], [/Grid Fail/i, 'ev_grid_fail'], [/Bulk OV/i, 'ev_bulk_ov']];
const SEMPLICI = [
  [/^123Solar awake/i, 'routine', 'ev_awake'], [/^123Solar asleep/i, 'routine', 'ev_asleep'], [/^Clean ?up/i, 'routine', 'ev_cleanup'], [/^Sync/i, 'routine', 'ev_sync'],
  [/^Starting/i, 'routine', 'ev_started'], [/^Stopping/i, 'routine', 'ev_stopped'], [/^Updated to/i, 'routine', 'ev_updated'], [/^Inverter down/i, 'routine', 'ev_maintenance'],
  [/^Missing/i, 'comunicazione', 'ev_missing', true], [/^Connection lost/i, 'comunicazione', 'ev_lost', true], [/^Connection restored/i, 'comunicazione', 'ev_restored'],
  [/^Communication error/i, 'comunicazione', 'ev_com_error', true], [/^VGrid OK/i, 'rete', 'ev_v_ok'], [/^Riso OK/i, 'inverter', 'ev_riso_ok'], [/^iLeak OK/i, 'inverter', 'ev_leak_ok']
];
function classifica(x) {
  const s = SEMPLICI.find(y => y[0].test(x));
  if (s) return [s[1], t(s[2]), { avviso: !!s[3] }];
  const n = /(-?[\d.]+)\s*(V|mA|Mohm)/.exec(x), valore = n ? +n[1] : null;
  if (/^VGrid/i.test(x)) { const basso = /low|under/i.test(x); return ['rete', t(basso ? 'ev_v_low' : 'ev_v_high'), { avviso: true, valore, unita: 'V', basso, dec: 1 }]; }
  if (/^Riso/i.test(x)) return ['inverter', t('ev_riso_low'), { avviso: true, valore, unita: 'MΩ', basso: true, dec: 1 }];
  if (/^iLeak/i.test(x)) return ['inverter', t('ev_leak_high'), { avviso: true, valore, unita: 'mA', dec: 1 }];
  if (/Alarm \d\s*:/i.test(x)) {
    const voci = [...new Set([...x.matchAll(/Alarm \d\s*:\s*([^\n]+)/gi)].map(m => m[1].trim()))].filter(y => !/^no alarm/i.test(y));
    if (!voci.length) return ['routine', t('ev_no_alarm')];
    const g = voci.map(y => GUASTI.find(z => z[0].test(y)));
    return ['inverter', voci.map((y, i) => (g[i] ? t(g[i][1]) + ' (' + y + ')' : y)).join(', '), { avviso: g.some(y => !y || !y[2]), nota: g.every(y => y && y[2]) ? t('low_light') : '' }];
  }
  return ['inverter', x.replace(/\s+/g, ' '), { avviso: true }];
}
const leggiEventi = lista => lista.map(([g, ora, x]) => { const [tipo, nome, altro] = classifica(x); return { g, ora, tipo, nome, ...altro }; }).filter(e => e.nome);
const passa = e => S.filtro === 'tutti' || (S.filtro === 'controllare' ? e.avviso : e.tipo === S.filtro);

function mostraEventi() {
  const E = S.eventi;
  if (!E) return;
  if (!E.length) { scrivi('sintesi', t('no_events')); $('eventi').replaceChildren(); $('altri').hidden = true; return; }
  const primo = E.reduce((m, e) => Math.min(m, e.g), Infinity), giorni = fn => new Set(E.filter(fn).map(e => e.g)).size, n = x => t('days', { n: x });
  const V = E.filter(e => e.tipo === 'rete' && e.avviso && !e.basso), max = V.reduce((m, e) => Math.max(m, e.valore || 0), 0);
  scrivi('sintesi', t('events_summary', { d: data(primo, { day: 'numeric', month: 'long', year: 'numeric' }), v: n(giorni(e => V.includes(e))) + (max ? ' (' + t('maximum').toLowerCase() + ' ' + f(max, 1) + ' V)' : ''), c: n(giorni(e => e.tipo === 'comunicazione' && e.avviso)) }));

  // Per giorno, unendo gli eventi uguali
  const G = new Map();
  E.filter(passa).forEach(e => {
    if (!G.has(e.g)) G.set(e.g, new Map());
    const d = G.get(e.g), x = d.get(e.nome) || { ...e, n: 0, da: e.ora, a: e.ora };
    x.n++; if (e.ora < x.da) x.da = e.ora; if (e.ora > x.a) x.a = e.ora;
    if (e.valore !== undefined && e.valore !== null) x.valore = e.basso ? Math.min(x.valore, e.valore) : Math.max(x.valore, e.valore);
    d.set(e.nome, x);
  });
  const chiavi = [...G.keys()].sort((a, b) => b - a), nodo = (tag, c, x) => { const e = document.createElement(tag); if (c) e.className = c; if (x) e.textContent = x; return e; };
  $('eventi').replaceChildren(...(chiavi.length ? chiavi.slice(0, S.giorni).map(g => {
    const s = nodo('section', 'giornata'), h = nodo('h3'), l = nodo('a', '', maiuscola(data(g, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }))), ul = nodo('ul');
    l.href = giorno(g); h.append(l);
    [...G.get(g).values()].sort((a, b) => b.a.localeCompare(a.a)).forEach(x => {
      const li = nodo('li', x.avviso ? 'avviso' : ''), d = [];
      if (x.n > 1) d.push(t('times', { n: x.n }));
      if (x.valore !== undefined && x.valore !== null) d.push((x.n > 1 ? t(x.basso ? 'minimum' : 'maximum').toLowerCase() + ' ' : '') + f(x.valore, x.dec) + ' ' + x.unita);
      if (x.nota) d.push(x.nota);
      li.append(nodo('span', 'ora', x.da === x.a ? x.a : x.da + '–' + x.a), nodo('span', 'cosa', x.nome), nodo('span', 'tenue', d.join(', '))); ul.append(li);
    });
    s.append(h, ul); return s;
  }) : [nodo('p', 'messaggio', t('no_events_type'))]));
  $('altri').hidden = chiavi.length <= S.giorni;
}

async function aggiornaInfo() {
  try {
    const [j, stato] = await Promise.all([leggiDati('info'), leggi('programdashboard').catch(() => null)]);
    mostraInfo(j, stato);
    S.eventi = leggiEventi(j.events);
    S.info = true; scrivi('avviso', ''); $('schede').hidden = $('registro').hidden = false; mostraEventi();
  } catch (e) { scrivi('avviso', S.info ? t('not_updated') : t('no_data_retry')); throw e; }
}

avvia();
$('filtro').value = S.filtro;
$('filtro').onchange = e => { S.filtro = e.target.value; S.giorni = 15; mostraEventi(); $('riquadro').scrollTop = 0; };
$('altri').onclick = () => { S.giorni += 30; mostraEventi(); };
ripeti(aggiornaStato, 10000);
ripeti(aggiornaInfo, 300000);
})();
