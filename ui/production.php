<?php
/**
 * /srv/http/123solar/ui/production.php
 *
 * @package default
 */


$PAGE = 'production';
include __DIR__ . '/head.php';
?>
  <header class="testata">
    <h1><?php echo t('page_production'); ?></h1>
    <div class="scelta" role="group" aria-label="<?php echo t('unit'); ?>">
      <button type="button" data-unita="kwh" aria-pressed="true">kWh</button><button type="button" data-unita="resa" aria-pressed="false">kWh/kWp</button>
    </div>
  </header>

  <section class="numeri quattro" aria-label="<?php echo t('summary'); ?>">
    <div><h2 id="et-anno"><?php echo t('this_year'); ?></h2><p class="num"><span id="anno">–</span> <small class="u"></small></p><p class="tenue" id="cfr-anno">&nbsp;</p></div>
    <div><h2><?php echo t('from_start'); ?></h2><p class="num"><span id="totale">–</span> <small class="u"></small></p><p class="tenue" id="dal">&nbsp;</p></div>
    <div><h2><?php echo t('best_month'); ?></h2><p class="num"><span id="mese">–</span> <small class="u"></small></p><p class="tenue" id="quale-mese">&nbsp;</p></div>
    <div><h2><?php echo t('best_day'); ?></h2><p class="num"><span id="giorno">–</span> <small class="u"></small></p><p class="tenue" id="quale-giorno">&nbsp;</p></div>
  </section>

  <section class="blocco">
    <div class="titolo">
      <nav class="percorso" id="percorso" aria-label="<?php echo t('period'); ?>"></nav>
      <div class="scelta frecce" id="frecce" hidden><button type="button" id="prima" aria-label="<?php echo t('previous'); ?>">‹</button><button type="button" id="dopo" aria-label="<?php echo t('next'); ?>">›</button></div>
    </div>
    <div class="titolo sotto"><p class="tenue" id="riepilogo" role="status">&nbsp;</p><p class="legenda" id="legenda" hidden><span><i class="rif-l"></i><b id="leg-rif"></b></span></p></div>
    <div class="grafico alto" id="g-storico"></div>
    <p class="tenue" id="aiuto">&nbsp;</p>
  </section>

  <section class="blocco" id="blocco-stringhe" hidden>
    <h2><?php echo t('strings_energy'); ?></h2>
    <p class="tenue" id="periodo-stringhe" role="status"></p>
    <div class="scorri"><table class="per-stringa" id="stringhe"></table></div>
    <p class="tenue"><?php echo t('strings_calc'); ?></p>
  </section>

  <section class="blocco">
    <div class="titolo"><h2><?php echo t('month_by_month'); ?> (<span class="u">kWh</span>)</h2><p class="tenue"><?php echo t('color_note'); ?></p></div>
    <div class="scorri" tabindex="0" role="region" aria-label="<?php echo t('month_by_month'); ?>"><table class="mesi" id="mesi"></table></div>
    <p class="tenue" id="nota-potenza"></p>
  </section>
<?php
include __DIR__ . '/foot.php';
?>
