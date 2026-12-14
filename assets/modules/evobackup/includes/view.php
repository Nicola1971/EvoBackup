<?php
/**
 * EvoBackup - module page (included by evobackup.module.php)
 */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die();
}
$l = $evbLang;
$mgrDir = defined('MGR_DIR') ? MGR_DIR : 'manager';
$zipFiles = evb_list_files($evbBackupDir, 'zip');
$sqlFiles = evb_list_files($evbSqlDir, 'sql');
?>
<form name="module" id="evbForm" method="post" action="<?= evb_h($evbUrl) ?>">
<input name="opcode" type="hidden" value="" />
<input name="filename" type="hidden" value="" />
<input name="evb_token" type="hidden" value="<?= evb_h($evbToken) ?>" />
<?php if ($evbCsrf !== ''): ?><input name="_token" type="hidden" value="<?= evb_h($evbCsrf) ?>" /><?php endif; ?>

<div class="tab-pane" id="evobackupPanes">
<script>tpResources = new WebFXTabPane(document.getElementById('evobackupPanes'), true);</script>

<!-- ============================================================ backup -->
<div class="tab-page" id="tabEvobackup">
<h2 class="tab"><a href="#tabpanel-evobackup"><span><i class="fa fa-download"></i> <?= evb_h($l['modulename']) ?></span></a></h2>
<h2><?= evb_h($l['generate_backup']) ?></h2>
<div id="evobackup-info" style="display:none">
  <div class="evobackup-tab-help">
    <h3><?= evb_h($l['light_backup']) ?></h3><?= $l['help_light_backup'] ?>
    <h3><?= evb_h($l['medium_backup']) ?></h3><?= $l['help_medium_backup'] ?>
    <h3><?= evb_h($l['full_backup']) ?></h3><?= $l['help_full_backup'] ?>
    <h3><?= evb_h($l['backup_folder']) ?>:</h3><p><b><?= evb_h($evbBackupDir) ?></b></p>
    <h3><?= evb_h($l['snapshot_folder']) ?>:</h3><p><b><?= evb_h($evbSqlDir) ?></b></p>
    <p><?= evb_h($l['protect_info']) ?></p>
  </div>
</div>
<p><span class="info"><b><a href="#" title="<?= evb_h($l['help']) ?>" class="evobackup-help"><i class="fa fa-question-circle fa-lg"></i></a></b></span>
<?= evb_h($l['choose_backup']) ?>
<span class="info">
  <label><input type="checkbox" class="UncheckReq UncheckFull" id="checkMinBackup" checked="checked"><b><?= evb_h($l['light_backup']) ?></b></label>
  <label><input type="checkbox" class="UncheckMin UncheckFull" id="checkReqBackup"><b><?= evb_h($l['medium_backup']) ?></b></label>
  <label><input type="checkbox" class="UncheckReq UncheckMin" id="checkAllBackup"><b><?= evb_h($l['full_backup']) ?></b></label>
</span></p>

