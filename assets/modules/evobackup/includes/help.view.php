<?php
/**
 * EvoBackup - Help tab: features, how to put a site back, every option of the configuration.
 */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die();
}
$evbConfigFile = $evbIsEvo3 ? ($evbCore !== '' ? $evbCore : 'core') . '/config/database/connections/default.php' : 'manager/includes/config.inc.php';
$evbDoc = array(
    array('fa-download', $evbLang['tab_backup'], 'ul', array(
        evb_ph($evbLang['doc_steps'], array('button' => $evbLang['backup_button_text'])),
        array($evbLang['light_backup'], $evbLang['help_light_backup']),
        array($evbLang['medium_backup'], $evbLang['help_medium_backup']),
        array($evbLang['full_backup'], $evbLang['help_full_backup']),
        $evbLang['help_folders'],
        array($evbLang['group_other'], $evbLang['other_help']),
        $evbLang['help_excluded'],
        array($evbLang['group_tables'], $evbLang['tables_help']),
        evb_ph($evbLang['doc_db'], array('add' => $evbLang['include_db_to_zip'], 'only' => $evbLang['backupdbonly_button_text'])),
        $evbLang['help_while'],
    )),
    array('fa-file-archive-o', $evbLang['TabManageBackup'], 'ul', array(
        $evbLang['doc_list'],
        $evbLang['help_zip'],
        array($evbLang['b_extract'], $evbExtractDir === $evbBase ? $evbLang['extract_root_warning'] : $evbLang['doc_extract']),
    )),
    array('fa-database', $evbLang['TabMODxBackup'], 'ul', array(
        evb_ph($evbLang['doc_sqllist'], array('dir' => $evbSqlDir)),
        array($evbLang['b_restore'], $evbLang['help_restore']),
    )),
    array('fa-life-ring', $evbLang['doc_site'], 'ol', array(
        $evbLang['doc_site_files'],
        evb_ph($evbLang['doc_site_sql'], array('dir' => $evbSqlDir)),
        evb_ph($evbLang['doc_site_restore'], array('tab' => $evbLang['TabMODxBackup'], 'button' => $evbLang['b_restore'])),
        evb_ph($evbLang['doc_site_new'], array('file' => $evbConfigFile)),
    )),
);
$evbOptions = array(
    array(array('backup_dir'), $evbLang['opt_backup_dir']),
    array(array('extract_dir'), $evbLang['opt_extract_dir']),
    array(array('zip_t_limit', 'zip_m_limit', 'db_t_limit', 'db_m_limit'), $evbLang['opt_limits']),
    array(array('dump_logs'), $evbLang['opt_dump_logs']),
    array(array('sql_gzip'), $evbLang['help_gz']),
    array(array('extra_tables'), $evbLang['opt_extra_tables']),
    array(array('keep_zip', 'keep_sql'), $evbLang['opt_keep']),
    array(array('customfold1', 'customfold2', 'customfold3', 'customfold4', 'customfold5'), $evbLang['opt_custom']),
    array(array('sendEmail', 'SendTo', 'SendToCC', 'emSubject'), $evbLang['opt_email']),
);
// the names of the options as the configuration tab shows them (an updated module keeps its old ones)
$evbProps = json_decode((string)$modx->db->getValue($modx->db->select('properties', $modx->getFullTableName('site_modules'), 'id=' . $evbModuleId)), true);
$evbLabel = function ($key) use ($evbProps) {
    $label = isset($evbProps[$key][0]['label']) ? (string)$evbProps[$key][0]['label'] : '';
    // without the hint in brackets: it is explained in the last column
    $label = trim(preg_replace('/(?<=\S)\s*\((?!seconds).*$/s', '', $label));
    return $label !== '' ? $label : $key;
};
$evbItem = function ($x) {
    return is_array($x) ? '<b>' . evb_h($x[0]) . '</b>: ' . evb_h($x[1]) : evb_h($x);
};
?>
<div class="evb-card evb-doc">
    <h2><?= evb_h($evbLang['doc_title']) ?></h2>
    <h3><i class="fa fa-question-circle"></i> <?= evb_h($evbLang['help_page']) ?></h3>
    <p><?= evb_h(evb_ph($evbLang['doc_page'], array('button' => $evbLang['help_page']))) ?></p>
    <label><input type="checkbox" id="evbHelpCheck" checked /> <?= evb_h($evbLang['doc_page_check']) ?></label>
<?php foreach ($evbDoc as $s) { ?>
    <h3><i class="fa <?= $s[0] ?>"></i> <?= evb_h($s[1]) ?></h3>
    <<?= $s[2] ?>>
<?php foreach ($s[3] as $x) { ?>
        <li><?= $evbItem($x) ?></li>
<?php } ?>
    </<?= $s[2] ?>>
<?php } ?>
    <h3><i class="fa fa-cog"></i> <?= evb_h($evbLang['doc_config']) ?></h3>
    <p><?= evb_h(evb_ph($evbLang['doc_config_where'], array('button' => $evbLang['settings_module']))) ?></p>
    <div class="evb-doc-table">
    <table class="evb-table">
    <thead><tr><th><?= evb_h($evbLang['doc_option']) ?></th><th><?= evb_h($evbLang['doc_value']) ?></th><th><?= evb_h($evbLang['doc_what']) ?></th></tr></thead>
<?php foreach ($evbOptions as $o) { ?>
    <tbody>
<?php foreach ($o[0] as $n => $key) { $v = isset($$key) ? trim((string)$$key) : ''; ?>
    <tr><td><?= evb_h($evbLabel($key)) ?></td><td><?= $v !== '' ? '<code>' . evb_h($v) . '</code>' : '-' ?></td><?php if (!$n) { ?><td rowspan="<?= count($o[0]) ?>"><?= evb_h($o[1]) ?></td><?php } ?></tr>
<?php } ?>
    </tbody>
<?php } ?>
    </table>
    </div>
    <h3><i class="fa fa-info-circle"></i> <?= evb_h($evbLang['doc_more']) ?></h3>
    <ul>
        <li><?= evb_h($evbLang['doc_copy']) ?></li>
        <li><?= evb_h($evbLang['protect_info']) ?></li>
        <li><?= evb_h($evbLang['doc_perm']) ?></li>
        <li><?= evb_h($evbLang['help_auto']) ?> <a href="https://www.tattoocms.it/extras/plugins/autoevobackup.html" target="_blank" rel="noopener">AutoEvoBackup</a></li>
    </ul>
</div>
