<?php
/**
 * /srv/http/123solar/ui/detailed.php
 *
 * @package default
 */


$PAGE   = 'detailed';
$ONEINV = true;
include __DIR__ . '/head.php';
?>
  <header class="testata">
    <h1><?php echo t('page_detailed'); ?></h1>
    <div class="giorno-scelto">
      <div class="scelta frecce"><button type="button" id="prima" aria-label="<?php echo t('previous'); ?>">‹</button><button type="button" id="dopo" aria-label="<?php echo t('next'); ?>">›</button></div>
      <input type="date" id="data" aria-label="<?php echo t('day_to_show'); ?>">
      <div class="scelta"><button type="button" id="oggi"><?php echo t('today'); ?></button></div>
    </div>
  </header>

  <section class="numeri quattro" aria-label="<?php echo t('summary'); ?>">
    <div><h2><?php echo t('energy'); ?></h2><p class="num"><span id="energia">–</span> <small>kWh</small></p><p class="tenue" id="quale">&nbsp;</p></div>
    <div><h2><?php echo t('yield'); ?></h2><p class="num"><span id="resa">–</span> <small>kWh/kWp</small></p><p class="tenue" id="su">&nbsp;</p></div>
    <div><h2><?php echo t('max_power'); ?></h2><p class="num"><span id="massimo">–</span> <small>W</small></p><p class="tenue" id="ora-massimo">&nbsp;</p></div>
    <div><h2><?php echo t('readings'); ?></h2><p class="num"><span id="letture">–</span></p><p class="tenue" id="orario">&nbsp;</p></div>
  </section>

  <details class="grandezze" id="grandezze">
    <summary><?php echo t('measures'); ?> <span class="tenue" id="quante"></span></summary>
    <div class="gruppi" id="gruppi"></div>
    <p class="tenue" id="nota-stringhe"></p>
    <button type="button" class="bottone" id="iniziale"><?php echo t('reset_choice'); ?></button>
  </details>

  <p class="messaggio" id="messaggio" role="status"><?php echo t('loading'); ?></p>
  <div id="pannelli"></div>

  <section class="blocco" id="blocco-stringhe" hidden>
    <h2><?php echo t('strings_energy'); ?></h2>
    <div class="scorri"><table class="per-stringa" id="stringhe"></table></div>
    <p class="tenue"><?php echo t('strings_calc'); ?></p>
  </section>

  <section class="blocco" id="sintesi" hidden>
    <h2><?php echo t('min_max'); ?></h2>
    <div class="scorri"><table class="sintesi"><thead><tr><th scope="col"><?php echo t('measure'); ?></th><th scope="col"><?php echo t('minimum'); ?></th><th scope="col"><?php echo t('maximum'); ?></th><th scope="col"><?php echo t('average'); ?></th></tr></thead><tbody id="righe"></tbody></table></div>
  </section>
<?php
include __DIR__ . '/foot.php';
?>
