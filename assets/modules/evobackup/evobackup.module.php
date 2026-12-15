<?php
/**
 * EvoBackup 2.0.2 for Evolution CMS 1.4.x and 3.x (PHP 7.4 - 8.4)
 *
 * Included by the module code (install/assets/modules/EvoBackup.tpl) inside
 * evalModule(): the module properties are local variables.
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die('<b>INCLUDE_ORDERING_ERROR</b><br /><br />Please use the EVO Content Manager instead of accessing this file directly.');
}
if (!isset($modx) || !is_object($modx)) {
    $modx = function_exists('evo') ? evo() : evolutionCMS();
}
$evbBasePath = defined('EVO_BASE_PATH') ? EVO_BASE_PATH : MODX_BASE_PATH;
$evbPath = $evbBasePath . 'assets/modules/evobackup/';
require_once $evbPath . 'classes/EvoBackupDumper.php';
require_once $evbPath . 'classes/EvoBackupImporter.php';
require_once $evbPath . 'classes/EvoBackupArchiver.php';
require_once $evbPath . 'includes/functions.php';

$evbLang = evb_load_lang($evbPath . 'lang/', evb_cfg($modx, 'manager_language', 'english'));
if (defined('EVO_CORE_PATH')) {
    // Evo 3: AutoSnapshot for 3.x
    $evbLang['sql_backup_help'] = str_replace('AutoSnapshot1.4.x', 'AutoSnapshot3.x', $evbLang['sql_backup_help']);
}

if (!$modx->hasPermission('bk_manager')) {
    return evb_page($modx, $evbLang, '', array(array('alert', evb_h(isset($GLOBALS['_lang']['error_no_privileges']) ? $GLOBALS['_lang']['error_no_privileges'] : 'You do not have permission to use the Backup Manager.'))), 0);
}

// ------------------------------------------------------------------ settings
$evbVersion = '2.0.2';
$evbModuleId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$evbCfg = array(
    'backup_dir'  => isset($backup_dir) ? (string)$backup_dir : '_evobackup_archives/',
    'extract_dir' => isset($extract_dir) ? (string)$extract_dir : '_extract/',
    'zip_t_limit' => isset($zip_t_limit) ? (string)$zip_t_limit : '600',
    'zip_m_limit' => isset($zip_m_limit) ? (string)$zip_m_limit : '256M',
    'db_t_limit'  => isset($db_t_limit) ? (string)$db_t_limit : '600',
    'db_m_limit'  => isset($db_m_limit) ? (string)$db_m_limit : '256M',
    'dump_logs'   => (isset($dump_logs) && ($dump_logs === 'true' || $dump_logs === '1')),
    'sendEmail'   => (isset($sendEmail) && $sendEmail === 'yes'),
    'SendTo'      => isset($SendTo) ? (string)$SendTo : '',
    'SendToCC'    => isset($SendToCC) ? (string)$SendToCC : '',
    'emSubject'   => isset($emSubject) && (string)$emSubject !== '' ? (string)$emSubject : 'Backup Done',
    'custom'      => array(),
);
for ($i = 1; $i <= 5; $i++) {
    $v = 'customfold' . $i;
    $evbCfg['custom'][$i] = isset($$v) ? trim((string)$$v) : '';
}

$evbBase = rtrim(str_replace('\\', '/', $evbBasePath), '/') . '/';
$evbBackupDir = evb_resolve_dir($evbCfg['backup_dir'], $evbBase);
$evbExtractDir = evb_resolve_dir($evbCfg['extract_dir'], $evbBase);
if (evb_cfg($modx, 'snapshot_path') !== '') {
    $evbSqlDir = rtrim(str_replace('\\', '/', (string)evb_cfg($modx, 'snapshot_path')), '/') . '/';
} elseif (is_dir($evbBase . 'temp/backup/')) {
    $evbSqlDir = $evbBase . 'temp/backup/';
} else {
    $evbSqlDir = $evbBase . 'assets/backup/';
}
$evbSiteTitle = (string)evb_cfg($modx, 'site_name');
$evbSiteName = trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $evbSiteTitle), '_');
if ($evbSiteName === '') {
    $evbSiteName = 'evo';
}
// Evo 3: core folder inside the site root (relative path), '' on 1.4 or when moved outside
$evbCore = '';
if (defined('EVO_CORE_PATH')) {
    $cp = rtrim(str_replace('\\', '/', (string)realpath(EVO_CORE_PATH)), '/');
    $bp = rtrim(str_replace('\\', '/', (string)realpath($evbBase)), '/');
    if ($cp !== '' && $bp !== '' && strpos($cp, $bp . '/') === 0) {
        $evbCore = substr($cp, strlen($bp) + 1);
    }
}
$evbUrl = 'index.php?a=112&id=' . $evbModuleId;
// Evo 3.5.8+: every request to a=112 (GET too) must carry the manager CSRF token
$evbIsEvo3 = defined('EVO_CORE_PATH');
$evbCsrf = (function_exists('csrf_token') && $evbIsEvo3) ? (string)csrf_token() : '';
if ($evbCsrf !== '') {
    $evbUrl .= '&_token=' . rawurlencode($evbCsrf);
}
$evbMessages = array();

// messages saved before the redirect (POST -> redirect -> GET)
if (isset($_SESSION['evobackup_messages']) && is_array($_SESSION['evobackup_messages'])) {
    $evbMessages = $_SESSION['evobackup_messages'];
    unset($_SESSION['evobackup_messages']);
}
if (empty($_SESSION['evobackup_token'])) {
    $_SESSION['evobackup_token'] = bin2hex(random_bytes(16));
}
$evbToken = $_SESSION['evobackup_token'];

// directories: create and protect
$evbDirErrors = array();
foreach (array($evbBackupDir, $evbSqlDir) as $dir) {
    $err = evb_prepare_dir($dir, $evbBase);
    if ($err !== '') {
        $evbDirErrors[] = $err;
    }
}

// database: MySQL / MariaDB only (Evo 3 can also run on PostgreSQL or SQLite)
$dbCfg = evb_db_config($modx);
$dbSupported = in_array($dbCfg['driver'], array('mysql', 'mariadb'), true);

// ------------------------------------------------------------------ download (GET)
if (isset($_GET['evb_dl'], $_GET['evb_type'])) {
    $type = ($_GET['evb_type'] === 'sql') ? 'sql' : 'zip';
    $dir = ($type === 'sql') ? $evbSqlDir : $evbBackupDir;
    $file = evb_safe_file($dir, (string)$_GET['evb_dl'], $type);
    if ($file === false) {
        $evbMessages[] = array('alert', evb_h($evbLang['invalid_file']) . ': <b>' . evb_h((string)$_GET['evb_dl']) . '</b>');
    } else {
        evb_send_file($dir . $file, $file); // exit
    }
}

// ------------------------------------------------------------------ actions (POST)
$opcode = isset($_POST['opcode']) ? (string)$_POST['opcode'] : '';
if ($opcode !== '') {
    $result = array();
    if (!isset($_POST['evb_token']) || !is_string($_POST['evb_token']) || !hash_equals($evbToken, $_POST['evb_token'])) {
        $result[] = array('alert', evb_h($evbLang['invalid_request']));
    } elseif (count($evbDirErrors)) {
        $result[] = array('alert', implode('<br>', $evbDirErrors));
    } else {
        $filename = isset($_POST['filename']) ? (string)$_POST['filename'] : '';
        $skipData = $evbCfg['dump_logs'] ? array() : array($dbCfg['prefix'] . 'event_log', $dbCfg['prefix'] . 'manager_log');
        $username = isset($_SESSION['mgrShortname']) ? (string)$_SESSION['mgrShortname'] : '';
        $userSlug = trim(preg_replace('/[^a-zA-Z0-9_-]+/', '_', $username), '_');

        switch ($opcode) {
            // ---------------------------------------------- files (+ database) archive
            case 'generate':
                if (!class_exists('ZipArchive')) {
                    $result[] = array('alert', evb_h($evbLang['zip_missing']));
                    break;
                }
                evb_raise_limits($evbCfg['zip_t_limit'], $evbCfg['zip_m_limit']);
                $paths = evb_selected_paths($_POST, $evbBase, $evbCfg['custom'], $evbCore);
                $withDb = !empty($_POST['dumpdbase']) && $dbSupported;
                $stamp = date('Y-m-d-His');
                $archive = evb_unique_name($evbBackupDir, $evbSiteName . '_' . $stamp . ($withDb ? '_db' : '') . '.zip');
                $extra = array();
                $tmpSql = '';
                $dbStats = null;
                try {
                    if ($withDb) {
                        evb_raise_limits($evbCfg['db_t_limit'], $evbCfg['db_m_limit']);
                        $tmpSql = $evbBackupDir . 'evb_' . bin2hex(random_bytes(6)) . '.sql.part';
                        $dumper = new EvoBackupDumper($dbCfg);
                        $dbStats = $dumper->dumpToFile($tmpSql, array(
                            'skip_data'   => $skipData,
                            'generator'   => $evbSiteTitle,
                            'description' => 'EvoBackup ' . $evbVersion . ' - ' . $username,
                        ));
                        $extra[$evbSiteName . '_' . $stamp . '.sql'] = $tmpSql;
                    }
                    $archiver = new EvoBackupArchiver($evbBase, array(
                        $evbBackupDir,
                        $evbExtractDir !== $evbBase ? $evbExtractDir : '',
                        $evbCore !== '' ? $evbBase . $evbCore . '/storage' : '', // Evo 3 cache, logs, sessions
                    ));
                    $zipStats = $archiver->create($evbBackupDir . $archive, $paths, $extra);
                    if ($tmpSql !== '') {
                        @unlink($tmpSql);
                    }
                    $msg = '<h2><i class="fa fa-info-circle"></i> ' . evb_h($withDb ? $evbLang['backupzip_successful'] : $evbLang['backup_successful']) . '</h2>'
                        . evb_download_box($evbUrl, $archive, 'zip', $evbBackupDir, $evbLang)
                        . '<p>' . evb_h(evb_ph($evbLang['backup_summary'], array('files' => $zipStats['files'], 'size' => evb_size($zipStats['bytes'])))) . '</p>';
                    if ($dbStats) {
                        $msg .= '<p><i class="fa fa-database"></i> ' . evb_h(evb_ph($evbLang['db_summary'], array('tables' => $dbStats['tables'], 'rows' => $dbStats['rows'], 'size' => evb_size($dbStats['bytes'])))) . '</p>';
                    }
                    if (count($zipStats['skipped'])) {
                        $msg .= '<p><b>' . evb_h($evbLang['files_skipped']) . ':</b><br>' . evb_h(implode(', ', array_slice($zipStats['skipped'], 0, 50))) . (count($zipStats['skipped']) > 50 ? ' ...' : '') . '</p>';
                    }
                    $result[] = array('success', $msg);
                    evb_db_alive($modx);
                    $modx->logEvent(0, 1, 'Archive created: ' . evb_h($archive) . ' (' . $zipStats['files'] . ' files, ' . evb_size($zipStats['bytes']) . ')', 'EvoBackup');
                    if ($evbCfg['sendEmail']) {
                        $result[] = evb_send_email($modx, $evbCfg, $evbLang, $evbModuleId, $archive, 'zip', $evbIsEvo3);
                    }
                } catch (Throwable $e) {
                    evb_db_alive($modx);
                    if ($tmpSql !== '') {
                        @unlink($tmpSql);
                    }
                    $title = ($withDb && !$dbStats) ? $evbLang['unable_to_backup_db'] : 'Backup error';
                    $result[] = array('alert', evb_h($title) . ': ' . evb_h($e->getMessage()));
                    $modx->logEvent(0, 3, evb_h($e->getMessage()), 'EvoBackup');
                }
                break;

            // ---------------------------------------------- database only
            case 'onlydbase':
                if (!$dbSupported) {
                    $result[] = array('alert', evb_h(evb_ph($evbLang['db_driver_unsupported'], array('driver' => $dbCfg['driver']))));
                    break;
                }
                evb_raise_limits($evbCfg['db_t_limit'], $evbCfg['db_m_limit']);
                $sqlName = evb_unique_name($evbSqlDir, date('Y-m-d_H-i-s') . '_evobackup' . ($userSlug !== '' ? '_' . $userSlug : '') . '.sql');
                try {
                    $dumper = new EvoBackupDumper($dbCfg);
                    $dbStats = $dumper->dumpToFile($evbSqlDir . $sqlName, array(
                        'skip_data'   => $skipData,
                        'generator'   => $evbSiteTitle,
                        'description' => 'EvoBackup ' . $evbVersion . ' - ' . $username,
                    ));
                    $result[] = array('success', '<h2><i class="fa fa-info-circle"></i> ' . evb_h($evbLang['backupdb_successful']) . '</h2>'
                        . evb_download_box($evbUrl, $sqlName, 'sql', $evbSqlDir, $evbLang)
                        . '<p><i class="fa fa-database"></i> ' . evb_h(evb_ph($evbLang['db_summary'], array('tables' => $dbStats['tables'], 'rows' => $dbStats['rows'], 'size' => evb_size($dbStats['bytes'])))) . '</p>');
                    evb_db_alive($modx);
                    $modx->logEvent(0, 1, 'Database backup created: ' . evb_h($sqlName) . ' (' . evb_size($dbStats['bytes']) . ')', 'EvoBackup');
                    if ($evbCfg['sendEmail']) {
                        $result[] = evb_send_email($modx, $evbCfg, $evbLang, $evbModuleId, $sqlName, 'sql', $evbIsEvo3);
                    }
                } catch (Throwable $e) {
                    evb_db_alive($modx);
                    $result[] = array('alert', evb_h($evbLang['unable_to_backup_db']) . ': ' . evb_h($e->getMessage()));
                    $modx->logEvent(0, 3, evb_h($e->getMessage()), 'EvoBackup');
                }
                break;

            // ---------------------------------------------- delete
            case 'deletezip':
            case 'deletesql':
                $type = ($opcode === 'deletesql') ? 'sql' : 'zip';
                $dir = ($type === 'sql') ? $evbSqlDir : $evbBackupDir;
                $file = evb_safe_file($dir, $filename, $type);
                if ($file === false) {
                    $result[] = array('alert', evb_h($evbLang['invalid_file']) . ': <b>' . evb_h($filename) . '</b>');
                } elseif (@unlink($dir . $file)) {
                    $result[] = array('success', '<i class="fa fa-info-circle"></i> <b>' . evb_h($file) . '</b> ' . evb_h($evbLang['deleted']));
                    $modx->logEvent(0, 1, 'Deleted: ' . evb_h($file), 'EvoBackup');
                } else {
                    $result[] = array('alert', evb_h($evbLang['file']) . ' <b>' . evb_h($file) . '</b> ' . evb_h($evbLang['is_not_writable']));
                }
                break;

            // ---------------------------------------------- extract a .zip
            case 'extractzip':
                $file = evb_safe_file($evbBackupDir, $filename, 'zip');
                if ($file === false) {
                    $result[] = array('alert', evb_h($evbLang['invalid_file']) . ': <b>' . evb_h($filename) . '</b>');
                    break;
                }
                if (!class_exists('ZipArchive')) {
                    $result[] = array('alert', evb_h($evbLang['zip_missing']));
                    break;
                }
                evb_raise_limits($evbCfg['zip_t_limit'], $evbCfg['zip_m_limit']);
                $err = evb_prepare_dir($evbExtractDir, $evbBase);
                if ($err !== '') {
                    $result[] = array('alert', $err);
                    break;
                }
                // a subfolder for each archive: the .htaccess of the archive (site root)
                // must not replace the protection of the extract folder
                $target = ($evbExtractDir === $evbBase) ? $evbBase : $evbExtractDir . substr($file, 0, -4) . '/';
                $zip = new ZipArchive();
                if ($zip->open($evbBackupDir . $file) === true) {
                    // ZipArchive::extractTo() removes "../" from the names
                    $ok = $zip->extractTo($target);
                    $zip->close();
                    evb_db_alive($modx);
                    if ($ok) {
                        $result[] = array('success', '<h2><i class="fa fa-info-circle"></i> ' . evb_h($evbLang['archive_extracted']) . '</h2><p><b>' . evb_h($file) . '</b> &rarr; <b>' . evb_h($target) . '</b></p>');
                        $modx->logEvent(0, 1, 'Extracted: ' . evb_h($file) . ' to ' . evb_h($target), 'EvoBackup');
                    } else {
                        $result[] = array('alert', evb_h($evbLang['error_open_archive']) . ': <b>' . evb_h($file) . '</b>');
                    }
                } else {
                    $result[] = array('alert', evb_h($evbLang['error_open_archive']) . ': <b>' . evb_h($file) . '</b>');
                }
                break;

            // ---------------------------------------------- restore a .sql
            case 'restoresql':
                $file = evb_safe_file($evbSqlDir, $filename, 'sql');
                if ($file === false) {
                    $result[] = array('alert', evb_h($evbLang['invalid_file']) . ': <b>' . evb_h($filename) . '</b>');
                    break;
                }
                if (!$dbSupported) {
                    $result[] = array('alert', evb_h(evb_ph($evbLang['db_driver_unsupported'], array('driver' => $dbCfg['driver']))));
                    break;
                }
                $locked = $modx->getLockedElements();
                if (is_array($locked) && count($locked)) {
                    $result[] = array('alert', evb_h($evbLang['restore_locked']));
                    break;
                }
                evb_raise_limits($evbCfg['db_t_limit'], $evbCfg['db_m_limit']);
                // 1. safety backup of the current database
                $safetyName = evb_unique_name($evbSqlDir, date('Y-m-d_H-i-s') . '_evobackup_before-restore.sql');
                try {
                    $dumper = new EvoBackupDumper($dbCfg);
                    $dumper->dumpToFile($evbSqlDir . $safetyName, array(
                        'skip_data'   => $skipData,
                        'generator'   => $evbSiteTitle,
                        'description' => 'EvoBackup ' . $evbVersion . ' - before restoring ' . $file,
                    ));
                } catch (Throwable $e) {
                    $result[] = array('alert', evb_h($evbLang['restore_safety_failed']) . ': ' . evb_h($e->getMessage()));
                    break;
                }
                // 2. import with its own connection; the settings that depend on the
                //    server are kept (same as the Backup Manager of Evo)
                try {
                    $conn = EvoBackupDumper::open($dbCfg);
                } catch (Throwable $e) {
                    $result[] = array('alert', evb_h($e->getMessage()));
                    break;
                }
                $keep = evb_get_path_settings($conn, $dbCfg['prefix']);
                $importer = new EvoBackupImporter();
                $res = $importer->import($conn, $evbSqlDir . $file);
                evb_restore_path_settings($conn, $dbCfg['prefix'], $keep);
                $conn->close();
                evb_db_alive($modx);
                $modx->clearCache('full');
                if (count($res['errors'])) {
                    $result[] = array('alert', '<b>' . evb_h($evbLang['restore_failed']) . '</b> (' . evb_h($file) . ')<br>' . evb_h(implode("\n", $res['errors']))
                        . '<br><br>' . evb_h($evbLang['restore_safety']) . ': <b>' . evb_h($safetyName) . '</b>');
                    $modx->logEvent(0, 3, 'Restore of ' . evb_h($file) . ' stopped: ' . evb_h(implode("\n", $res['errors'])), 'EvoBackup');
                } else {
                    $result[] = array('success', '<h2><i class="fa fa-info-circle"></i> ' . evb_h($evbLang['db_extracted']) . '</h2><p><b>' . evb_h($file) . '</b> - '
                        . evb_h($evbLang['restore_statements']) . ': ' . (int)$res['statements'] . '</p><p>' . evb_h($evbLang['restore_safety']) . ': <b>' . evb_h($safetyName) . '</b></p>');
                    $modx->logEvent(0, 1, 'Database restored from ' . evb_h($file) . ' (' . (int)$res['statements'] . ' statements)', 'EvoBackup');
                }
                break;
        }
    }
    // POST -> redirect -> GET: reloading the page does not repeat the action
    $_SESSION['evobackup_messages'] = $result;
    evb_redirect($evbUrl);
}

// ------------------------------------------------------------------ page
foreach ($evbDirErrors as $err) {
    $evbMessages[] = array('alert', $err);
}
if (!class_exists('ZipArchive')) {
    $evbMessages[] = array('alert', evb_h($evbLang['zip_missing']));
}
if (!$dbSupported) {
    $evbMessages[] = array('alert', evb_h(evb_ph($evbLang['db_driver_unsupported'], array('driver' => $dbCfg['driver']))));
}
if ($evbExtractDir === $evbBase) {
    $evbMessages[] = array('alert', '<i class="fa fa-exclamation-triangle"></i> ' . evb_h($evbLang['extract_root_warning']));
}

ob_start();
include $evbPath . 'includes/view.php';
$evbBody = ob_get_clean();

return evb_page($modx, $evbLang, $evbBody, $evbMessages, $evbModuleId, $evbVersion);
