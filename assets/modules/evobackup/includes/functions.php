<?php
/**
 * EvoBackup - helper functions
 */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die();
}

if (!function_exists('evb_h')) {

    /**
     * @param mixed $s
     * @return string
     */
    function evb_h($s)
    {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Site setting, Evolution 1.4 ($modx->config) and 3.x (getConfig())
     *
     * @param object $modx
     * @param string $name
     * @param mixed $default
     * @return mixed
     */
    function evb_cfg($modx, $name, $default = '')
    {
        if (method_exists($modx, 'getConfig')) {
            // 1.4: value of $modx->config or false; 3.x: also core/custom/config/cms/settings
            $v = $modx->getConfig($name);
        } elseif (isset($modx->config) && is_array($modx->config)) {
            $v = isset($modx->config[$name]) ? $modx->config[$name] : null;
        } else {
            $v = null;
        }
        return ($v === null || $v === false || $v === '') ? $default : $v;
    }

    /**
     * Database connection settings, Evolution 1.4 (DBAPI) and 3.x (Laravel connection)
     *
     * @param object $modx
     * @return array driver, host, port, socket, user, pass, dbase, charset, prefix
     */
    function evb_db_config($modx)
    {
        $db = method_exists($modx, 'getDatabase') ? $modx->getDatabase() : $modx->db;
        // 3.x: Laravel connection (its $config has other keys: username, database...)
        if (!method_exists($db, 'getConfig') && isset($db->config) && is_array($db->config) && isset($db->config['host'])) {
            // 1.4.x
            return array(
                'driver'  => 'mysql',
                'host'    => (string)$db->config['host'],
                'port'    => '',
                'socket'  => '',
                'user'    => (string)$db->config['user'],
                'pass'    => (string)$db->config['pass'],
                'dbase'   => trim((string)$db->config['dbase'], '`'),
                'charset' => (string)$db->config['charset'],
                'prefix'  => (string)$db->config['table_prefix'],
            );
        }
        // 3.x
        $get = function ($k) use ($db) {
            $v = $db->getConfig($k);
            return ($v === null) ? '' : (string)$v;
        };
        return array(
            'driver'  => strtolower($get('driver')),
            'host'    => $get('host'),
            'port'    => $get('port'),
            'socket'  => $get('unix_socket'),
            'user'    => $get('username'),
            'pass'    => $get('password'),
            'dbase'   => $get('database'),
            'charset' => $get('charset'),
            'prefix'  => $get('prefix'),
        );
    }

    /**
     * After a long operation (zip, dump, restore) the connection of Evo may have
     * been closed by the server (wait_timeout: "MySQL server has gone away").
     * Checks it and, if lost, makes Evo reconnect before the next query
     * (logEvent, clearCache...).
     *
     * @param object $modx
     */
    function evb_db_alive($modx)
    {
        // Evo 1.4: DBAPI with mysqli in $modx->db->conn, query() reconnects when conn is null
        if (isset($modx->db) && is_object($modx->db) && property_exists($modx->db, 'conn')) {
            $conn = $modx->db->conn;
            if ($conn instanceof mysqli) {
                $ok = false;
                try {
                    $rs = @$conn->query('SELECT 1');
                    $ok = ($rs !== false);
                    if ($rs instanceof mysqli_result) {
                        $rs->free();
                    }
                } catch (Throwable $e) {
                    $ok = false;
                }
                if (!$ok) {
                    try {
                        @$conn->close();
                    } catch (Throwable $e) {
                    }
                    $modx->db->conn = null;
                }
            }
            return;
        }
        // Evo 3: Laravel connection
        try {
            $db = method_exists($modx, 'getDatabase') ? $modx->getDatabase() : null;
            if ($db && method_exists($db, 'getConnection')) {
                $connection = $db->getConnection();
                try {
                    $connection->select('SELECT 1');
                } catch (Throwable $e) {
                    $connection->reconnect();
                }
            }
        } catch (Throwable $e) {
        }
    }

    /**
     * Manager language → language file
     * Evo 1.4: english, english-british, italian, german, spanish(-utf8), francais(-utf8),
     *          nederlands(-utf8), russian(-UTF8), ukrainian
     * Evo 3.x: en, it, de, es, fr, nl, ru, uk
     *
     * @param string $language
     * @return string
     */
    function evb_lang_name($language)
    {
        $language = strtolower(trim((string)$language));
        $language = preg_replace('/-utf-?8$/', '', $language);
        $map = array(
            'en' => 'english', 'english-british' => 'english', 'it' => 'italian', 'de' => 'german',
            'es' => 'spanish', 'fr' => 'francais', 'french' => 'francais', 'nl' => 'nederlands',
            'dutch' => 'nederlands', 'ru' => 'russian', 'uk' => 'ukrainian', 'ua' => 'ukrainian',
        );
        return isset($map[$language]) ? $map[$language] : $language;
    }

    /**
     * Language strings: english first, then the manager language
     * (missing strings stay in english). Does not touch the global $_lang.
     *
     * @param string $dir
     * @param string $language
     * @return array
     */
    function evb_load_lang($dir, $language)
    {
        $_lang = array();
        include $dir . 'english.php';
        $language = preg_replace('/[^a-z0-9_-]/i', '', evb_lang_name($language));
        if ($language !== '' && $language !== 'english' && is_file($dir . $language . '.php')) {
            include $dir . $language . '.php';
        }
        return $_lang;
    }

    /**
     * @param string $tpl
     * @param array $ph
     * @return string
     */
    function evb_ph($tpl, array $ph)
    {
        foreach ($ph as $k => $v) {
            $tpl = str_replace('[+' . $k . '+]', (string)$v, $tpl);
        }
        return $tpl;
    }

    /**
     * @param int $bytes
     * @return string
     */
    function evb_size($bytes)
    {
        $u = array('B', 'KB', 'MB', 'GB', 'TB');
        $i = 0;
        $bytes = (float)$bytes;
        while ($bytes >= 1024 && $i < count($u) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, $i ? 1 : 0) . ' ' . $u[$i];
    }

    /**
     * Resolves a directory setting.
     * - empty                     → site root
     * - absolute existing path    → as is (it can be outside the document root)
     * - anything else             → relative to the site root
     *   (1.3.x setting "/_evobackup_archives/" → <base_path>_evobackup_archives/)
     *
     * @param string $value
     * @param string $base with trailing slash
     * @return string with trailing slash
     */
    function evb_resolve_dir($value, $base)
    {
        $v = trim(str_replace('\\', '/', (string)$value));
        $trimmed = trim($v, '/');
        if ($trimmed === '' || $trimmed === '.') {
            return $base;
        }
        $isAbs = ($v[0] === '/' || preg_match('~^[A-Za-z]:/~', $v));
        if ($isAbs && is_dir($v)) {
            $real = realpath($v);
            $v = ($real !== false) ? str_replace('\\', '/', $real) : $v;
            return rtrim($v, '/') . '/';
        }
        $path = $base . ltrim(preg_replace('~^[A-Za-z]:~', '', $v), '/');
        $real = realpath($path);
        if ($real !== false) {
            $path = str_replace('\\', '/', $real);
        }
        return rtrim($path, '/') . '/';
    }

    /**
     * Creates the directory if missing and protects it from direct web access.
     *
     * @param string $dir
     * @param string $base
     * @return string error message, '' if ok
     */
    function evb_prepare_dir($dir, $base)
    {
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return 'Unable to create the directory <b>' . evb_h($dir) . '</b>';
        }
        if (!is_writable($dir)) {
            return 'The directory <b>' . evb_h($dir) . '</b> is not writable';
        }
        // never write .htaccess in the site root
        if (rtrim($dir, '/') !== rtrim($base, '/')) {
            if (!is_file($dir . '.htaccess')) {
                @file_put_contents($dir . '.htaccess', "# EvoBackup: no direct access\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n");
            }
            if (!is_file($dir . 'index.html')) {
                @file_put_contents($dir . 'index.html', '');
            }
        }
        return '';
    }

    /**
     * Returns the file name only if it is a plain name with the right
     * extension and the file exists in $dir. No paths, no "..".
     *
     * @param string $dir
     * @param string $name
     * @param string $ext zip|sql
     * @return string|false
     */
    function evb_safe_file($dir, $name, $ext)
    {
        $pattern = ($ext === 'sql') ? '\.sql(\.gz)?' : '\.' . preg_quote($ext, '/');
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*' . $pattern . '$/', $name)) {
            return false;
        }
        if (strpos($name, '..') !== false || basename($name) !== $name) {
            return false;
        }
        return is_file($dir . $name) ? $name : false;
    }

    /**
     * $name, or $name with _1, _2... before the extension if it already exists
     *
     * @param string $dir
     * @param string $name
     * @return string
     */
    function evb_unique_name($dir, $name)
    {
        if (!file_exists($dir . $name)) {
            return $name;
        }
        $dot = strpos($name, '.');
        $stem = ($dot === false) ? $name : substr($name, 0, $dot);
        $ext = ($dot === false) ? '' : substr($name, $dot);
        $i = 1;
        while (file_exists($dir . $stem . '_' . $i . $ext)) {
            $i++;
        }
        return $stem . '_' . $i . $ext;
    }

    /**
     * Files of $dir with extension $ext, newest first
     *
     * @param string $dir
     * @param string $ext
     * @return array name, size, time
     */
    function evb_list_files($dir, $ext)
    {
        $list = array();
        if (!is_dir($dir)) {
            return $list;
        }
        foreach ((array)@scandir($dir) as $f) {
            if ($f === '.' || $f === '..' || evb_safe_file($dir, $f, $ext) === false) {
                continue;
            }
            $list[] = array('name' => $f, 'size' => (int)filesize($dir . $f), 'time' => (int)filemtime($dir . $f));
        }
        usort($list, function ($a, $b) {
            return $b['time'] - $a['time'];
        });
        return $list;
    }

    /**
     * Raises time and memory limits (memory is never lowered)
     *
     * @param string $time seconds
     * @param string $memory ie 256M
     */
    function evb_raise_limits($time, $memory)
    {
        $time = (int)$time;
        if ($time > 0 && function_exists('set_time_limit')) {
            @set_time_limit($time);
        }
        $want = evb_bytes($memory);
        $cur = evb_bytes(ini_get('memory_limit'));
        if ($want > 0 && $cur !== -1 && $want > $cur) {
            @ini_set('memory_limit', (string)$memory);
        }
    }

    /**
     * @param string $v ie 128M, -1
     * @return int
     */
    function evb_bytes($v)
    {
        $v = trim((string)$v);
        if ($v === '' ) {
            return 0;
        }
        if ($v === '-1') {
            return -1;
        }
        $n = (int)$v;
        switch (strtolower(substr($v, -1))) {
            case 'g':
                $n *= 1024;
            // no break
            case 'm':
                $n *= 1024;
            // no break
            case 'k':
                $n *= 1024;
        }
        return $n;
    }

    /**
     * Absolute paths selected in the form
     *
     * @param array $post
     * @param string $base
     * @param array $custom customfold1..5 values
     * @param string $core Evo 3 core folder relative to the site root ('' on 1.4)
     * @return array
     */
    function evb_selected_paths(array $post, $base, array $custom, $core = '')
    {
        $mgr = defined('MGR_DIR') ? MGR_DIR : 'manager';
        $paths = array();
        $on = function ($name) use ($post) {
            return !empty($post[$name]);
        };

        // assets
        if ($on('dumpassets')) {
            $paths[] = $base . 'assets';
        } else {
            $paths[] = $base . 'assets/index.html';
            $assets = array(
                'dumpthumbs' => '.thumbs', 'dumpbackup' => 'backup', 'dumpcache' => 'cache',
                'dumpdocs' => 'docs', 'dumpexport' => 'export', 'dumpfiles' => 'files',
                'dumpimages' => 'images', 'dumpimport' => 'import', 'dumpjs' => 'js',
                'dumplib' => 'lib', 'dumpmodules' => 'modules', 'dumpplugins' => 'plugins',
                'dumpsite' => 'site', 'dumpsnippets' => 'snippets', 'dumptemplates' => 'templates',
                'dumptvs' => 'tvs',
            );
            foreach ($assets as $field => $dir) {
                if ($on($field)) {
                    $paths[] = $base . 'assets/' . $dir;
                }
            }
        }

        // manager
        if ($on('dumpmanager')) {
            $paths[] = $base . $mgr;
        } else {
            $manager = array(
                'dumpconfig' => 'includes/config.inc.php', 'dumpthemes' => 'media/style',
                'dumpmanhtaccess' => '.htaccess', 'dumpmactions' => 'actions',
                'dumpmframes' => 'frames', 'dumpmincludes' => 'includes',
                'dumpmmedia' => 'media', 'dumpmprocessors' => 'processors',
            );
            foreach ($manager as $field => $p) {
                if ($on($field)) {
                    $paths[] = $base . $mgr . '/' . $p;
                }
            }
        }

        // Evo 3: core (storage is always excluded by the archiver), Blade views, .env
        if ($core !== '') {
            if ($on('dumpcore')) {
                $paths[] = $base . $core;
            } elseif ($on('dumpcoreconfig')) {
                $paths[] = $base . $core . '/config';
                $paths[] = $base . $core . '/custom';
                $paths[] = $base . $core . '/composer.json';
                $paths[] = $base . $core . '/composer.lock';
            }
            if ($on('dumpcoreconfig') || $on('dumpcore')) {
                $paths[] = $base . '.env';
                $paths[] = $base . 'config.php';
            }
            if ($on('dumpviews')) {
                $paths[] = $base . 'views';
            }
        }

        // root files
        $root = array('dumpindex' => 'index.php', 'dumphtaccess' => '.htaccess', 'dumprobots' => 'robots.txt');
        foreach ($root as $field => $p) {
            if ($on($field)) {
                $paths[] = $base . $p;
            }
        }

        // custom files and folders: only inside the site root
        $realBase = rtrim(str_replace('\\', '/', (string)realpath($base)), '/') . '/';
        foreach ($custom as $i => $rel) {
            if ($rel === '' || !$on('dumpcustomfold' . $i)) {
                continue;
            }
            $real = realpath($base . ltrim(str_replace('\\', '/', $rel), '/'));
            if ($real === false) {
                continue;
            }
            $real = str_replace('\\', '/', $real);
            if ($real . '/' === $realBase || strpos($real, $realBase) === 0) {
                $paths[] = $real;
            }
        }

        $existing = array();
        foreach ($paths as $p) {
            if (file_exists($p)) {
                $existing[] = $p;
            }
        }
        return array_values(array_unique($existing));
    }

    /**
     * Sends a file and stops the script
     *
     * @param string $path
     * @param string $name
     */
    function evb_send_file($path, $name)
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
        if (substr($name, -4) === '.zip') {
            $ctype = 'application/zip';
        } elseif (substr($name, -3) === '.gz') {
            $ctype = 'application/gzip';
        } else {
            $ctype = 'application/sql';
        }
        header('Content-Type: ' . $ctype);
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($path));
        header('Content-Transfer-Encoding: binary');
        header('Cache-Control: private, no-store, must-revalidate');
        header('Pragma: private');
        header('Expires: 0');
        header('X-Content-Type-Options: nosniff');
        $fh = fopen($path, 'rb');
        if ($fh) {
            while (!feof($fh)) {
                echo fread($fh, 1048576);
                flush();
            }
            fclose($fh);
        }
        exit;
    }

    /**
     * @param string $url
     */
    function evb_redirect($url)
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (!headers_sent()) {
            header('Location: ' . $url);
        } else {
            echo '<script>document.location.href=' . json_encode($url) . ';</script>';
        }
        exit;
    }

    /**
     * @param string $moduleUrl
     * @param string $file
     * @param string $type
     * @return string
     */
    function evb_download_url($moduleUrl, $file, $type)
    {
        return $moduleUrl . '&evb_type=' . $type . '&evb_dl=' . rawurlencode($file);
    }

    /**
     * @return string
     */
    function evb_download_box($moduleUrl, $file, $type, $dir, array $l)
    {
        $url = evb_download_url($moduleUrl, $file, $type);
        return '<strong><a class="textlink" href="' . evb_h($url) . '">' . evb_h($dir . $file) . '</a></strong><br /><br />'
            . '<span class="actionButtons evobkpbuttons"><a href="' . evb_h($url) . '"><i class="fa fa-download"></i> ' . evb_h($l['download_backup']) . '</a></span>';
    }

    /**
     * Email with the download link (through the manager, login required)
     *
     * @return array message
     */
    function evb_send_email($modx, array $cfg, array $l, $moduleId, $file, $type, $evo3 = false)
    {
        $to = array();
        foreach (explode(',', $cfg['SendTo']) as $a) {
            $a = trim($a);
            if ($a !== '' && filter_var($a, FILTER_VALIDATE_EMAIL)) {
                $to[] = $a;
            }
        }
        $cc = array();
        foreach (explode(',', $cfg['SendToCC']) as $a) {
            $a = trim($a);
            if ($a !== '' && filter_var($a, FILTER_VALIDATE_EMAIL)) {
                $cc[] = $a;
            }
        }
        if (!count($to)) {
            return array('alert', evb_h($l['email_failed']) . ' "' . evb_h($cfg['SendTo']) . '"');
        }
        if (defined('EVO_MANAGER_URL')) {
            $managerUrl = EVO_MANAGER_URL;
        } elseif (defined('MODX_MANAGER_URL')) {
            $managerUrl = MODX_MANAGER_URL;
        } else {
            $managerUrl = rtrim((string)evb_cfg($modx, 'site_url'), '/') . '/' . MGR_DIR . '/';
        }
        // Evo 3 rejects a=112 links without the CSRF token of the session: link to the manager
        $link = $evo3 ? $managerUrl : $managerUrl . evb_download_url('index.php?a=112&id=' . (int)$moduleId, $file, $type);
        $linkText = $evo3 ? $l['email_open_module'] : $l['download_link'];
        $siteName = (string)evb_cfg($modx, 'site_name');
        $subject = str_replace(array("\r", "\n"), ' ', $siteName . ' ' . $cfg['emSubject']);
        $body = '<h1>' . evb_h($l['backup_successful']) . '</h1>'
            . '<p>' . evb_h($siteName) . ': <b>' . evb_h($file) . '</b></p>'
            . '<p><a href="' . evb_h($link) . '">' . evb_h($linkText) . '</a></p>';
        $params = array('to' => implode(',', $to), 'subject' => $subject, 'body' => $body);
        if (count($cc)) {
            $params['cc'] = implode(',', $cc);
        }
        try {
            $ok = $modx->sendmail($params);
        } catch (Throwable $e) {
            $ok = false;
        }
        return $ok
            ? array('success', '<i class="fa fa-envelope"></i> ' . evb_h($l['email_sent']) . ' ' . evb_h(implode(', ', $to)))
            : array('alert', evb_h($l['email_failed']) . ' ' . evb_h(implode(', ', $to)));
    }

    /**
     * Settings kept after a restore (same list as the Backup Manager of Evo)
     *
     * @param mysqli $conn
     * @param string $prefix
     * @return array
     */
    function evb_get_path_settings($conn, $prefix)
    {
        $keep = array();
        $tbl = '`' . str_replace('`', '``', $prefix . 'system_settings') . '`';
        try {
            $rs = $conn->query("SELECT setting_name, setting_value FROM {$tbl} WHERE setting_name IN ('rb_base_dir','filemanager_path','site_url','base_url')");
            if ($rs instanceof mysqli_result) {
                while ($row = $rs->fetch_assoc()) {
                    $keep[$row['setting_name']] = $row['setting_value'];
                }
                $rs->free();
            }
        } catch (Throwable $e) {
        }
        return $keep;
    }

    /**
     * @param mysqli $conn
     * @param string $prefix
     * @param array $keep
     */
    function evb_restore_path_settings($conn, $prefix, array $keep)
    {
        $tbl = '`' . str_replace('`', '``', $prefix . 'system_settings') . '`';
        foreach ($keep as $k => $v) {
            try {
                $conn->query("UPDATE {$tbl} SET setting_value='" . $conn->real_escape_string((string)$v) . "' WHERE setting_name='" . $conn->real_escape_string((string)$k) . "'");
            } catch (Throwable $e) {
            }
        }
    }

    /**
     * Theme mode of the manager (light / dark / darkness...) for the body class,
     * like the manager pages: cookie MODX_themeMode (1.4) or EVO_themeMode (3.x),
     * then the setting manager_theme_mode
     *
     * @param object $modx
     * @return string
     */
    function evb_theme_mode($modx)
    {
        $modes = array('', 'lightness', 'light', 'dark', 'darkness');
        $cookie = defined('EVO_CORE_PATH') ? 'EVO_themeMode' : 'MODX_themeMode';
        $c = isset($_COOKIE[$cookie]) ? (int)$_COOKIE[$cookie] : 0;
        if ($c > 0 && isset($modes[$c])) {
            return $modes[$c];
        }
        $s = (int)evb_cfg($modx, 'manager_theme_mode', 3);
        return ($s > 0 && isset($modes[$s])) ? $modes[$s] : 'dark';
    }

    /**
     * Complete page (head, toolbar, messages, body)
     *
     * @return string
     */
    function evb_page($modx, array $l, $body, array $messages, $moduleId, $version = '')
    {
        $charset = (string)evb_cfg($modx, 'modx_charset', 'UTF-8');
        $theme = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)evb_cfg($modx, 'manager_theme', 'default'));
        $evtOut = $modx->invokeEvent('OnManagerMainFrameHeaderHTMLBlock');
        $headerBlock = is_array($evtOut) ? implode("\n", $evtOut) : '';
        $js = json_encode((string)$l['Processing_Backup']);

        $msgHtml = '';
        foreach ($messages as $m) {
            $class = ($m[0] === 'success') ? 'success' : 'alert';
            $msgHtml .= '<div class="' . $class . '"><span class="closebtn" onclick="this.parentElement.style.display=\'none\';">&times;</span>' . $m[1] . '</div>';
        }
        $config = '';
        if ($moduleId && ($modx->hasPermission('edit_module') || $modx->hasPermission('new_module'))) {
            $config = '<li id="Button6"><a href="index.php?a=108&id=' . (int)$moduleId . '"><i class="fa fa-cog"></i> ' . evb_h($l['settings_module']) . '</a></li>';
        }
        $v = '?v=' . rawurlencode($version);

        return '<!DOCTYPE html>
