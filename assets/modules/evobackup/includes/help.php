<?php
/**
 * EvoBackup - help on the page, different for each tab. Open until the user closes
 * it: the browser remembers the choice.
 */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die();
}
$evbHelp = array(); // text or array(title, text)
if ($evbTab === 'backup') {
    $evbHelp[] = $evbLang['help_folders'];
    $evbHelp[] = $evbLang['help_excluded'];
    $evbHelp[] = $evbLang['help_while'];
} elseif ($evbTab === 'zip') {
    $evbHelp[] = $evbLang['help_zip'];
    $evbHelp[] = array($evbLang['b_extract'], $evbLang['extract_folder'] . ' ' . $evbExtractDir . '. ' . $evbLang['extract_zip_info']);
} else {
    $evbHelp[] = array($evbLang['b_restore'], $evbLang['help_restore']);
    $evbHelp[] = $evbLang['help_gz'];
}
if ($evbTab !== 'backup') {
    $evbHelp[] = $evbLang['help_keep'];
    $evbHelp[] = $evbLang['protect_info'];
}
?>
<div class="evb-helpbox" id="evbHelp">
<ul class="evb-help">
<?php foreach ($evbHelp as $x) { ?>
    <li><?= is_array($x) ? '<b>' . evb_h($x[0]) . '</b>: ' . evb_h($x[1]) : evb_h($x) ?></li>
<?php } ?>
<?php if ($evbTab !== 'backup') { ?>
    <li><?= evb_h($evbLang['help_auto']) ?> <a href="https://www.tattoocms.it/extras/plugins/autoevobackup.html" target="_blank" rel="noopener">AutoEvoBackup</a></li>
<?php } ?>
</ul>
</div>
