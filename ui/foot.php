</main>
<script>window.SOLAR = <?php echo json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); ?>;</script>
<script src="js/common.js?v=<?php echo $VER; ?>"></script>
<?php foreach (isset($SCRIPTS) ? $SCRIPTS : array($PAGE) as $s) { ?>
<script src="js/<?php echo $s; ?>.js?v=<?php echo $VER; ?>"></script>
<?php } ?>
</body>
</html>
