<?php
/**
 * EvoBackupArchiver
 *
 * Creates the .zip archive with ZipArchive.
 * Directories are added recursively. Never added: the backup and extract
 * directories, the old .sql backups, symbolic links and unreadable files.
 * The cache, log and session directories of Evo 3 are added empty: without
 * them an extracted site does not start.
 */
class EvoBackupArchiver
{
    /** @var string base path with trailing slash */
    protected $root;
    /** @var array absolute paths (with trailing slash) never added */
    protected $exclude = array();
    /** @var array absolute paths (with trailing slash) added without their content */
    protected $emptyDirs = array();
    /** @var string absolute path (with trailing slash) whose .sql and .sql.gz files are not added */
    protected $sqlDir = '';
    /** @var array folders of core/storage of Evo 3 whose content is never needed */
    public static $storageDirs = array('blade', 'bootstrap', 'cache', 'framework', 'logs', 'sessions');
    /** @var array */
    public $skipped = array();
    /** @var int */
    public $files = 0;
    /** @var array extensions stored without compression */
    public $storeExt = array('zip', 'gz', 'tgz', 'bz2', 'xz', '7z', 'rar', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'mp4', 'mov', 'webm', 'mp3', 'ogg', 'woff', 'woff2', 'pdf');

    /**
     * @param string $root
     * @param array $options exclude => array, empty => array, sql_dir => string (absolute paths)
     *                       or, as in EvoBackup 2.0, the list of the excluded paths
     */
    public function __construct($root, array $options = array())
    {
        $this->root = self::dir($root);
        if (array_key_exists(0, $options)) {
            $options = $this->oldOptions($options);
        }
        foreach (isset($options['exclude']) ? $options['exclude'] : array() as $dir) {
            if ((string)$dir !== '') {
                $this->exclude[] = self::dir($dir);
            }
        }
        foreach (isset($options['empty']) ? $options['empty'] : array() as $dir) {
            $this->emptyDirs[] = self::dir($dir);
        }
        if (!empty($options['sql_dir'])) {
            $this->sqlDir = self::dir($options['sql_dir']);
        }
    }

    /**
     * List of excluded paths of EvoBackup 2.0, still used by AutoEvoBackup 2.0.x.
     * core/storage of Evo 3 was left out: the folders it needs to start are added empty.
     *
     * @param array $list
     * @return array
     */
    protected function oldOptions(array $list)
    {
        $options = array('exclude' => array(), 'empty' => array());
        foreach ($list as $dir) {
            if ((string)$dir !== '' && substr(self::dir($dir), -9) === '/storage/') {
                foreach (self::$storageDirs as $d) {
                    $options['empty'][] = self::dir($dir) . $d;
                }
            } else {
                $options['exclude'][] = $dir;
            }
        }
        return $options;
    }

    /**
     * @param string $path
     * @return string with trailing slash
     */
    protected static function dir($path)
    {
        return rtrim(str_replace('\\', '/', (string)$path), '/') . '/';
    }

    /**
     * @param string $path absolute path
     * @return bool
     */
    public function isExcluded($path)
    {
        $p = self::dir($path);
        foreach ($this->exclude as $ex) {
            if (strpos($p, $ex) === 0) {
                return true;
            }
        }
        // direct children only: the backups of other extras live in subfolders
        return $this->sqlDir !== '' && self::dir(dirname($path)) === $this->sqlDir
            && preg_match('/\.sql(\.gz)?(\.part)?$/i', $path) === 1;
    }

    /**
     * Content of a directory added without its files: only the placeholders stay
     *
     * @param string $dir
     * @param array $items
     * @return array
     */
    protected function filterItems($dir, array $items)
    {
        $items = array_diff($items, array('.', '..'));
        if (in_array(self::dir($dir), $this->emptyDirs, true)) {
            $items = array_intersect($items, array('.gitignore', '.gitkeep', '.htaccess', 'index.html'));
        }
        return $items;
    }

    /**
     * @param string $abs
     * @return string path inside the archive
     */
    protected function local($abs)
    {
        $abs = str_replace('\\', '/', $abs);
        return (strpos($abs, $this->root) === 0) ? substr($abs, strlen($this->root)) : ltrim($abs, '/');
    }

    /**
     * @param ZipArchive $zip
     * @param string $file
     * @param string $local
     */
    protected function addFile($zip, $file, $local)
    {
        if (!is_readable($file)) {
            $this->skipped[] = $local;
            return;
        }
        if ($zip->addFile($file, $local)) {
            $this->files++;
            $ext = strtolower(pathinfo($local, PATHINFO_EXTENSION));
            if (in_array($ext, $this->storeExt, true) && method_exists($zip, 'setCompressionName')) {
                $zip->setCompressionName($local, ZipArchive::CM_STORE);
            }
        } else {
            $this->skipped[] = $local;
        }
    }

