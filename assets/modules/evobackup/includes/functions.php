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
        return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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
     * Absolute paths of the old presets (form of EvoBackup 2.0).
     * Not used by the module any more: AutoEvoBackup 2.0.x calls it.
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

        // Evo 3: core (the archiver leaves out cache, logs and sessions), Blade views, .env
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
        evb_session_close(); // the manager stays usable during the download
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
     * PHP keeps the session file locked for the whole request: without closing it
     * every other page of the same user waits for the end of the backup.
     */
    function evb_session_close()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
            return true;
        }
        return false;
    }

    /**
     * Opens the session again, to save the messages.
     *
     * @param bool $closed value returned by evb_session_close()
     */
    function evb_session_open($closed)
    {
        if ($closed && session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
    }

    /**
     * One backup, restore or extraction at a time.
     *
     * @param string $dir
     * @param float $wait seconds
     * @return resource|bool lock to keep until the end, true if locks are not supported, false if busy
     */
    function evb_lock($dir, $wait = 0.0)
    {
        $fh = @fopen($dir . '.evobackup.lock', 'c+');
        if (!$fh) {
            return true;
        }
        $end = microtime(true) + $wait;
        while (true) {
            $busy = 0;
            if (flock($fh, LOCK_EX | LOCK_NB, $busy)) {
                return $fh;
            }
            if (!$busy) {
                return true;
            }
            if (microtime(true) >= $end) {
                fclose($fh);
                return false;
            }
            usleep(100000);
        }
    }

    /**
     * @param resource|bool $lock
     */
    function evb_unlock($lock)
    {
        if (is_resource($lock)) {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * Mark written in the lock file while an operation runs. It stays there only if
     * the server killed the operation. (Not in the session: Evo 3.5 saves it at the
     * end of the request, that a killed operation never reaches.)
     *
     * @param resource|bool $lock
     * @param bool $running
     * @return bool the mark was there
     */
    function evb_lock_mark($lock, $running)
    {
        if (!is_resource($lock)) {
            return false;
        }
        rewind($lock);
        $was = (string)fread($lock, 1) !== '';
        ftruncate($lock, 0);
        rewind($lock);
        if ($running) {
            fwrite($lock, '1');
        }
        fflush($lock);
        return $was;
    }

    /**
     * Deletes the files left by an interrupted backup (time limit, server restart).
     * Call it only while holding the lock: nothing is being written.
     *
     * @param array $dirs
     * @return int
     */
    function evb_clean_partials(array $dirs)
    {
        $n = 0;
        foreach (array_unique($dirs) as $dir) {
            foreach ((array)@scandir($dir) as $f) {
                // ZipArchive writes to <name>.zip.part.XXXXXX and renames it at the end
                if (preg_match('/^evb_[0-9a-f]{12}\.sql(\.gz)?\.part$|^[A-Za-z0-9_]+_\d{4}-\d\d-\d\d-\d{6}(_db)?(_\d+)?\.zip\.part(\.[A-Za-z0-9]{6})?$/', (string)$f)
                    && @unlink($dir . $f)) {
                    $n++;
                }
            }
        }
        return $n;
    }

    /**
     * Keeps the last $keep backups made by EvoBackup. Other files (snapshots of the
     * Backup Manager, AutoSnapshot, archives uploaded by hand) are never touched.
     *
     * @param string $dir
     * @param string $type zip|sql
     * @param int $keep 0 = all
     * @param string $current backup just made, never deleted
     * @return array names deleted
     */
    function evb_retention($dir, $type, $keep, $current)
    {
        $deleted = array();
        if ($keep < 1) {
            return $deleted;
        }
        $own = ($type === 'zip')
            ? '/_\d{4}-\d\d-\d\d-\d{6}(_db)?(_\d+)?\.zip$/'
            : '/^\d{4}-\d\d-\d\d_\d\d-\d\d-\d\d_evobackup[A-Za-z0-9._-]*\.sql(\.gz)?$/';
        $n = 1;
        foreach (evb_list_files($dir, $type) as $f) { // newest first
            if ($f['name'] === $current || !preg_match($own, $f['name'])) {
                continue;
            }
            if (++$n > $keep && @unlink($dir . $f['name'])) {
                $deleted[] = $f['name'];
            }
        }
        return $deleted;
    }

    /**
     * Note, content and type of a .zip, from the comment at the end of the archive
     *
     * @param string $path
     * @return array empty for the archives of the versions before 2.1.0
     */
    function evb_zip_info($path)
    {
        $size = (int)@filesize($path);
        $fh = @fopen($path, 'rb');
        if (!$fh || $size < 22) {
            return array();
        }
        fseek($fh, max(0, $size - 65557));
        $tail = (string)stream_get_contents($fh);
        fclose($fh);
        $p = strrpos($tail, '{"evobackup":');
        if ($p === false || substr($tail, $p - 22, 4) !== "PK\5\6") {
            return array();
        }
        $info = json_decode(substr($tail, $p), true);
        return is_array($info) ? $info : array();
    }

    /**
     * Description, note and number of tables of a .sql, from its first lines
     * (also for the files of AutoSnapshot and of the Backup Manager)
     *
     * @param string $path
     * @return array
     */
    function evb_sql_info($path)
    {
        $info = array();
        $head = EvoBackupImporter::head($path);
        foreach (array('description' => 'Description', 'note' => 'Note', 'tables' => 'Tables', 'extra' => 'Other tables') as $key => $label) {
            if (preg_match('/^(?:#|--) ' . $label . ': *(\S.*)$/m', $head, $m)) {
                $info[$key] = trim($m[1]);
            }
        }
        return $info;
    }

    /**
     * Tables that match the configuration: names separated by commas, * = any characters
     *
     * @param string $setting
     * @param array $names
     * @return array
     */
    function evb_match_tables($setting, array $names)
    {
        $found = array();
        foreach (preg_split('/[\s,]+/', $setting, -1, PREG_SPLIT_NO_EMPTY) as $x) {
            $re = '/^' . str_replace('\*', '.*', preg_quote($x, '/')) . '$/Ds';
            foreach ($names as $name) {
                if (preg_match($re, (string)$name)) {
                    $found[(string)$name] = true;
                }
            }
        }
        return array_map('strval', array_keys($found));
    }

    /**
     * @param string $note
     * @return string one line, up to 200 characters
     */
    function evb_note($note)
    {
        $note = trim((string)preg_replace('/[\s\x00-\x1f]+/u', ' ', (string)$note));
        return preg_match('/^.{0,200}/us', $note, $m) ? trim($m[0]) : '';
    }

    /**
     * Folders and files of the site that can be added to the archive, read from the
     * disk. "path/*" = only the files directly inside that folder.
     *
     * @param string $base
     * @param string $core Evo 3 core folder relative to the site root ('' on 1.4)
     * @param array $custom customfold1..5 values
     * @param array $hidden absolute paths (with trailing slash) not listed: backup and extract folders
     * @return array group => path => presets (array of light, medium, full), link (bool)
     */
    function evb_items($base, $core, array $custom, array $hidden)
    {
        $mgr = defined('MGR_DIR') ? trim(MGR_DIR, '/') : 'manager';
        $all = array('light', 'medium', 'full');
        $medium = array('medium', 'full');
        $full = array('full');
        $groups = array('assets' => array(), 'manager' => array(), 'core' => array(), 'root' => array(), 'other' => array(), 'custom' => array());

        $list = function ($rel) use ($base, $hidden) {
            $dirs = array();
            $files = array();
            $dir = $base . ($rel === '' ? '' : $rel . '/');
            foreach ((array)@scandir($dir) as $f) {
                $f = (string)$f;
                if ($f === '' || $f === '.' || $f === '..' || $f === '.git' || $f === '.svn') {
                    continue;
                }
                if (is_dir($dir . $f)) {
                    if (!in_array($dir . $f . '/', $hidden, true)) {
                        $dirs[] = $f;
                    }
                } else {
                    $files[] = $f;
                }
            }
            natcasesort($dirs);
            natcasesort($files);
            return array($dirs, $files);
        };
        $add = function ($group, $path, array $presets) use (&$groups, $base) {
            $groups[$group][$path] = array('presets' => $presets, 'link' => is_link($base . $path));
        };

        // assets: a folder that is not part of Evolution holds content of the site
        list($dirs, $files) = $list('assets');
        $elements = array('modules', 'plugins', 'snippets', 'tvs', 'lib', 'js', 'vendor');
        $system = array('.thumbs', 'backup', 'cache', 'captcha', 'docs', 'export', 'fonts', 'import', 'site');
        foreach ($dirs as $d) {
            $add('assets', 'assets/' . $d, in_array($d, $elements, true) ? $medium : (in_array($d, $system, true) ? $full : $all));
        }
        if (count($files)) {
            $add('assets', 'assets/*', $all);
        }

        // manager
        list($dirs, $files) = $list($mgr);
        if (is_file($base . $mgr . '/includes/config.inc.php')) {
            $add('manager', $mgr . '/includes/config.inc.php', array('medium'));
        }
        foreach ($dirs as $d) {
            $add('manager', $mgr . '/' . $d, $full);
        }
        if (count($files)) {
            $add('manager', $mgr . '/*', $full);
        }

        // Evo 3: core
        if ($core !== '') {
            list($dirs, $files) = $list($core);
            foreach ($dirs as $d) {
                $add('core', $core . '/' . $d, ($d === 'config' || $d === 'custom') ? $medium : $full);
            }
            if (count($files)) {
                $add('core', $core . '/*', $medium);
            }
        }

        // site root: files and folders of Evolution, then the other folders
        list($dirs, $files) = $list('');
        foreach ($dirs as $d) {
            if ($d === 'assets' || $d === $mgr || $d === $core) {
                continue;
            }
            if ($d === 'views') {
                $add('root', $d, $all);
            } elseif ($d === 'vendor' || $d === 'temp') {
                $add('root', $d, $full);
            } else {
                $add('other', $d, array());
            }
        }
        foreach ($files as $f) {
            if (in_array($f, array('.env', 'config.php', 'robots.txt'), true)) {
                $add('root', $f, $medium);
            } else {
                // old archives, dumps and logs forgotten in the root: only by hand
                $add('root', $f, preg_match('/(\.(zip|gz|tgz|tar|rar|7z|sql|log)|_log)$/i', $f) ? array() : $full);
            }
        }

        // module configuration: only inside the site root
        $realBase = rtrim(str_replace('\\', '/', (string)realpath($base)), '/') . '/';
        foreach ($custom as $rel) {
            $rel = trim(str_replace('\\', '/', (string)$rel), '/ ');
            if ($rel === '') {
                continue;
            }
            unset($groups['other'][$rel]); // listed with the custom folders
            foreach ($groups as $g => $items) {
                if (isset($items[$rel])) {
                    $groups[$g][$rel]['presets'] = array_values(array_unique(array_merge($items[$rel]['presets'], $full)));
                    continue 2;
                }
            }
            $real = realpath($base . $rel);
            if ($real !== false && strpos(str_replace('\\', '/', $real), $realBase) === 0) {
                $add('custom', substr(str_replace('\\', '/', $real), strlen($realBase)), $full);
            }
        }
        return array_filter($groups);
    }

    /**
     * Items sent by the form: only those really listed
     *
     * @param mixed $post
     * @param array $groups evb_items()
     * @return array
     */
    function evb_selected_items($post, array $groups)
    {
        $selected = array();
        $post = is_array($post) ? array_filter($post, 'is_string') : array();
        foreach ($groups as $items) {
            foreach ($items as $path => $item) {
                if (!$item['link'] && in_array((string)$path, $post, true)) {
                    $selected[] = (string)$path;
                }
            }
        }
        return $selected;
    }

    /**
     * Absolute paths of the selected items, without what is already inside another one
     *
     * @param array $items
     * @param string $base
     * @return array
     */
    function evb_item_paths(array $items, $base)
    {
        $paths = array();
        foreach ($items as $item) {
            foreach ($items as $other) {
                if (strpos($item, $other . '/') === 0) {
                    continue 2;
                }
            }
            if (substr($item, -2) === '/*') {
                $dir = $base . substr($item, 0, -1);
                foreach ((array)@scandir($dir) as $f) {
                    if (is_file($dir . $f)) {
                        $paths[] = $dir . $f;
                    }
                }
            } else {
                $paths[] = $base . $item;
            }
        }
        return $paths;
    }

    /**
     * Preset with exactly these items
     *
     * @param array $selected
     * @param array $groups
     * @return string light, medium, full or custom
     */
    function evb_preset(array $selected, array $groups)
    {
        foreach (array('light', 'medium', 'full') as $preset) {
            $want = array();
            foreach ($groups as $items) {
                foreach ($items as $path => $item) {
                    if (!$item['link'] && in_array($preset, $item['presets'], true)) {
                        $want[] = (string)$path;
                    }
                }
            }
            if (count($want) === count($selected) && !array_diff($want, $selected)) {
                return $preset;
            }
        }
        return 'custom';
    }

    /**
     * Result of a backup: name, download button, details
     *
     * @return string
     */
    function evb_done_message($title, $url, $file, $type, array $lines, array $l)
    {
        $html = '<b>' . evb_h($title) . '</b><br />' . evb_h($file);
        foreach ($lines as $line) {
            $html .= '<br />' . evb_h($line);
        }
        return $html . '<br /><a href="' . evb_h(evb_download_url($url, $file, $type)) . '"><i class="fa fa-download"></i> ' . evb_h($l['download_backup']) . '</a>';
    }

    /**
     * Full page of the module
     *
     * @param array $tabs tab => array(icon, title), empty without permission
     * @return string
     */
    function evb_page($modx, array $l, $body, array $messages, $moduleId, $version, $url = '', $tab = '', array $tabs = array())
    {
        $theme = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)evb_cfg($modx, 'manager_theme', 'default'));
        $evtOut = $modx->invokeEvent('OnManagerMainFrameHeaderHTMLBlock');
        $headerBlock = is_array($evtOut) ? implode("\n", $evtOut) : '';
        $assets = '../assets/modules/evobackup/';
        $dir = dirname(__DIR__) . '/';
        // the date of the files in the URL: an updated module is never served from the browser cache
        $cssV = $version . '-' . @filemtime($dir . 'css/style.css');
        $jsV = $version . '-' . @filemtime($dir . 'js/evobackup.js');
        $mode = evb_h(evb_theme_mode($modx));

        $out = '<!DOCTYPE html>
<html class="' . $mode . '">
<head>
    <meta charset="UTF-8" />
    <title>EvoBackup</title>
    <link rel="stylesheet" type="text/css" href="media/style/' . $theme . '/style.css" />
    <link rel="stylesheet" type="text/css" href="' . evb_h($assets . 'css/style.css?v=' . $cssV) . '" />
    <script>try { if (localStorage.getItem("evobackup_help") === "0") { document.documentElement.classList.add("evb-nohelp"); } } catch (e) {}</script>
    <script src="' . evb_h($assets . 'js/evobackup.js?v=' . $jsV) . '" defer></script>
</head>
<body class="' . $mode . '">
' . $headerBlock . '
<h1><i class="fa fa-download"></i> EvoBackup <small>' . evb_h($version) . '</small></h1>
<div id="actions"><div class="btn-group">';
        if ($moduleId && ($modx->hasPermission('edit_module') || $modx->hasPermission('new_module'))) {
            $out .= '
    <a class="btn btn-secondary" href="index.php?a=108&amp;id=' . (int)$moduleId . '" title="' . evb_h($l['settings_module']) . '"><i class="fa fa-cog"></i><span>' . evb_h($l['settings_module']) . '</span></a>';
        }
        // the Help tab has a checkbox for it
        if (count($tabs) && $tab !== 'help') {
            $out .= '
    <button type="button" class="btn btn-secondary" id="evbHelpToggle" title="' . evb_h($l['help_page']) . '" aria-controls="evbHelp" aria-expanded="true"><i class="fa fa-question-circle"></i><span>' . evb_h($l['help_page']) . '</span></button>';
        }
        $out .= '
    <a class="btn btn-secondary" href="index.php?a=106"><i class="fa fa-times-circle"></i><span>' . evb_h($l['close']) . '</span></a>
</div></div>
<div id="evbMessages" aria-live="polite">';
        foreach ($messages as $m) {
            $out .= '<div class="evb-msg evb-msg-' . evb_h($m[0]) . '"><button type="button" class="evb-close" onclick="this.parentElement.style.display=\'none\';" aria-label="&times;">&times;</button>' . $m[1] . '</div>';
        }
        $out .= '</div>
<div class="evb-msg evb-msg-busy" id="evbBusy" hidden><i class="fa fa-spinner fa-spin"></i> ' . evb_h($l['Processing_Backup']) . '</div>
<div class="sectionBody evb">';
        // not the .tab-pane of the manager: its script would rebuild the tabs
        if (count($tabs)) {
            $out .= '<nav class="evb-tabs">';
            foreach ($tabs as $t => $x) {
                $out .= '<a' . ($t === $tab ? ' class="evb-tab-on" aria-current="page"' : '') . ' href="' . evb_h($url . '&evb_tab=' . $t) . '"><i class="fa ' . $x[0] . '"></i> ' . evb_h($x[1]) . '</a>';
            }
            $out .= '</nav>';
        }
        return $out . $body . '</div></body></html>';
    }
}