<div class="border-top" style="clear:both"></div>
<div id="more-options">
  <div class="left border-right">
    <h3><i class="fa fa-folder-open-o"></i> <?= evb_h($l['assets_backup']) ?></h3>
    <p class="info"><label><input type="checkbox" class="UncheckReq UncheckMin" id="checkAllAssets"> <?= evb_h($l['check_all']) ?></label>
    <label><input type="checkbox" name="dumpassets" value="1" class="UncheckReq UncheckMin checkAll" /> <b>/assets</b> (<?= evb_h($l['whole_assets']) ?>)</label></p>

    <div class="left border-right">
      <h4><?= evb_h($l['assets_user_folders']) ?></h4>
      <label><input type="checkbox" name="dumptemplates" value="1" class="checkAssets checkReq checkMin" checked="checked" /> /templates</label><br />
      <label><input type="checkbox" name="dumpfiles" value="1" class="checkAssets checkReq checkMin" checked="checked" /> /files</label><br />
      <label><input type="checkbox" name="dumpimages" value="1" class="checkAssets checkReq checkMin" checked="checked" /> /images</label><br />
    </div>

    <div class="left border-right">
      <h4><?= evb_h($l['assets_elements_folders']) ?></h4>
      <label><input type="checkbox" name="dumpmodules" value="1" class="checkAssets UncheckMin checkReq" /> /modules</label><br />
      <label><input type="checkbox" name="dumpplugins" value="1" class="checkAssets UncheckMin checkReq" /> /plugins</label><br />
      <label><input type="checkbox" name="dumpsnippets" value="1" class="checkAssets UncheckMin checkReq" /> /snippets</label><br />
      <label><input type="checkbox" name="dumptvs" value="1" class="checkAssets UncheckMin checkReq" /> /tvs</label><br />
      <label><input type="checkbox" name="dumplib" value="1" class="checkAssets UncheckMin checkReq" /> /lib</label><br />
      <label><input type="checkbox" name="dumpjs" value="1" class="checkAssets UncheckMin checkReq" /> /js</label><br />
    </div>

    <div class="left">
      <h4><?= evb_h($l['assets_system_folders']) ?></h4>
      <label><input type="checkbox" name="dumpthumbs" value="1" class="checkAssets UncheckMin UncheckReq" /> /.thumbs</label><br />
      <label><input type="checkbox" name="dumpbackup" value="1" class="checkAssets UncheckMin UncheckReq" /> /backup</label><br />
      <label><input type="checkbox" name="dumpcache" value="1" class="checkAssets UncheckMin UncheckReq" /> /cache</label><br />
      <label><input type="checkbox" name="dumpdocs" value="1" class="checkAssets UncheckMin UncheckReq" /> /docs</label><br />
      <label><input type="checkbox" name="dumpexport" value="1" class="checkAssets UncheckMin UncheckReq" /> /export</label><br />
      <label><input type="checkbox" name="dumpimport" value="1" class="checkAssets UncheckMin UncheckReq" /> /import</label><br />
      <label><input type="checkbox" name="dumpsite" value="1" class="checkAssets UncheckMin UncheckReq" /> /site</label><br />
    </div>
  </div>

  <div class="left" style="padding-right:25px;">
    <h3><i class="fa fa-folder-open-o"></i> <?= evb_h($l['manager_backup']) ?></h3>
    <p class="info"><label><input type="checkbox" name="dumpmanager" value="1" class="UncheckReq UncheckMin checkAll" /> <b>/<?= evb_h($mgrDir) ?></b> (<?= evb_h($l['whole_manager']) ?>)</label></p>
    <div class="left">
      <h4><?= evb_h($l['only_those_manager_files']) ?></h4>
<?php if (is_file($evbBase . $mgrDir . '/includes/config.inc.php')): ?>
      <label><input type="checkbox" name="dumpconfig" value="1" class="checkReq UncheckFull UncheckMin" /> /includes/config.inc.php</label> <span class="info">(<?= evb_h($l['manager_config_file']) ?>)</span><br />
<?php endif; ?>
      <label><input type="checkbox" name="dumpmanhtaccess" value="1" class="UncheckReq UncheckMin UncheckFull" /> /.htaccess</label><br />
      <label><input type="checkbox" name="dumpthemes" value="1" class="UncheckReq UncheckMin UncheckFull" /> /media/style</label> <span class="info">(<?= evb_h($l['manager_themes']) ?>)</span><br />
      <label><input type="checkbox" name="dumpmframes" value="1" class="UncheckReq UncheckMin UncheckFull" /> /frames</label><br />
      <label><input type="checkbox" name="dumpmincludes" value="1" class="UncheckReq UncheckMin UncheckFull" /> /includes</label><br />
      <label><input type="checkbox" name="dumpmmedia" value="1" class="UncheckReq UncheckMin UncheckFull" /> /media</label><br />
      <label><input type="checkbox" name="dumpmprocessors" value="1" class="UncheckReq UncheckMin UncheckFull" /> /processors</label><br />
      <label><input type="checkbox" name="dumpmactions" value="1" class="UncheckReq UncheckMin UncheckFull" /> /actions</label><br />
    </div>
  </div>
<?php if ($evbCore !== ''): ?>
  <div class="left" style="padding-right:25px;">
    <h3><i class="fa fa-folder-open-o"></i> <?= evb_h($l['core_backup']) ?></h3>
    <p class="info"><label><input type="checkbox" name="dumpcore" value="1" class="UncheckReq UncheckMin checkAll" /> <b>/<?= evb_h($evbCore) ?></b> (<?= evb_h($l['whole_core']) ?>)</label></p>
    <label><input type="checkbox" name="dumpcoreconfig" value="1" class="checkReq checkAll UncheckMin" /> /<?= evb_h($evbCore) ?>/config, /<?= evb_h($evbCore) ?>/custom, .env</label> <span class="info">(<?= evb_h($l['manager_config_file']) ?>)</span><br />
    <label><input type="checkbox" name="dumpviews" value="1" class="checkMin checkReq checkAll" checked="checked" /> /views</label> <span class="info">(Blade)</span><br />
  </div>