    /**
     * @param ZipArchive $zip
     * @param string $dir
     */
    protected function addDir($zip, $dir)
    {
        $dir = rtrim(str_replace('\\', '/', $dir), '/');
        if ($this->isExcluded($dir)) {
            return;
        }
        $local = $this->local($dir);
        if ($local !== '') {
            $zip->addEmptyDir($local);
        }
        $items = @scandir($dir);
        if ($items === false) {
            $this->skipped[] = $local . '/';
            return;
        }
        foreach ($this->filterItems($dir, $items) as $item) {
            $path = $dir . '/' . $item;
            if (is_link($path)) {
                $this->skipped[] = $this->local($path) . ' (link)';
            } elseif (is_dir($path)) {
                $this->addDir($zip, $path);
            } elseif (is_file($path) && !$this->isExcluded($path)) {
                $this->addFile($zip, $path, $this->local($path));
            }
        }
    }

    /**
     * Size of what create() would add for $path. Stops at $deadline.
     *
     * @param string $path absolute path
     * @param float $deadline microtime(true) value
     * @return array|null bytes, files; null if the time is over
     */
    public function measure($path, $deadline)
    {
        if (is_link($path) || $this->isExcluded($path)) {
            return array(0, 0);
        }
        if (is_file($path)) {
            return array((int)@filesize($path), 1);
        }
        $bytes = 0;
        $files = 0;
        $stack = array(rtrim(str_replace('\\', '/', $path), '/'));
        while ($stack) {
            if (microtime(true) > $deadline) {
                return null;
            }
            $dir = array_pop($stack);
            $items = @scandir($dir);
            foreach ($items === false ? array() : $this->filterItems($dir, $items) as $item) {
                $p = $dir . '/' . $item;
                if (is_link($p) || $this->isExcluded($p)) {
                    continue;
                }
                if (is_dir($p)) {
                    $stack[] = $p;
                } else {
                    $bytes += (int)@filesize($p);
                    $files++;
                }
            }
        }
        return array($bytes, $files);
    }

    /**
     * Creates $target with the given paths.
     *
     * @param string $target final .zip path
     * @param array $paths absolute paths of files and directories
     * @param array $extra extra files: local name => absolute path (ie the .sql dump)
     * @param callable|null $comment receives the number of files, returns the comment of the archive
     * @return array files, skipped, bytes
     * @throws RuntimeException
     */
    public function create($target, array $paths, array $extra = array(), $comment = null)
    {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('The PHP zip extension (ZipArchive) is not available');
        }
        $tmp = $target . '.part';
        if (is_file($tmp)) {
            unlink($tmp);
        }
        $zip = new ZipArchive();
        $res = $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        if ($res !== true) {
            throw new RuntimeException('Unable to create ' . basename($target) . ' (ZipArchive error ' . $res . ')');
        }
        $this->files = 0;
        $this->skipped = array();
        foreach (array_unique($paths) as $path) {
            if (is_link($path)) {
                $this->skipped[] = $this->local($path) . ' (link)';
            } elseif (is_dir($path)) {
                $this->addDir($zip, $path);
            } elseif (is_file($path) && !$this->isExcluded($path)) {
                $this->addFile($zip, $path, $this->local($path));
            }
        }
        foreach ($extra as $local => $abs) {
            $this->addFile($zip, $abs, $local);
        }
        if ($this->files === 0) {
            $zip->unchangeAll();
            @$zip->close();
            @unlink($tmp);
            throw new RuntimeException('No files to add');
        }
        if ($comment !== null) {
            $zip->setArchiveComment(substr((string)call_user_func($comment, $this->files), 0, 65000));
        }
        // close() writes the archive: here the files are actually read
        $closed = false;
        $status = '';
        try {
            $closed = @$zip->close();
            if (!$closed) {
                $status = $zip->getStatusString();
            }
        } catch (Throwable $e) {
            $status = $e->getMessage();
        }
        if (!$closed) {
            @unlink($tmp);
            throw new RuntimeException('Unable to write ' . basename($target) . ': ' . $status);
        }
        if (!@rename($tmp, $target)) {
            @unlink($tmp);
            throw new RuntimeException('Unable to rename the temporary archive to ' . basename($target));
        }
        clearstatcache(true, $target);
        return array('files' => $this->files, 'skipped' => $this->skipped, 'bytes' => (int)filesize($target));
    }
}
