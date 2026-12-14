<?php
/**
 * EvoBackupArchiver
 *
 * Creates the .zip archive with ZipArchive (replaces PclZip 2.8).
 * Directories are added recursively; the backup and extract directories,
 * symbolic links and unreadable files are skipped.
 */
class EvoBackupArchiver
{
    /** @var string base path with trailing slash */
    protected $root;
    /** @var array absolute paths (with trailing slash) never added */
    protected $exclude = array();
    /** @var array */
    public $skipped = array();
    /** @var int */
    public $files = 0;
    /** @var array extensions stored without compression */
    public $storeExt = array('zip', 'gz', 'tgz', 'bz2', 'xz', '7z', 'rar', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'mp4', 'mov', 'webm', 'mp3', 'ogg', 'woff', 'woff2', 'pdf');

    /**
     * @param string $root
     * @param array $exclude
     */
    public function __construct($root, array $exclude = array())
    {
        $this->root = rtrim(str_replace('\\', '/', $root), '/') . '/';
        foreach ($exclude as $dir) {
            $dir = (string)$dir;
            if ($dir !== '') {
                $this->exclude[] = rtrim(str_replace('\\', '/', $dir), '/') . '/';
            }
        }
    }

    /**
     * @param string $path absolute path
     * @return bool
     */
    protected function isExcluded($path)
    {
        $p = rtrim(str_replace('\\', '/', $path), '/') . '/';
        foreach ($this->exclude as $ex) {
            if (strpos($p, $ex) === 0) {
                return true;
            }
        }
        return false;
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
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            if (is_link($path)) {
                $this->skipped[] = $this->local($path) . ' (link)';
                continue;
            }
            if (is_dir($path)) {
                $this->addDir($zip, $path);
            } elseif (is_file($path)) {
                if (!$this->isExcluded($path)) {
                    $this->addFile($zip, $path, $this->local($path));
                }
            }
        }
    }

    /**
     * Creates $target with the given paths.
     *
     * @param string $target final .zip path
     * @param array $paths absolute paths of files and directories
     * @param array $extra extra files: local name => absolute path (ie the .sql dump)
     * @return array files, skipped, bytes
     * @throws RuntimeException
     */
    public function create($target, array $paths, array $extra = array())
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
                continue;
            }
            if (is_dir($path)) {
                $this->addDir($zip, $path);
            } elseif (is_file($path) && !$this->isExcluded($path)) {
                $this->addFile($zip, $path, $this->local($path));
            }
        }
        foreach ($extra as $local => $abs) {
            $this->addFile($zip, $abs, $local);
        }
        if ($this->files === 0) {
            $zip->addFromString('README.txt', "EvoBackup: no files selected.\n");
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
