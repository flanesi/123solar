<?php
/**
 * /srv/http/123solar/ui/dashboard.php
 *
 * @package default
 */


$PAGE   = 'dashboard';
$ONEINV = true;
include __DIR__ . '/head.php';
?>
  <header class="testata">
    <p class="stato" id="stato" data-tipo="attesa" role="status"><i></i><span id="stato-testo"><?php echo t('connecting'); ?></span></p>
    <p class="tenue" id="aggiornato"></p>
  </header>

  <section class="numeri" aria-label="<?php echo t('grid_output'); ?>">
    <div class="adesso">
      <h2><?php echo t('output_power'); ?> <i class="battito" id="battito" title="<?php echo t('beat'); ?>"></i></h2>
      <p class="num grande"><span id="potenza">–</span> <small>W</small></p>
      <div class="barra"><i id="barra"></i></div>
      <p class="tenue" id="percento">&nbsp;</p>
    </div>
    <div><h2><?php echo t('grid_voltage'); ?></h2><p class="num"><span id="rete-v">–</span> <small>V</small></p><p class="tenue" id="nota-v">&nbsp;</p></div>
    <div><h2><?php echo t('current'); ?></h2><p class="num"><span id="rete-a">–</span> <small>A</small></p><p class="tenue" id="nota-a">&nbsp;</p></div>
    <div><h2><?php echo t('frequency'); ?></h2><p class="num"><span id="rete-hz">–</span> <small>Hz</small></p></div>
  </section>

  <div class="stringhe" id="stringhe"></div>
  <p class="tenue nota" id="nota-energia"><?php echo t('strings_calc'); ?></p>

  <div class="griglia">
    <section>
      <div class="titolo"><h2><?php echo t('strings_power'); ?> (W)</h2>
        <div class="scelta" role="group" aria-label="<?php echo t('chart_view'); ?>">
          <button type="button" data-vista="giorno" aria-pressed="true"><?php echo t('whole_day'); ?></button><button type="button" data-vista="vivo" aria-pressed="false"><?php echo t('live'); ?></button>
        </div></div>
      <div class="titolo sotto"><p class="tenue" id="nota-grafico">&nbsp;</p><p class="legenda" id="legenda"></p></div>
      <div class="grafico" id="g-stringhe"></div>
    </section>

    <div class="colonna-dati">
      <section><h2><?php echo t('inverter'); ?> <span id="nome-inverter"></span></h2><table><tbody id="inverter"></tbody></table></section>
      <section id="fasi" hidden><h2><?php echo t('phases'); ?></h2><table><tbody id="fasi-dati"></tbody></table></section>
      <section id="blocco-sicurezza" hidden><h2><?php echo t('safety'); ?></h2><table><tbody id="sicurezza"></tbody></table></section>
      <section><h2><?php echo t('messages'); ?></h2><p class="messaggi" id="messaggi">–</p></section>
    </div>
  </div>
<?php
include __DIR__ . '/foot.php';
?>
