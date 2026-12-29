<?php
/**
 * EvoBackup - list of the .zip archives or of the .sql backups
 */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die();
}
$l = $evbLang;
$isSql = ($evbTab === 'sql');
$dir = $isSql ? $evbSqlDir : $evbBackupDir;
$keep = $isSql ? $evbCfg['keep_sql'] : $evbCfg['keep_zip'];
$files = evb_list_files($dir, $evbTab);
?>
<div class="evb-card">
<h2><?= evb_h($isSql ? $l['manage_modx_backup'] : $l['manage_backup']) ?> <button type="button" class="evb-help-icon" id="evbHelpIcon" aria-controls="evbHelp" data-open="<?= evb_h($l['help_open']) ?>" data-close="<?= evb_h($l['help_close']) ?>"><i class="fa fa-question-circle"></i></button></h2>
<?php include __DIR__ . '/help.php'; ?>
<form id="evbList" method="post" action="<?= evb_h($evbUrl . '&evb_tab=' . $evbTab) ?>">
<input type="hidden" name="evb_token" value="<?= evb_h($evbToken) ?>" />
<?php if ($evbCsrf !== '') { ?><input type="hidden" name="_token" value="<?= evb_h($evbCsrf) ?>" /><?php } ?>
<input type="hidden" name="filename" value="" />
<input type="hidden" name="tables_ok" value="" />
<div class="evb-toolbar">
    <?php if ($isSql && $dbSupported) { ?>
    <input type="text" name="note" class="form-control" maxlength="200" aria-label="<?= evb_h($l['note']) ?>" placeholder="<?= evb_h($l['note'] . ': ' . $l['note_placeholder']) ?>" />
    <button type="submit" class="btn btn-success" name="opcode" value="onlydbase"><i class="fa fa-database"></i> <?= evb_h($l['backupdb_button_text']) ?></button>
    <?php } ?>
    <?php if ($isSql) { ?><a href="index.php?a=93" target="main"><?= evb_h($l['bk_manager']) ?></a><?php } ?>
    <?php if (count($files)) { ?>
    <button type="submit" class="btn btn-danger evb-right" id="evbDelete" name="opcode" value="delete<?= $evbTab ?>" data-ask="<?= evb_h($l['delete_selected_confirm'] . ' ' . $l['delete_confirm_info']) ?>" disabled><i class="fa fa-trash"></i> <span><?= evb_h($l['delete_selected']) ?> (<span id="evbSelected">0</span>)</span></button>
    <?php } ?>