<html>
<head>
<title>EvoBackup</title>
<meta http-equiv="Content-Type" content="text/html; charset=' . evb_h($charset) . '" />
<link rel="stylesheet" type="text/css" href="media/style/' . $theme . '/style.css" />
<link rel="stylesheet" type="text/css" href="../assets/modules/evobackup/css/style1.3.css' . $v . '" />
<link rel="stylesheet" href="media/style/common/font-awesome/css/font-awesome.min.css" />
<script src="../assets/modules/evobackup/js/jquery.min.js"></script>
<script src="../assets/modules/evobackup/js/tabpane.js"></script>
<script src="../assets/modules/evobackup/js/stupidtable.min.js"></script>
<script src="../assets/modules/evobackup/js/evobackup.js' . $v . '"></script>
<script>var evbProcessing = ' . $js . ';</script>
<style>
/* Evo 1.4 and 3.x load Font Awesome 5 (solid icons need weight 900); FontAwesome = 4.x fallback */
th[data-sort]{cursor:pointer;white-space:nowrap}
th[data-sort]:after{font-family:"Font Awesome 5 Free","FontAwesome";font-weight:900;content:"\f0dc";padding-left:5px;color:#c8c8c8}
th.sorting-desc:after{content:"\f0dd";color:#d9534f}
th.sorting-asc:after{content:"\f0de";color:#d9534f}
</style>
</head>
<body class="' . evb_h(evb_theme_mode($modx)) . '">
' . $headerBlock . '
<h1 class="pagetitle">
  <span class="pagetitle-icon"><i class="fa fa-download"></i></span>
  <span class="pagetitle-text">' . evb_h($l['modulename']) . ($version !== '' ? ' v' . evb_h($version) : '') . '</span>
</h1>
<div id="actions">
  <ul class="actionButtons">
    ' . $config . '
    <li id="Button9"><a href="#" class="all-help"><i class="fa fa-question-circle"></i> ' . evb_h($l['help']) . '</a></li>
    <li id="Button5"><a href="index.php?a=2">' . evb_h($l['close']) . '</a></li>
  </ul>
</div>
<div class="sectionBody">
<div class="message">' . $msgHtml . '</div>
' . $body . '
</div>
</body>
</html>';
    }
}