<?php endif; ?>
  <div class="border-top" style="clear:both"></div>

  <div class="left border-right" style="padding-right:25px;">
    <h3><i class="fa fa-folder-open-o"></i> <?= evb_h($l['root_backup']) ?></h3>
    <p><?= evb_h($l['root_backup_descr']) ?></p>
    <label><input type="checkbox" name="dumphtaccess" value="1" class="UncheckReq UncheckMin checkAll" /> .htaccess</label><br />
    <label><input type="checkbox" name="dumprobots" value="1" class="UncheckMin checkAll checkReq" /> robots.txt</label><br />
    <label><input type="checkbox" name="dumpindex" value="1" class="UncheckReq UncheckMin checkAll" /> index.php</label><br />
  </div>

  <div class="left border-right">
    <h3><i class="fa fa-database"></i> <?= evb_h($l['db_backup']) ?></h3>
    <label><input type="checkbox" name="dumpdbase" value="1" class="checkAll checkReq checkMin" checked="checked" /> <?= evb_h($l['include_db_to_zip']) ?></label><br /><br />
  </div>

  <div class="left">
<?php
$customShown = false;
foreach ($evbCfg['custom'] as $i => $rel) {
    if ($rel === '') {
        continue;
    }
    if (!$customShown) {
        echo '<h3><i class="fa fa-folder-open"></i> ' . evb_h($l['custom_files_backup']) . '</h3>';
        $customShown = true;
    }
    echo '<label><input type="checkbox" name="dumpcustomfold' . (int)$i . '" value="1" class="UncheckReq UncheckMin checkAll" /> ' . evb_h($rel) . '</label><br />';
}
?>
  </div>
  <div class="border-top" style="clear:both"></div>
</div>
<span class="actionButtons evobkpbuttons">
  <a class="btn btn-success btn-load" href="#" data-opcode="generate"><?= evb_h($l['backup_button_text']) ?></a>
  <a class="btn btn-load" href="#" data-opcode="onlydbase"><?= evb_h($l['backupdbonly_button_text']) ?></a>
</span>
</div>

<!-- ============================================================ archives -->
<div class="tab-page" id="tabpanel-evofullbkp">
<h2 id="tabs-fullbkp" class="tab"><a href="#tabpanel-evofullbkp"><span><i class="fa fa-file-archive-o"></i> <?= evb_h($l['TabManageBackup']) ?></span></a></h2>
<h2><?= evb_h($l['manage_backup']) ?></h2>
<div id="archivebackup-info" style="display:none">
  <div class="evobackup-tab-help">
    <h3><?= evb_h($l['archive_backup_help_title']) ?></h3><?= $l['archive_backup_help'] ?>
    <h3><?= evb_h($l['backup_folder']) ?>:</h3><p><b><?= evb_h($evbBackupDir) ?></b></p>
    <h3><?= evb_h($l['extract_zip_backup']) ?></h3><p><?= evb_h($l['extract_zip_info']) ?></p>
    <h3><?= evb_h($l['extract_folder']) ?>:</h3><p><b><?= evb_h($evbExtractDir) ?></b></p>
    <h3><?= evb_h($l['delete_backup']) ?></h3><p><?= evb_h($l['delete_confirm_info']) ?></p>
  </div>
</div>
<p><span class="info"><b><a href="#" title="<?= evb_h($l['help']) ?>" class="archivebackup-help"><i class="fa fa-question-circle fa-lg"></i></a></b></span> <?= evb_h($l['manage_backup_descr']) ?></p>
<div class="table-responsive">
<table id="zipbackup" class="evobackup table data" width="100%">
<thead><tr>
  <th data-sort="string" style="min-width:350px;"><b><?= evb_h($l['backup_filename']) ?></b></th>
  <th data-sort="string" data-sort-default="desc"><b><?= evb_h($l['backup_filedate']) ?></b></th>
  <th data-sort="int"><b><?= evb_h($l['backup_filesize']) ?></b></th>
  <th style="text-align:right;"><b><?= evb_h($l['backup_file_options']) ?></b></th>
</tr></thead>
<tbody>
<?php foreach ($zipFiles as $f):
    $dl = evb_download_url($evbUrl, $f['name'], 'zip'); ?>
