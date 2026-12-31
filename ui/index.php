<?php
/**
 * /srv/http/123solar/ui/index.php
 *
 * Today: live values, strings, grid and inverter, last days.
 *
 * @package default
 */


$PAGE = 'index';
include __DIR__ . '/head.php';
?>
  <h1 class="solo-lettori"><?php echo t('page_index'); ?></h1>
  <section class="numeri" aria-label="<?php echo t('main_values'); ?>">
    <div class="adesso">
      <h2><?php echo t('power_now'); ?> <i class="battito" id="battito" title="<?php echo t('beat'); ?>"></i></h2>
      <p class="num grande"><span id="potenza">–</span> <small>W</small></p>
      <div class="barra"><i id="barra"></i></div>
      <p class="tenue" id="percento">&nbsp;</p>
      <p class="tenue" id="aggiornato">&nbsp;</p>
    </div>
    <div><h2 id="et-energia"><?php echo t('produced_today'); ?></h2><p class="num"><span id="energia">–</span> <small>kWh</small></p><p class="tenue" id="cfr-energia"></p></div>
    <div><h2><?php echo t('peak'); ?></h2><p class="num"><span id="picco">–</span> <small>W</small></p><p class="tenue" id="ora-picco"></p></div>
    <div><h2><?php echo t('yield'); ?></h2><p class="num"><span id="resa">–</span> <small>kWh/kWp</small></p><p class="tenue" id="cfr-resa"></p></div>
  </section>

  <div class="griglia">
    <section class="g-potenza">
      <div class="titolo"><h2><?php echo t('power'); ?> (W)</h2>
        <div class="scelta" id="viste" role="group" aria-label="<?php echo t('chart_view'); ?>" hidden>
          <button type="button" data-vista="impianto" aria-pressed="true"><?php echo t('plant'); ?></button><button type="button" data-vista="stringhe" aria-pressed="false"><?php echo t('strings'); ?></button><button type="button" data-vista="vivo" aria-pressed="false"><?php echo t('live'); ?></button>
        </div></div>
      <div class="titolo sotto"><p class="tenue" id="nota-grafico">&nbsp;</p><p class="legenda" id="legenda"></p></div>
      <div class="grafico" id="g-potenza"></div>
    </section>

    <div class="stringhe" id="stringhe" hidden></div>

    <div class="colonna-dati">
      <section>
        <h2 id="et-inverter"><?php echo t('grid_inverter'); ?></h2>
        <table><tbody id="inverter"></tbody></table>
        <p class="tenue" id="nota-v" hidden></p>
        <p class="tenue" id="sole"></p>
      </section>
      <section id="fasi" hidden><h2><?php echo t('phases'); ?></h2><table><tbody id="fasi-dati"></tbody></table></section>
      <section id="blocco-messaggi" hidden><h2><?php echo t('messages'); ?></h2><p class="messaggi" id="messaggi">–</p></section>
    </div>

    <section class="g-energia">
      <div class="titolo"><h2><?php echo t('energy'); ?> (kWh)</h2>
        <div class="scelta" role="group" aria-label="<?php echo t('period'); ?>">
          <button type="button" data-periodo="giorni" aria-pressed="true"><?php echo t('days_20'); ?></button><button type="button" data-periodo="mese" aria-pressed="false"><?php echo t('month'); ?></button><button type="button" data-periodo="anno" aria-pressed="false"><?php echo t('year'); ?></button>
        </div></div>
      <p class="tenue" id="riepilogo">&nbsp;</p>
      <div class="grafico" id="g-energia"></div>
    </section>
  </div>
<?php
include __DIR__ . '/foot.php';
?>
