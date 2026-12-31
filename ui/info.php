<?php
/**
 * /srv/http/123solar/ui/info.php
 *
 * @package default
 */


$PAGE   = 'info';
$ONEINV = true;
include __DIR__ . '/head.php';
?>
  <h1 class="solo-lettori"><?php echo t('page_info'); ?></h1>
  <p class="tenue" id="avviso" role="status"><?php echo t('loading'); ?></p>

  <section class="numeri quattro" aria-label="<?php echo t('server_state'); ?>">
    <div><h2><?php echo t('server_up'); ?></h2><p class="num" id="acceso">–</p><p class="tenue" id="acceso-nota">&nbsp;</p></div>
    <div><h2><?php echo t('cpu'); ?></h2><p class="num"><span id="cpu">–</span> <small>%</small></p><div class="barra"><i id="cpu-b"></i></div></div>
    <div><h2><?php echo t('memory'); ?></h2><p class="num"><span id="mem">–</span> <small>%</small></p><div class="barra"><i id="mem-b"></i></div><p class="tenue" id="mem-nota">&nbsp;</p></div>
    <div><h2><?php echo t('disk'); ?></h2><p class="num"><span id="disco">–</span> <small>%</small></p><div class="barra"><i id="disco-b"></i></div><p class="tenue" id="disco-nota">&nbsp;</p></div>
  </section>

  <div class="schede" id="schede" hidden>
    <section><h2><?php echo t('plant'); ?></h2><table><tbody id="impianto-dati"></tbody></table><p><a class="link" id="mappa" target="_blank" rel="noopener noreferrer" hidden><?php echo t('open_map'); ?></a></p></section>
    <section><h2><?php echo t('inverter'); ?></h2><table><tbody id="inverter"></tbody></table><p class="tenue righe" id="inverter-nota"></p></section>
    <section><h2><?php echo t('energy_co2'); ?></h2><table><tbody id="contatori"></tbody></table><p class="tenue"><?php echo t('co2_note'); ?></p></section>
    <section><h2><?php echo t('software'); ?></h2><table><tbody id="software"></tbody></table><p><a class="link" id="pvoutput" target="_blank" rel="noopener noreferrer" hidden><?php echo t('open_pvoutput'); ?></a></p></section>
  </div>

  <section class="blocco" id="registro" hidden>
    <div class="titolo"><h2><?php echo t('events'); ?></h2>
      <label class="filtro"><?php echo t('show'); ?> <select id="filtro">
        <option value="controllare"><?php echo t('ev_check'); ?></option><option value="rete"><?php echo t('ev_grid'); ?></option><option value="comunicazione"><?php echo t('ev_com'); ?></option><option value="inverter"><?php echo t('inverter'); ?></option><option value="tutti"><?php echo t('ev_all'); ?></option>
      </select></label></div>
    <p class="tenue" id="sintesi">&nbsp;</p>
    <div class="riquadro" id="riquadro" tabindex="0" role="region" aria-label="<?php echo t('events'); ?>">
      <div id="eventi"></div>
      <button type="button" class="bottone" id="altri" hidden><?php echo t('more_days'); ?></button>
    </div>
  </section>
<?php
include __DIR__ . '/foot.php';
?>
