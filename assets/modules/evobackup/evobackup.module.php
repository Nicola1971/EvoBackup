<?php
/**
 * EvoBackup 2.1.0 for Evolution CMS 1.4.x and 3.x (PHP 7.4 - 8.4)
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

$evbVersion = '2.1.0';
if (!$modx->hasPermission('bk_manager')) {
    return evb_page($modx, $evbLang, '', array(array('alert', evb_h(isset($GLOBALS['_lang']['error_no_privileges']) ? $GLOBALS['_lang']['error_no_privileges'] : 'You do not have permission to use the Backup Manager.'))), 0, $evbVersion);
}

// ------------------------------------------------------------------ settings
$evbModuleId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$evbCfg = array(
    'backup_dir'  => isset($backup_dir) ? (string)$backup_dir : '_evobackup_archives/',
    'extract_dir' => isset($extract_dir) ? (string)$extract_dir : '_extract/',
    'zip_t_limit' => isset($zip_t_limit) ? (string)$zip_t_limit : '600',
    'zip_m_limit' => isset($zip_m_limit) ? (string)$zip_m_limit : '256M',
    'db_t_limit'  => isset($db_t_limit) ? (string)$db_t_limit : '600',
    'db_m_limit'  => isset($db_m_limit) ? (string)$db_m_limit : '256M',
    'dump_logs'   => (isset($dump_logs) && ($dump_logs === 'true' || $dump_logs === '1')),
    'sql_gzip'    => isset($sql_gzip) && $sql_gzip === 'yes' && function_exists('gzopen'),
    'extra_tables' => isset($extra_tables) ? (string)$extra_tables : '',
    'keep_zip'    => isset($keep_zip) ? max(0, (int)$keep_zip) : 0,
    'keep_sql'    => isset($keep_sql) ? max(0, (int)$keep_sql) : 0,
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
$evbTabs = array(
    'backup' => array('fa-download', $evbLang['tab_backup']),
    'zip'    => array('fa-file-archive-o', $evbLang['TabManageBackup']),
    'sql'    => array('fa-database', $evbLang['TabMODxBackup']),
    'help'   => array('fa-book', $evbLang['help']),
);
$evbTab = isset($_GET['evb_tab']) && is_string($_GET['evb_tab']) && isset($evbTabs[$_GET['evb_tab']]) ? $_GET['evb_tab'] : 'backup';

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

// what goes into the archives
$evbArchiver = new EvoBackupArchiver($evbBase, array(
    'exclude' => array($evbBackupDir !== $evbBase ? $evbBackupDir : '', $evbExtractDir !== $evbBase ? $evbExtractDir : ''),
    // Evo 3 does not start without these folders: added empty
    'empty'   => $evbCore === '' ? array() : array_map(function ($d) use ($evbBase, $evbCore) {
        return $evbBase . $evbCore . '/storage/' . $d;
    }, EvoBackupArchiver::$storageDirs),
    'sql_dir' => $evbSqlDir,
));
$evbItems = evb_items($evbBase, $evbCore, $evbCfg['custom'], array($evbBackupDir, $evbExtractDir));

// files left by an interrupted backup: deleted as soon as nothing is running
if (!count($evbDirErrors) && ($evbLock = evb_lock($evbBackupDir))) {
    if ($evbLock !== true) {
        evb_clean_partials(array($evbBackupDir, $evbSqlDir));
        // nothing is running, but the last operation never ended: killed by the server
        if (evb_lock_mark($evbLock, false)) {
            $evbMessages[] = array('alert', evb_h($evbLang['stopped']));
        }
    }
    evb_unlock($evbLock);
}

// the 1.4 installer does not read @icon: the module sets its own icon while it has none
if ($evbModuleId > 0) {
    $evbTable = $modx->getFullTableName('site_modules');
    $evbIcon = $modx->db->getValue($modx->db->select('icon', $evbTable, 'id=' . $evbModuleId));
    if (trim((string)$evbIcon) === '') {
        $modx->db->update(array('icon' => 'fa fa-download'), $evbTable, 'id=' . $evbModuleId);
    }
}

// database: MySQL / MariaDB only (Evo 3 can also run on PostgreSQL or SQLite)
$dbCfg = evb_db_config($modx);
$dbSupported = in_array($dbCfg['driver'], array('mysql', 'mariadb'), true);

// tables without the prefix of the site: name => size, and the ones of the configuration
$evbTables = array();
if ($dbSupported && ($evbTab === 'backup' || $evbTab === 'sql') && !isset($_GET['evb_dl']) && !isset($_GET['evb_sizes'])) {
    try {
        $evbDumper = new EvoBackupDumper($dbCfg);
        $evbTables = $evbDumper->getOtherTables();
    } catch (Throwable $e) {
        $evbMessages[] = array('alert', evb_h($e->getMessage()));
    }
}
$evbTablesOn = evb_match_tables($evbCfg['extra_tables'], array_keys($evbTables));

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

// ------------------------------------------------------------------ size of the folders (GET, JSON)
if (isset($_GET['evb_sizes'])) {
    evb_session_close();
    $sizes = array();
    $deadline = microtime(true) + 20;
    foreach ($evbItems as $items) {
        foreach ($items as $path => $item) {
            if ($item['link']) {
                continue;
            }
            $sum = array(0, 0);
            foreach (evb_item_paths(array((string)$path), $evbBase) as $p) {
                $size = $evbArchiver->measure($p, $deadline);
                if ($size === null) {
                    break 3; // too many files: the page shows the sizes read so far
                }
                $sum[0] += $size[0];
                $sum[1] += $size[1];
            }
            $sizes[$path] = array($sum[0], $sum[1], evb_size($sum[0]));
        }
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($sizes, JSON_FORCE_OBJECT | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// ------------------------------------------------------------------ actions (POST)
$opcode = isset($_POST['opcode']) ? (string)$_POST['opcode'] : '';
if ($opcode !== '') {
    $result = array();
    if (!isset($_POST['evb_token']) || !is_string($_POST['evb_token']) || !hash_equals($evbToken, $_POST['evb_token'])) {
        $result[] = array('alert', evb_h($evbLang['invalid_request']));
    } elseif (count($evbDirErrors)) {
        $result[] = array('alert', implode('<br>', $evbDirErrors));
    } elseif (!($evbLock = evb_lock($evbBackupDir, 3))) {
        $result[] = array('alert', evb_h($evbLang['busy']));
    } else {
        // long operations: the other pages of the manager must not wait, and
        // leaving the page must not stop them
        ignore_user_abort(true);
        evb_lock_mark($evbLock, true);
        $evbSession = evb_session_close();
        $filename = isset($_POST['filename']) ? (string)$_POST['filename'] : '';
        $skipData = $evbCfg['dump_logs'] ? array() : array($dbCfg['prefix'] . 'event_log', $dbCfg['prefix'] . 'manager_log');
        $username = isset($_SESSION['mgrShortname']) ? (string)$_SESSION['mgrShortname'] : '';
        $userSlug = trim(preg_replace('/[^a-zA-Z0-9_-]+/', '_', $username), '_');

        $note = evb_note(isset($_POST['note']) && is_string($_POST['note']) ? $_POST['note'] : '');
        // the page with the list sends its choice, the other one uses the configuration
        $extraTables = $evbTablesOn;
        if (isset($_POST['tables_shown'])) {
            $extraTables = isset($_POST['tables']) && is_array($_POST['tables']) ? array_filter($_POST['tables'], 'is_string') : array();
        }
        $dumpOptions = array(
            'extra'       => $extraTables,
            'skip_data'   => $skipData,
            'live'        => array($dbCfg['prefix'] . 'active_users', $dbCfg['prefix'] . 'active_user_locks', $dbCfg['prefix'] . 'active_user_sessions'),
            'generator'   => $evbSiteTitle,
            'note'        => $note,
            'description' => 'EvoBackup ' . $evbVersion . ' - ' . $username,
        );
        $sqlExt = $evbCfg['sql_gzip'] ? '.sql.gz' : '.sql';
        // a time or memory limit stops PHP without exceptions: here the partial files
        // are deleted and the page comes back with a message
        $partial = '';
        $evbDone = false;
        register_shutdown_function(function () use (&$partial, &$evbDone, $evbLock, $evbBackupDir, $evbSqlDir, $evbUrl, $evbTab) {
            if ($evbDone || $partial === '') {
                return;
            }
            evb_clean_partials(array($evbBackupDir, $evbSqlDir));
            evb_unlock($evbLock);
            if (!headers_sent()) {
                while (ob_get_level() > 0) {
                    @ob_end_clean();
                }
                header('Location: ' . $evbUrl . '&evb_tab=' . $evbTab, true, 302);
            }
        });

        switch ($opcode) {
            // ---------------------------------------------- files (+ database) archive
            case 'generate':
                if (!class_exists('ZipArchive')) {
                    $result[] = array('alert', evb_h($evbLang['zip_missing']));
                    break;
                }
                evb_raise_limits($evbCfg['zip_t_limit'], $evbCfg['zip_m_limit']);
                $selected = evb_selected_items(isset($_POST['items']) ? $_POST['items'] : array(), $evbItems);
                $withDb = !empty($_POST['dumpdbase']) && $dbSupported;
                if (!count($selected)) {
                    $result[] = array('alert', evb_h($evbLang['nothing_selected']));
                    break;
                }
                $stamp = date('Y-m-d-His');
                $archive = evb_unique_name($evbBackupDir, $evbSiteName . '_' . $stamp . ($withDb ? '_db' : '') . '.zip');
                $extra = array();
                $tmpSql = '';
                $dbStats = null;
                try {
                    if ($withDb) {
                        evb_raise_limits($evbCfg['db_t_limit'], $evbCfg['db_m_limit']);
                        $tmpSql = $evbBackupDir . 'evb_' . bin2hex(random_bytes(6)) . '.sql.part';
                        $partial = $tmpSql;
                        $dumper = new EvoBackupDumper($dbCfg);
                        $dbStats = $dumper->dumpToFile($tmpSql, $dumpOptions);
                        $extra[$evbSiteName . '_' . $stamp . '.sql'] = $tmpSql;
                        evb_raise_limits($evbCfg['zip_t_limit'], $evbCfg['zip_m_limit']);
                    }
                    $info = array(
                        'evobackup' => $evbVersion,
                        'evo'       => (string)evb_cfg($modx, 'settings_version'),
                        'type'      => evb_preset($selected, $evbItems),
                        'note'      => $note,
                        'user'      => $username,
                        'db'        => $dbStats ? array('tables' => $dbStats['tables'], 'rows' => $dbStats['rows'], 'extra' => array_slice($dbStats['extra'], 0, 300)) : null,
                        'items'     => array_slice($selected, 0, 300),
                    );
                    $partial = $evbBackupDir . $archive . '.part';
                    $zipStats = $evbArchiver->create($evbBackupDir . $archive, evb_item_paths($selected, $evbBase), $extra, function ($files) use ($info) {
                        $info['files'] = $files;
                        return json_encode($info, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
                    });
                    if ($tmpSql !== '') {
                        @unlink($tmpSql);
                    }
                    $lines = array(evb_ph($evbLang['backup_summary'], array('files' => $zipStats['files'], 'size' => evb_size($zipStats['bytes']))));
                    if ($dbStats) {
                        $lines[] = 'Database: ' . evb_ph($evbLang['db_summary'], array('tables' => $dbStats['tables'], 'rows' => $dbStats['rows'], 'size' => evb_size($dbStats['bytes'])));
                    }
                    if (count($zipStats['skipped'])) {
                        $lines[] = $evbLang['files_skipped'] . ': ' . implode(', ', array_slice($zipStats['skipped'], 0, 50)) . (count($zipStats['skipped']) > 50 ? ' ...' : '');
                    }
                    $result[] = array('success', evb_done_message($withDb ? $evbLang['backupzip_successful'] : $evbLang['backup_successful'], $evbUrl, $archive, 'zip', $lines, $evbLang));
                    evb_db_alive($modx);
                    $modx->logEvent(0, 1, 'Archive created: ' . evb_h($archive) . ' (' . $zipStats['files'] . ' files, ' . evb_size($zipStats['bytes']) . ')', 'EvoBackup');
                    $old = evb_retention($evbBackupDir, 'zip', $evbCfg['keep_zip'], $archive);
                    if (count($old)) {
                        $result[] = array('success', evb_h($evbLang['retention_done']) . ': ' . evb_h(implode(', ', $old)));
                        $modx->logEvent(0, 1, 'Old backups deleted: ' . evb_h(implode(', ', $old)), 'EvoBackup');
                    }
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
                $partial = '';
                break;

            // ---------------------------------------------- database only
            case 'onlydbase':
                if (!$dbSupported) {
                    $result[] = array('alert', evb_h(evb_ph($evbLang['db_driver_unsupported'], array('driver' => $dbCfg['driver']))));
                    break;
                }
                evb_raise_limits($evbCfg['db_t_limit'], $evbCfg['db_m_limit']);
                $sqlName = evb_unique_name($evbSqlDir, date('Y-m-d_H-i-s') . '_evobackup' . ($userSlug !== '' ? '_' . $userSlug : '') . $sqlExt);
                try {
                    $partial = $evbSqlDir . 'evb_' . bin2hex(random_bytes(6)) . $sqlExt . '.part';
                    $dumper = new EvoBackupDumper($dbCfg);
                    $dbStats = $dumper->dumpToFile($partial, $dumpOptions);
                    if (!@rename($partial, $evbSqlDir . $sqlName)) {
                        throw new RuntimeException('Unable to rename the temporary file to ' . $sqlName);
                    }
                    $partial = '';
                    $result[] = array('success', evb_done_message($evbLang['backupdb_successful'], $evbUrl, $sqlName, 'sql', array(
                        evb_ph($evbLang['db_summary'], array('tables' => $dbStats['tables'], 'rows' => $dbStats['rows'], 'size' => evb_size($dbStats['bytes']))),
                    ), $evbLang));
                    evb_db_alive($modx);
                    $modx->logEvent(0, 1, 'Database backup created: ' . evb_h($sqlName) . ' (' . evb_size($dbStats['bytes']) . ')', 'EvoBackup');
                    $old = evb_retention($evbSqlDir, 'sql', $evbCfg['keep_sql'], $sqlName);
                    if (count($old)) {
                        $result[] = array('success', evb_h($evbLang['retention_done']) . ': ' . evb_h(implode(', ', $old)));
                        $modx->logEvent(0, 1, 'Old backups deleted: ' . evb_h(implode(', ', $old)), 'EvoBackup');
                    }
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
                $names = $filename !== '' ? array($filename) : (isset($_POST['files']) && is_array($_POST['files']) ? array_unique(array_filter($_POST['files'], 'is_string')) : array());
                $deleted = array();
                foreach ($names as $name) {
                    $file = evb_safe_file($dir, $name, $type);
                    if ($file === false) {
                        $result[] = array('alert', evb_h($evbLang['invalid_file']) . ': <b>' . evb_h($name) . '</b>');
                    } elseif (@unlink($dir . $file)) {
                        $deleted[] = $file;
                    } else {
                        $result[] = array('alert', evb_h($evbLang['file']) . ' <b>' . evb_h($file) . '</b> ' . evb_h($evbLang['is_not_writable']));
                    }
                }
                if (count($deleted)) {
                    $result[] = array('success', evb_h($evbLang['deleted']) . ': ' . evb_h(implode(', ', $deleted)));
                    $modx->logEvent(0, 1, 'Deleted: ' . evb_h(implode(', ', $deleted)), 'EvoBackup');
                } elseif (!count($names)) {
                    $result[] = array('alert', evb_h($evbLang['invalid_file']));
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
                        $result[] = array('success', '<b>' . evb_h($evbLang['archive_extracted']) . '</b><br />' . evb_h($file) . ' &rarr; ' . evb_h($target));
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
                // 1. the whole file is checked while the database is still untouched
                $importer = new EvoBackupImporter();
                try {
                    $check = $importer->inspect($evbSqlDir . $file, $dbCfg['prefix']);
                } catch (Throwable $e) {
                    $check = array('error' => 'incomplete', 'table' => '');
                }
                if ($check['error'] !== '') {
                    $result[] = array('alert', '<b>' . evb_h($file) . '</b><br />'
                        . evb_h(evb_ph($evbLang['restore_' . $check['error']], array('table' => $check['table'], 'prefix' => $dbCfg['prefix'])))
                        . '<br />' . evb_h($evbLang['restore_untouched']));
                    break;
                }
                // tables outside this site: only the ones the user has seen by name
                $agreed = isset($_POST['tables_ok']) && is_string($_POST['tables_ok']) ? json_decode($_POST['tables_ok'], true) : null;
                if (count(array_diff($check['others'], is_array($agreed) ? array_filter($agreed, 'is_string') : array()))) {
                    $result[] = array('alert', '<b>' . evb_h($file) . '</b><br />'
                        . evb_h(evb_ph($evbLang['restore_tables'], array('tables' => implode(', ', $check['others'])))) . '<br />' . evb_h($evbLang['restore_untouched'])
                        . '<br /><button type="submit" form="evbList" class="btn btn-sm btn-secondary" name="opcode" value="restoresql" data-file="' . evb_h($file) . '" data-tables="' . evb_h(json_encode($check['others'])) . '"><i class="fa fa-undo"></i> ' . evb_h($evbLang['b_restore']) . '</button>');
                    break;
                }
                // 2. safety backup of the current database
                $safetyName = evb_unique_name($evbSqlDir, date('Y-m-d_H-i-s') . '_evobackup_before-restore' . $sqlExt);
                try {
                    $partial = $evbSqlDir . 'evb_' . bin2hex(random_bytes(6)) . $sqlExt . '.part';
                    $dumper = new EvoBackupDumper($dbCfg);
                    $dumper->dumpToFile($partial, array_merge($dumpOptions, array(
                        'extra'       => $check['others'],
                        'note'        => '',
                        'description' => 'EvoBackup ' . $evbVersion . ' - before restoring ' . $file,
                    )));
                    if (!@rename($partial, $evbSqlDir . $safetyName)) {
                        throw new RuntimeException('Unable to rename the temporary file to ' . $safetyName);
                    }
                    $partial = '';
                } catch (Throwable $e) {
                    evb_db_alive($modx);
                    $result[] = array('alert', evb_h($evbLang['restore_safety_failed']) . ': ' . evb_h($e->getMessage()));
                    break;
                }
                // 3. import with its own connection; the settings that depend on the
                //    server are kept (same as the Backup Manager of Evo)
                try {
                    $conn = EvoBackupDumper::open($dbCfg);
                } catch (Throwable $e) {
                    $result[] = array('alert', evb_h($e->getMessage()));
                    break;
                }
                $keep = evb_get_path_settings($conn, $dbCfg['prefix']);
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
                    $result[] = array('success', '<b>' . evb_h($evbLang['db_extracted']) . '</b><br />' . evb_h($file) . ' - '
                        . evb_h($evbLang['restore_statements']) . ': ' . (int)$res['statements'] . '<br />' . evb_h($evbLang['restore_safety']) . ': ' . evb_h($safetyName));
                    $modx->logEvent(0, 1, 'Database restored from ' . evb_h($file) . ' (' . (int)$res['statements'] . ' statements)', 'EvoBackup');
                }
                break;
        }
        $evbDone = true;
        evb_session_open($evbSession);
        evb_lock_mark($evbLock, false);
        evb_unlock($evbLock);
    }
    // POST -> redirect -> GET: reloading the page does not repeat the action
    $_SESSION['evobackup_messages'] = $result;
    evb_redirect($evbUrl . '&evb_tab=' . $evbTab);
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
include $evbPath . 'includes/' . (in_array($evbTab, array('backup', 'help'), true) ? $evbTab : 'files') . '.view.php';
$evbBody = ob_get_clean();

return evb_page($modx, $evbLang, $evbBody, $evbMessages, $evbModuleId, $evbVersion, $evbUrl, $evbTab, $evbTabs);