<tr>
  <td><i class="fa fa-file-archive-o yellow"></i> <b><?= evb_h($f['name']) ?></b></td>
  <td><?= date('Y-m-d H:i', $f['time']) ?></td>
  <td data-sort-value="<?= (int)$f['size'] ?>"><?= evb_h(evb_size($f['size'])) ?></td>
  <td class="actions" style="text-align:right;">
    <a title="<?= evb_h($l['download_backup']) ?>" href="<?= evb_h($dl) ?>"><i class="fa fa-download"></i></a>
    <a href="#" title="<?= evb_h($l['extract_zip_backup']) ?>" data-opcode="extractzip" data-file="<?= evb_h($f['name']) ?>" data-confirm="<?= evb_h($l['extract_zip_confirm'] . ' ' . $f['name'] . ' ' . $l['extract_to'] . ' ' . ($evbExtractDir === $evbBase ? $evbBase : $evbExtractDir . substr($f['name'], 0, -4) . '/') . ' ? ' . $l['extract_zip_info']) ?>"><i class="fa fa-file-archive-o"></i></a>
    <a href="#" title="<?= evb_h($l['delete_backup']) ?>" data-opcode="deletezip" data-file="<?= evb_h($f['name']) ?>" data-confirm="<?= evb_h($l['delete_confirm'] . ' ' . $f['name'] . '? ' . $l['delete_confirm_info']) ?>"><i class="fa fa-trash"></i></a>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
</div>

<!-- ============================================================ sql -->
<div class="tab-page" id="tabpanel-evosqlbkp">
<h2 id="tabs-evosql" class="tab"><a href="#tabpanel-evosqlbkp"><span><i class="fa fa-database"></i> <?= evb_h($l['TabMODxBackup']) ?></span></a></h2>
<h2><?= evb_h($l['manage_modx_backup']) ?></h2>
<div id="sqlbackup-info" style="display:none">
  <div class="evobackup-tab-help">
    <h3><?= evb_h($l['sql_backup_help_title']) ?></h3><?= $l['sql_backup_help'] ?>
    <h3><?= evb_h($l['snapshot_folder']) ?>:</h3><p><b><?= evb_h($evbSqlDir) ?></b></p>
    <h3><?= evb_h($l['restore_sql_backup']) ?></h3><p><?= evb_h($l['restore_sql_info']) ?></p>
    <h3><?= evb_h($l['delete_backup']) ?></h3><p><?= evb_h($l['delete_confirm_info']) ?></p>
  </div>
</div>
<p><span class="info"><b><a href="#" title="<?= evb_h($l['help']) ?>" class="sqlbackup-help"><i class="fa fa-question-circle fa-lg"></i></a></b></span> <?= evb_h($l['manage_backup_descr']) ?></p>
<div class="table-responsive">
<table id="sqlbackup" class="evobackup table data" width="100%">
<thead><tr>
  <th data-sort="string" style="min-width:350px;"><b><?= evb_h($l['backup_filename']) ?></b></th>
  <th data-sort="string" data-sort-default="desc"><b><?= evb_h($l['backup_filedate']) ?></b></th>
  <th data-sort="int"><b><?= evb_h($l['backup_filesize']) ?></b></th>
  <th style="text-align:right;"><b><?= evb_h($l['backup_file_options']) ?></b></th>
</tr></thead>
<tbody>
<?php foreach ($sqlFiles as $f):
    $dl = evb_download_url($evbUrl, $f['name'], 'sql'); ?>
<tr>
  <td><i class="fa fa-database yellow"></i> <b><?= evb_h($f['name']) ?></b></td>
  <td><?= date('Y-m-d H:i', $f['time']) ?></td>
  <td data-sort-value="<?= (int)$f['size'] ?>"><?= evb_h(evb_size($f['size'])) ?></td>
  <td class="actions" style="text-align:right;">
    <a title="<?= evb_h($l['download_backup']) ?>" href="<?= evb_h($dl) ?>"><i class="fa fa-download"></i></a>
    <a href="#" title="<?= evb_h($l['restore_sql_backup']) ?>" data-opcode="restoresql" data-file="<?= evb_h($f['name']) ?>" data-confirm="<?= evb_h($l['restore_sql_confirm'] . ' ' . $f['name'] . '? ' . $l['restore_sql_info']) ?>"><i class="fa fa-repeat"></i></a>
    <a href="#" title="<?= evb_h($l['delete_backup']) ?>" data-opcode="deletesql" data-file="<?= evb_h($f['name']) ?>" data-confirm="<?= evb_h($l['delete_confirm'] . ' ' . $f['name'] . '? ' . $l['delete_confirm_info']) ?>"><i class="fa fa-trash"></i></a>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<span class="actionButtons evobkpbuttons">
  <a class="btn btn-success btn-load" href="#" data-opcode="onlydbase"><?= evb_h($l['backupdb_button_text']) ?></a>
  <a href="index.php?a=93" style="display:inline-block;"><?= evb_h($l['bk_manager']) ?></a>
</span>
</div>

</div>
</form>
