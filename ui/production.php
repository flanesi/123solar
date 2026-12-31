<?php
/**
 * /srv/http/123solar/ui/production.php
 *
 * History, from the years to a single day. What is shown is in the address:
 * nothing (all the years), #2026, #2026-08, #2026-08-10 (a day),
 * #2026-08_2025-08 or #2026_expected (a comparison).
 *
 * @package default
 */


$PAGE    = 'production';
$SCRIPTS = array('comparison', 'detailed', 'production');
include __DIR__ . '/head.php';
?>
  <h1 class="solo-lettori"><?php echo t('page_production'); ?></h1>
  <section class="numeri quattro" data-in="periodi" aria-label="<?php echo t('summary'); ?>">
    <div><h2 id="et-anno"><?php echo t('this_year'); ?></h2><p class="num"><span id="anno">–</span> <small class="u"></small></p><p class="tenue" id="cfr-anno">&nbsp;</p></div>
    <div><h2><?php echo t('from_start'); ?></h2><p class="num"><span id="totale">–</span> <small class="u"></small></p><p class="tenue" id="dal">&nbsp;</p></div>
    <div><h2><?php echo t('best_month'); ?></h2><p class="num"><span id="mese">–</span> <small class="u"></small></p><p class="tenue" id="quale-mese">&nbsp;</p></div>
    <div><h2><?php echo t('best_day'); ?></h2><p class="num"><span id="giorno">–</span> <small class="u"></small></p><p class="tenue" id="quale-giorno">&nbsp;</p></div>
  </section>
  <section class="numeri quattro" data-in="confronto" aria-label="<?php echo t('summary'); ?>">
    <div><h2 id="et-a"><?php echo t('period'); ?></h2><p class="num"><span id="tot-a">–</span> <small class="u">kWh</small></p><p class="tenue" id="nota-a">&nbsp;</p></div>
    <div><h2 id="et-b"><?php echo t('compared_with'); ?></h2><p class="num"><span id="tot-b">–</span> <small class="u">kWh</small></p><p class="tenue" id="nota-b">&nbsp;</p></div>
    <div><h2><?php echo t('difference'); ?></h2><p class="num"><span id="diff">–</span> <small class="u">kWh</small></p><p class="tenue" id="diff-pc">&nbsp;</p></div>
    <div><h2><?php echo t('avg_day'); ?></h2><p class="num"><span id="media">–</span> <small class="u">kWh</small></p><p class="tenue" id="media-b">&nbsp;</p></div>
  </section>
  <section class="numeri quattro" data-in="giorno" aria-label="<?php echo t('summary'); ?>">
    <div><h2><?php echo t('energy'); ?></h2><p class="num"><span id="energia">–</span> <small>kWh</small></p><p class="tenue" id="quale">&nbsp;</p></div>
    <div><h2><?php echo t('yield'); ?></h2><p class="num"><span id="resa">–</span> <small>kWh/kWp</small></p><p class="tenue" id="su">&nbsp;</p></div>
    <div><h2><?php echo t('max_power'); ?></h2><p class="num"><span id="massimo">–</span> <small>W</small></p><p class="tenue" id="ora-massimo">&nbsp;</p></div>
    <div><h2><?php echo t('readings'); ?></h2><p class="num"><span id="letture">–</span></p><p class="tenue" id="orario">&nbsp;</p></div>
  </section>

  <div class="titolo strumenti" id="strumenti">
    <div class="dove"><nav class="percorso" id="percorso" aria-label="<?php echo t('period'); ?>"></nav>
      <div class="scelta frecce" id="frecce" hidden><button type="button" id="prima" aria-label="<?php echo t('previous'); ?>">‹</button><button type="button" id="dopo" aria-label="<?php echo t('next'); ?>">›</button></div></div>
    <div class="comandi">
      <label class="filtro" id="confronta" hidden><?php echo t('compare_with'); ?> <select id="con">
        <option value=""><?php echo t('no_comparison'); ?></option><option value="prima"><?php echo t('same_last_year'); ?></option><option value="attesa"><?php echo t('expected'); ?></option><option value="altro"><?php echo t('other_period'); ?></option>
      </select></label>
      <div class="scelta" data-in="periodi confronto" role="group" aria-label="<?php echo t('unit'); ?>">
        <button type="button" data-unita="kwh" aria-pressed="true">kWh</button><button type="button" data-unita="resa" aria-pressed="false">kWh/kWp</button>
      </div>
      <input type="date" id="data" title="<?php echo t('day_to_show'); ?>" aria-label="<?php echo t('day_to_show'); ?>">
      <div class="scelta" data-in="giorno"><button type="button" id="oggi"><?php echo t('today'); ?></button></div>
    </div>
  </div>

  <section data-in="periodi">
    <div class="titolo sotto"><p class="tenue" id="riepilogo" role="status">&nbsp;</p><p class="legenda" id="legenda" hidden><span><i class="rif-l"></i><b id="leg-rif"></b></span></p></div>
    <div class="grafico alto" id="g-storico"></div>
    <p class="tenue" id="aiuto">&nbsp;</p>
  </section>

  <div data-in="confronto">
    <form class="periodi" id="periodi" hidden>
      <fieldset><legend><i class="ieri-l"></i><?php echo t('compared_with'); ?></legend>
        <select id="mese-b" aria-label="<?php echo t('month'); ?>"></select><select id="anno-b" aria-label="<?php echo t('year'); ?>"></select>
      </fieldset>
    </form>
    <p class="tenue avvertenza" id="limite" role="status"></p>
    <p class="messaggio" id="messaggio"><?php echo t('loading'); ?></p>
    <div id="grafici" hidden>
      <section class="blocco">
        <div class="titolo"><h2><?php echo t('cumulative'); ?> (<span class="u">kWh</span>)</h2><p class="legenda"><span><i></i><b id="leg-a"></b></span><span><i class="l2"></i><b id="leg-b"></b></span></p></div>
        <div class="grafico alto" id="g-cumulata"></div>
      </section>
      <section class="blocco">
        <div class="titolo"><h2 id="et-colonne"><?php echo t('day_by_day'); ?></h2><p class="legenda"><span><i></i><b id="leg-a2"></b></span><span><i class="rif-l"></i><b id="leg-b2"></b></span></p></div>
        <div class="grafico" id="g-colonne"></div>
        <p class="tenue" id="aiuto-confronto">&nbsp;</p>
      </section>
    </div>
    <p class="tenue" id="nota-attesa"></p>
  </div>

  <div data-in="giorno">
    <details class="grandezze" id="grandezze">
      <summary><?php echo t('measures'); ?> <span class="tenue" id="quante"></span></summary>
      <div class="gruppi" id="gruppi"></div>
      <p class="tenue" id="nota-stringhe"></p>
      <button type="button" class="bottone" id="iniziale"><?php echo t('reset_choice'); ?></button>
    </details>
    <p class="messaggio" id="messaggio-giorno" role="status"><?php echo t('loading'); ?></p>
    <div id="pannelli"></div>
  </div>

  <section class="blocco" id="blocco-stringhe" data-in="periodi giorno" hidden>
    <h2><?php echo t('strings_energy'); ?></h2>
    <p class="tenue" id="periodo-stringhe" role="status"></p>
    <div class="scorri"><table class="per-stringa" id="stringhe"></table></div>
    <p class="tenue"><?php echo t('strings_calc'); ?></p>
  </section>

  <section class="blocco" id="sintesi" data-in="giorno" hidden>
    <h2><?php echo t('min_max'); ?></h2>
    <div class="scorri"><table class="sintesi"><thead><tr><th scope="col"><?php echo t('measure'); ?></th><th scope="col"><?php echo t('minimum'); ?></th><th scope="col"><?php echo t('maximum'); ?></th><th scope="col"><?php echo t('average'); ?></th></tr></thead><tbody id="righe"></tbody></table></div>
  </section>

  <section class="blocco" data-in="periodi">
    <div class="titolo"><h2><?php echo t('month_by_month'); ?> (<span class="u">kWh</span>)</h2><p class="tenue"><?php echo t('color_note'); ?></p></div>
    <div class="scorri" tabindex="0" role="region" aria-label="<?php echo t('month_by_month'); ?>"><table class="mesi" id="mesi"></table></div>
    <p class="tenue" id="nota-potenza"></p>
  </section>
<?php
include __DIR__ . '/foot.php';
?>