</div>
<p class="evb-note"><?= evb_h($l['folder']) ?>: <b><?= evb_h(strpos($dir, $evbBase) === 0 && $dir !== $evbBase ? substr($dir, strlen($evbBase)) : $dir) ?></b>. <?= evb_h($keep ? evb_ph($l['keep_info'], array('n' => $keep)) : $l['keep_all']) ?></p>
<?php if ($isSql && count($evbTablesOn)) { ?><p class="evb-note"><?= evb_h($l['also_tables'] . ' ' . implode(', ', $evbTablesOn)) ?></p><?php } ?>
<?php if (!count($files)) { ?>
<p class="evb-empty"><?= evb_h($l['no_backups']) ?></p>
<?php } else { ?>
<div class="table-responsive"><table class="evb-table" id="evbTable">
<thead><tr>
    <th class="evb-c"><input type="checkbox" id="evbAll" aria-label="<?= evb_h($l['check_all']) ?>" /></th>
    <th aria-sort="none"><button type="button" class="evb-sort"><?= evb_h($l['backup_filename']) ?></button></th>
    <th aria-sort="descending"><button type="button" class="evb-sort"><?= evb_h($l['backup_filedate']) ?></button></th>
    <th aria-sort="none"><button type="button" class="evb-sort"><?= evb_h($l['backup_filesize']) ?></button></th>
    <th></th>
</tr></thead>
<tbody>
<?php foreach ($files as $f) {
    $name = $f['name'];
    $info = $isSql ? evb_sql_info($dir . $name) : evb_zip_info($dir . $name);
    $note = isset($info['note']) && is_string($info['note']) ? $info['note'] : '';
    $about = array();
    $items = array();
    $extra = array();
    if ($isSql) {
        $extra = empty($info['extra']) ? array() : explode(', ', $info['extra']);
        if (!empty($info['description'])) {
            $about[] = $info['description'];
        }
        if (!empty($info['tables'])) {
            $about[] = evb_ph($l['tables_n'], array('n' => (int)$info['tables']));
        }
    } elseif ($info) {
        $type = isset($info['type']) && is_string($info['type']) ? $info['type'] : 'custom';
        $about[] = $l[in_array($type, array('light', 'medium', 'full'), true) ? $type . '_backup' : 'custom_type'];
        if (!empty($info['db']['tables'])) {
            $about[] = 'Database: ' . evb_ph($l['tables_n'], array('n' => (int)$info['db']['tables']));
            $extra = isset($info['db']['extra']) && is_array($info['db']['extra']) ? array_filter($info['db']['extra'], 'is_string') : array();
        }
        if (!empty($info['files'])) {
            $about[] = evb_ph($l['files_n'], array('n' => (int)$info['files']));
        }
        if (!empty($info['evo']) && is_string($info['evo'])) {
            $about[] = 'Evolution CMS ' . $info['evo'];
        }
        $items = isset($info['items']) && is_array($info['items']) ? array_filter($info['items'], 'is_string') : array();
    } ?>
<tr>
    <td class="evb-c"><input type="checkbox" class="evb-tick" name="files[]" value="<?= evb_h($name) ?>" aria-label="<?= evb_h($name) ?>" /></td>
    <td data-v="<?= evb_h($name) ?>"><b><?= evb_h($name) ?></b><?php if ($note !== '') { ?><span class="evb-filenote"><i class="fa fa-comment-o"></i> <?= evb_h($note) ?></span><?php } ?>
        <?php if (count($about)) { ?><small><?= evb_h(implode(' · ', $about)) ?></small><?php } ?>
        <?php if (count($items)) { ?><details><summary><?= evb_h($l['contents']) ?></summary><small><?= evb_h(implode(', ', $items)) ?></small></details><?php } ?>
        <?php if (count($extra)) { ?><details><summary><?= evb_h($l['group_tables']) ?> (<?= count($extra) ?>)</summary><small><?= evb_h(implode(', ', $extra)) ?></small></details><?php } ?></td>
    <td data-v="<?= (int)$f['time'] ?>" class="evb-nowrap"><?= date('Y-m-d H:i', $f['time']) ?></td>
    <td data-v="<?= (int)$f['size'] ?>" class="evb-nowrap"><?= evb_h(evb_size($f['size'])) ?></td>
    <td class="evb-actions">
        <a class="btn btn-sm btn-secondary" href="<?= evb_h(evb_download_url($evbUrl, $name, $evbTab)) ?>"><i class="fa fa-download"></i> <?= evb_h($l['b_download']) ?></a>
        <?php if ($isSql) { ?><?php if ($dbSupported) { ?><button type="submit" class="btn btn-sm btn-secondary" name="opcode" value="restoresql" data-file="<?= evb_h($name) ?>"<?php if (count($extra)) { ?> data-tables="<?= evb_h((string)json_encode($extra)) ?>"<?php } ?> data-ask="<?= evb_h($l['restore_sql_confirm'] . ' ' . $name . '? ' . $l['restore_sql_info'] . (count($extra) ? "\n\n" . evb_ph($l['restore_tables'], array('tables' => implode(', ', $extra))) : '')) ?>"><i class="fa fa-undo"></i> <?= evb_h($l['b_restore']) ?></button><?php } ?>
        <?php } else { ?><button type="submit" class="btn btn-sm btn-secondary" name="opcode" value="extractzip" data-file="<?= evb_h($name) ?>" data-ask="<?= evb_h($l['extract_zip_confirm'] . ' ' . $name . ' ' . $l['extract_to'] . ' ' . ($evbExtractDir === $evbBase ? $evbBase : $evbExtractDir . substr($name, 0, -4) . '/') . '?' . ($evbExtractDir === $evbBase ? ' ' . $l['extract_zip_info'] : '')) ?>"><i class="fa fa-folder-open-o"></i> <?= evb_h($l['b_extract']) ?></button><?php } ?>
        <button type="submit" class="btn btn-sm btn-secondary" name="opcode" value="delete<?= $evbTab ?>" data-file="<?= evb_h($name) ?>" data-ask="<?= evb_h($l['delete_confirm'] . ' ' . $name . '? ' . $l['delete_confirm_info']) ?>"><i class="fa fa-trash"></i> <?= evb_h($l['b_delete']) ?></button>
    </td>
</tr>
<?php } ?>
</tbody></table></div>
<?php } ?>
</form>
</div>
