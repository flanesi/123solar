<?php
/**
 * /srv/http/123solar/admin/update.php
 *
 * @package default
 */


include 'secure.php';
include '../scripts/version.php';
include '../scripts/links.php';

$url = $UPDATEURL;
admintop('update', tr('Updates'));
echo "<script src='$JSjquery'></script>
<script src='../js/version.js'></script>";
?>
<script type='text/javascript'>
$(document).ready(function()
{
var vers='<?php echo $VERSION; ?>';

$.ajax({
    url : '<?php echo $url; ?>',
    dataType: 'json',
    type: 'GET',
    success: function(response){
	json =eval(response);
	lastvers =json['LASTVERSION'];

	if (isNewerVersion(lastvers, vers)) {
	document.getElementById('status').src = '../images/24/sign-warning.png';
	document.getElementById('msg').innerHTML = '<?php echo tr('You are running {1}, {2} is available', $VERSION, "' + lastvers + '"); ?> '+
	'<br><br><form method=\'POST\' action=\'update2.php\'>'+
	'<button type=\'submit\' class=\'primario\' name=\'bntsubmit\' value=\'Update\' onclick=\"if(!confirm(\'<?php echo trjs('The update procedure may require to log in'); ?>\')){return false;}\"><?php echo tr('Update'); ?></button>'+
	'</form><br>';
	} else {
	document.getElementById('status').src = '../images/24/sign-check.png';
	document.getElementById('msg').innerHTML = '<?php echo tr('Neat ! it\'s up to date'); ?>';
	}
    },
    error: function(){
	document.getElementById('status').src = '../images/24/sign-question.png';
        document.getElementById('msg').innerHTML = '<?php echo tr('Time out: can\'t retrieve {1}', $url); ?>';
    },
    timeout: 3000
});

})
</script>
<div align=center>
<img src='../images/24/sign-sync.png' id='status' width=24 height=24>
<span id='msg'><?php echo tr('Checking'); ?></span>
</div>
<div align=center><INPUT TYPE='button' onClick="location.href='admin.php'" value='<?php echo tr('Back'); ?>'></div>
<?php
adminbottom();
?>
