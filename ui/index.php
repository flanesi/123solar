<?php
/**
 * /srv/http/123solar/ui/index.php
 *
 * @package default
 */


$PAGE = 'index';
include __DIR__ . '/head.php';
?>
  <header class="testata">
    <p class="stato" id="stato" data-tipo="attesa" role="status"><i></i><span id="stato-testo"><?php echo t('connecting'); ?></span></p>
    <p class="tenue" id="aggiornato"></p>
  </header>

  <section class="numeri" aria-label="<?php echo t('main_values'); ?>">
    <div class="adesso">
      <h2><?php echo t('power_now'); ?> <i class="battito" id="battito" title="<?php echo t('beat'); ?>"></i></h2>
      <p class="num grande"><span id="potenza">–</span> <small>W</small></p>
      <div class="barra"><i id="barra"></i></div>
      <p class="tenue" id="percento">&nbsp;</p>
    </div>
    <div><h2 id="et-energia"><?php echo t('produced_today'); ?></h2><p class="num"><span id="energia">–</span> <small>kWh</small></p><p class="tenue" id="cfr-energia"></p></div>
    <div><h2><?php echo t('peak'); ?></h2><p class="num"><span id="picco">–</span> <small>W</small></p><p class="tenue" id="ora-picco"></p></div>
    <div><h2><?php echo t('yield'); ?></h2><p class="num"><span id="resa">–</span> <small>kWh/kWp</small></p><p class="tenue" id="cfr-resa"></p></div>
  </section>

  <div class="griglia">
    <section class="g-potenza">
      <div class="titolo"><h2><?php echo t('power_avg'); ?> (W)</h2>
        <p class="legenda"><span><i class="l1"></i><b id="leg1"><?php echo t('today'); ?></b></span><span><i class="l2"></i><b id="leg2"><?php echo t('yesterday'); ?></b></span></p></div>
      <div class="grafico" id="g-potenza"></div>
    </section>

    <section class="g-inverter">
      <h2 id="et-inverter"><?php echo t('inverter'); ?></h2>
      <table><tbody id="inverter"></tbody></table>
      <p class="tenue" id="sole"></p>
    </section>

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
