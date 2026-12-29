<?php
/**
 * EvoBackup - new backup
 */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die();
}
$l = $evbLang;
$titles = array(
    'assets'  => 'Assets',
    'manager' => 'Manager',
    'core'    => 'Core',
    'root'    => $l['group_root'],
    'other'   => $l['group_other'],
    'custom'  => $l['custom_files_backup'],
);
// short explanations next to some items
$info = array($evbCore . '/storage' => $l['without_storage']);
if (strpos($evbSqlDir, $evbBase) === 0) {
    $info[rtrim(substr($evbSqlDir, strlen($evbBase)), '/')] = $l['without_sql'];
}
$mgrConfig = (defined('MGR_DIR') ? trim(MGR_DIR, '/') : 'manager') . '/includes/config.inc.php';
$info[$mgrConfig] = $l['manager_config_file'];
?>
<form id="evbForm" method="post" action="<?= evb_h($evbUrl . '&evb_tab=backup') ?>" data-sizes="<?= evb_h($evbUrl . '&evb_sizes=1') ?>">
<input type="hidden" name="evb_token" value="<?= evb_h($evbToken) ?>" />
<?php if ($evbCsrf !== '') { ?><input type="hidden" name="_token" value="<?= evb_h($evbCsrf) ?>" /><?php } ?>

<div class="evb-card">
    <h2><?= evb_h($l['generate_backup']) ?> <button type="button" class="evb-help-icon" id="evbHelpIcon" aria-controls="evbHelp" data-open="<?= evb_h($l['help_open']) ?>" data-close="<?= evb_h($l['help_close']) ?>"><i class="fa fa-question-circle"></i></button></h2>
    <?php include __DIR__ . '/help.php'; ?>
    <div class="evb-presets" role="radiogroup" aria-label="<?= evb_h($l['choose_backup']) ?>">
        <?php foreach (array('light', 'medium', 'full') as $p) { ?>
        <label class="evb-radio"><input type="radio" name="evb_preset" value="<?= $p ?>"<?= $p === 'light' ? ' checked' : '' ?> /> <b><?= evb_h($l[$p . '_backup']) ?></b><small><?= evb_h($l['help_' . $p . '_backup']) ?></small></label>
        <?php } ?>
    </div>
    <div class="evb-options">
        <div class="evb-field">
            <label for="evbNote"><?= evb_h($l['note']) ?></label>
            <input type="text" id="evbNote" name="note" class="form-control" maxlength="200" placeholder="<?= evb_h($l['note_placeholder']) ?>" />
        </div>
        <div class="evb-field">
            <span class="evb-label">Database</span>
            <label class="evb-check-label"><input type="checkbox" name="dumpdbase" value="1"<?= $dbSupported ? ' checked' : ' disabled' ?> /> <?= evb_h($l['include_db_to_zip']) ?></label>
        </div>
    </div>
</div>

<div class="evb-card">
    <div class="evb-bar">
        <span><?= evb_h($l['selected_size']) ?>: <b id="evbTotal" data-files="<?= evb_h($l['files_n']) ?>" data-before="<?= evb_h($l['before_zip']) ?>"><i class="fa fa-spinner fa-spin"></i></b> <span id="evbTotalInfo" class="evb-info"></span></span>
        <span class="evb-right">
            <button type="submit" class="btn btn-secondary" name="opcode" value="onlydbase"<?= $dbSupported ? '' : ' disabled' ?>><i class="fa fa-database"></i> <?= evb_h($l['backupdbonly_button_text']) ?></button>
            <button type="submit" class="btn btn-success" name="opcode" value="generate" id="evbGo"<?= class_exists('ZipArchive') ? '' : ' disabled data-off="1"' ?>><i class="fa fa-download"></i> <?= evb_h($l['backup_button_text']) ?></button>
        </span>
    </div>
    <?php foreach ($evbItems as $group => $items) { ?>
    <div class="evb-cat" data-group="<?= $group ?>">
        <div class="evb-cat-head">
            <button type="button" class="evb-arrow" aria-expanded="true" aria-label="<?= evb_h($titles[$group]) ?>"><i class="fa fa-angle-right fa-fw"></i></button>
            <input type="checkbox" class="evb-cat-check" aria-label="<?= evb_h($l['check_all'] . ': ' . $titles[$group]) ?>" />
            <span class="evb-cat-name"><i class="fa fa-folder-o"></i> <b><?= evb_h($titles[$group]) ?></b></span>
            <span class="evb-info evb-cat-size"></span>
            <span class="evb-count evb-cat-n"></span>
        </div>
        <div class="evb-cat-body">
            <?php if ($group === 'other') { ?><p class="evb-note"><?= evb_h($l['other_help']) ?></p><?php } ?>
            <ul>
            <?php foreach ($items as $path => $item) {
                $path = (string)$path;
                $files = substr($path, -2) === '/*'; ?>
                <li><?php if ($item['link']) { ?><i class="fa fa-link evb-lock"></i> <span><?= evb_h($path) ?></span> <span class="evb-info"><?= evb_h($l['is_link']) ?></span><?php } else { ?><label><input type="checkbox" class="evb-item" name="items[]" value="<?= evb_h($path) ?>" data-presets="<?= implode(' ', $item['presets']) ?>"<?= in_array('light', $item['presets'], true) ? ' checked' : '' ?> /> <?= evb_h($files ? evb_ph($l['files_in'], array('dir' => substr($path, 0, -2))) : $path) ?></label> <span class="evb-info"><?= isset($info[$path]) ? '(' . evb_h($info[$path]) . ')' : '' ?> <span class="evb-size"></span></span><?php } ?></li>
            <?php } ?>
            </ul>
        </div>
    </div>
    <?php } ?>
    <?php if (count($evbTables)) { $closed = count($evbTables) > 30; ?>
    <input type="hidden" name="tables_shown" value="1" />
    <div class="evb-cat<?= $closed ? ' evb-closed' : '' ?>" data-group="tables">
        <div class="evb-cat-head">
            <button type="button" class="evb-arrow" aria-expanded="<?= $closed ? 'false' : 'true' ?>" aria-label="<?= evb_h($l['group_tables']) ?>"><i class="fa fa-angle-right fa-fw"></i></button>
            <input type="checkbox" class="evb-cat-check" aria-label="<?= evb_h($l['check_all'] . ': ' . $l['group_tables']) ?>" />
            <span class="evb-cat-name"><i class="fa fa-database"></i> <b><?= evb_h($l['group_tables']) ?></b></span>
            <span class="evb-info evb-cat-size"></span>
            <span class="evb-count evb-cat-n"></span>
        </div>
        <div class="evb-cat-body">
            <p class="evb-note"><?= evb_h($l['tables_help']) ?></p>
            <ul>
            <?php foreach ($evbTables as $name => $size) { $name = (string)$name; ?>
                <li><label><input type="checkbox" class="evb-table-item" name="tables[]" value="<?= evb_h($name) ?>" data-size="<?= (int)$size ?>"<?= in_array($name, $evbTablesOn, true) ? ' checked' : '' ?> /> <?= evb_h($name) ?></label> <span class="evb-info"><?= evb_h(evb_size($size)) ?></span></li>
            <?php } ?>
            </ul>
        </div>
    </div>
    <?php } ?>
</div>
</form>
