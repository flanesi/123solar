</main>
<script>window.SOLAR = <?php echo json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); ?>;</script>
<script src="js/common.js?v=<?php echo $VER; ?>"></script>
<script src="js/<?php echo $PAGE; ?>.js?v=<?php echo $VER; ?>"></script>
</body>
</html>
