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
        $language = preg_replace('/[^a-z0-9_-]/i', '', (string)$language);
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
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*\.' . preg_quote($ext, '/') . '$/', $name)) {
            return false;
        }
        if (strpos($name, '..') !== false || basename($name) !== $name) {
            return false;
        }
        return is_file($dir . $name) ? $name : false;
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
            if ($f === '.' || $f === '..' || strtolower(pathinfo($f, PATHINFO_EXTENSION)) !== $ext) {
                continue;
            }
            if (evb_safe_file($dir, $f, $ext) === false) {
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
     * @return array
     */
    function evb_selected_paths(array $post, $base, array $custom)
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
        $ctype = (substr($name, -4) === '.zip') ? 'application/zip' : 'application/sql';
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
    function evb_send_email($modx, array $cfg, array $l, $moduleId, $file, $type)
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
        $managerUrl = defined('MODX_MANAGER_URL') ? MODX_MANAGER_URL : rtrim($modx->config['site_url'], '/') . '/' . MGR_DIR . '/';
        $link = $managerUrl . evb_download_url('index.php?a=112&id=' . (int)$moduleId, $file, $type);
        $siteName = (string)$modx->config['site_name'];
        $subject = str_replace(array("\r", "\n"), ' ', $siteName . ' ' . $cfg['emSubject']);
        $body = '<h1>' . evb_h($l['backup_successful']) . '</h1>'
            . '<p>' . evb_h($siteName) . ': <b>' . evb_h($file) . '</b></p>'
            . '<p><a href="' . evb_h($link) . '">' . evb_h($l['download_link']) . '</a></p>';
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
     * @return array
     */
    function evb_get_path_settings($modx)
    {
        $keep = array();
        $tbl = $modx->getFullTableName('system_settings');
        $rs = $modx->db->select('setting_name, setting_value', $tbl, "setting_name IN ('rb_base_dir','filemanager_path','site_url','base_url')");
        while ($row = $modx->db->getRow($rs)) {
            $keep[$row['setting_name']] = $row['setting_value'];
        }
        return $keep;
    }

    /**
     * @param array $keep
     */
    function evb_restore_path_settings($modx, array $keep)
    {
        $tbl = $modx->getFullTableName('system_settings');
        foreach ($keep as $k => $v) {
            $modx->db->update(array('setting_value' => $modx->db->escape($v)), $tbl, "setting_name='" . $modx->db->escape($k) . "'");
        }
    }

    /**
     * Complete page (head, toolbar, messages, body)
     *
     * @return string
     */
    function evb_page($modx, array $l, $body, array $messages, $moduleId, $version = '')
    {
        $charset = isset($modx->config['modx_charset']) ? $modx->config['modx_charset'] : 'UTF-8';
        $theme = isset($modx->config['manager_theme']) ? preg_replace('/[^a-zA-Z0-9_-]/', '', $modx->config['manager_theme']) : 'default';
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
/* Evo 1.4 loads Font Awesome 5 (solid icons need weight 900); FontAwesome = 4.x fallback */
th[data-sort]{cursor:pointer;white-space:nowrap}
th[data-sort]:after{font-family:"Font Awesome 5 Free","FontAwesome";font-weight:900;content:"\f0dc";padding-left:5px;color:#c8c8c8}
th.sorting-desc:after{content:"\f0dd";color:#d9534f}
th.sorting-asc:after{content:"\f0de";color:#d9534f}
</style>
</head>
<body>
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
