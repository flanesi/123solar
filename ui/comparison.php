<?php
/**
 * /srv/http/123solar/ui/comparison.php
 *
 * @package default
 */


$PAGE = 'comparison';
include __DIR__ . '/head.php';
?>
  <header class="testata">
    <h1><?php echo t('page_comparison'); ?></h1>
    <div class="scelta" role="group" aria-label="<?php echo t('unit'); ?>">
      <button type="button" data-unita="kwh" aria-pressed="true">kWh</button><button type="button" data-unita="resa" aria-pressed="false">kWh/kWp</button>
    </div>
  </header>

  <form class="periodi" id="periodi" hidden>
    <fieldset><legend><i class="oggi-l"></i><?php echo t('period'); ?></legend>
      <select id="mese-a" aria-label="<?php echo t('month'); ?>"></select><select id="anno-a" aria-label="<?php echo t('year'); ?>"></select>
    </fieldset>
    <fieldset><legend><i class="ieri-l"></i><?php echo t('compared_with'); ?></legend>
      <select id="mese-b" aria-label="<?php echo t('compared_with'); ?>"></select><select id="anno-b" aria-label="<?php echo t('compared_with'); ?>"></select>
    </fieldset>
    <button type="button" class="bottone" id="anno-prima"><?php echo t('same_last_year'); ?></button>
  </form>

  <section class="numeri quattro" aria-label="<?php echo t('page_comparison'); ?>">
    <div><h2 id="et-a"><?php echo t('period'); ?></h2><p class="num"><span id="tot-a">–</span> <small class="u">kWh</small></p><p class="tenue" id="nota-a">&nbsp;</p></div>
    <div><h2 id="et-b"><?php echo t('compared_with'); ?></h2><p class="num"><span id="tot-b">–</span> <small class="u">kWh</small></p><p class="tenue" id="nota-b">&nbsp;</p></div>
    <div><h2><?php echo t('difference'); ?></h2><p class="num"><span id="diff">–</span> <small class="u">kWh</small></p><p class="tenue" id="diff-pc">&nbsp;</p></div>
    <div><h2><?php echo t('avg_day'); ?></h2><p class="num"><span id="media">–</span> <small class="u">kWh</small></p><p class="tenue" id="media-b">&nbsp;</p></div>
  </section>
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
      <p class="tenue" id="aiuto">&nbsp;</p>
    </section>
  </div>
  <p class="tenue" id="nota-attesa"></p>
<?php
include __DIR__ . '/foot.php';
?>
