<?php
/**
 * EvoBackupImporter
 *
 * Restores a .sql dump reading the file in chunks and splitting it into
 * statements with a small parser that knows about quotes, backticks and
 * comments. Replaces the old mysqli_multi_query() on the whole file
 * (whole file in memory, errors never checked).
 *
 * Works with the dumps of EvoBackup (old and new), AutoSnapshot and the
 * Backup Manager of Evolution (Mysqldumper), also gzip compressed (.sql.gz, Evo 3.6).
 */
class EvoBackupImporter
{
    /** @var int */
    public $chunkSize = 1048576;
    /** @var bool the last file read by statements() ended after a complete statement */
    public $complete = false;
    /** @var string the last bytes read by statements() */
    protected $tail = '';

    /**
     * @param resource $fh
     * @return string
     */
    protected function read($fh)
    {
        $chunk = (string)@fread($fh, $this->chunkSize);
        if ($chunk !== '') {
            $this->tail = substr($this->tail . $chunk, -4096);
        }
        return $chunk;
    }

    /**
     * Reads the whole file without executing it, to refuse a wrong file while
     * the database is still untouched.
     *
     * @param string $path
     * @param string $prefix table prefix of the site
     * @return array error ('', 'incomplete', 'no_tables', 'other_prefix'), table (example of a table found),
     *               others (tables without the prefix that the file writes)
     */
    public function inspect($path, $prefix)
    {
        $found = false;
        $others = array();
        foreach ($this->statements($path) as $sql) {
            // INSERT: the name is at the beginning, no need to look at the whole statement
            if (preg_match('/^\s*(?:(CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?|(?:INSERT|REPLACE)(?:\s+IGNORE)?\s+INTO)|DROP\s+TABLE(?:\s+IF\s+EXISTS)?|TRUNCATE(?:\s+TABLE)?)\s+(?:`[^`]+`\.)?(?:`((?:[^`]|``)+)`|([^`\s(;]+))/i', substr($sql, 0, 400), $m)) {
                $name = isset($m[3]) && $m[3] !== '' ? $m[3] : str_replace('``', '`', $m[2]);
                if ($prefix === '' || strpos($name, $prefix) === 0) {
                    $found = $found || $m[1] !== '';
                } else {
                    $others[$name] = true;
                }
            }
        }
        $others = array_map('strval', array_keys($others));
        $complete = $this->complete;
        // these dumps say at the end that they are complete
        $head = self::head($path);
        if (preg_match('/^# Description: (?:Auto)?EvoBackup [2-9]|^-- (?:MySQL|MariaDB) dump /m', $head) && strpos($this->tail, 'Dump completed') === false) {
            $complete = false;
        }
        if (!$complete) {
            return array('error' => 'incomplete', 'table' => '', 'others' => $others);
        }
        if (!$found) {
            return array('error' => count($others) ? 'other_prefix' : 'no_tables', 'table' => count($others) ? $others[0] : '', 'others' => $others);
        }
        return array('error' => '', 'table' => '', 'others' => $others);
    }

    /**
     * Beginning of a .sql or .sql.gz file
     *
     * @param string $path
     * @return string
     */
    public static function head($path)
    {
        $fh = @fopen((substr($path, -3) === '.gz') ? 'compress.zlib://' . $path : $path, 'rb');
        if (!$fh) {
            return '';
        }
        $head = (string)@fread($fh, 3000);
        fclose($fh);
        return $head;
    }

    /**
     * Returns the statements of a .sql file one at a time.
     *
     * States: 0 code, 1 'string', 2 "string", 3 `identifier`,
     *         4 comment to end of line (# or "-- "), 5 /* comment * /,
     *         6 /*! executable comment * / (kept in the statement)
     *
     * @param string $path
     * @return Generator
     * @throws RuntimeException
     */
    public function statements($path)
    {
        $open = (substr($path, -3) === '.gz') ? 'compress.zlib://' . $path : $path;
        $fh = @fopen($open, 'rb');
        if (!$fh) {
            throw new RuntimeException('Unable to open ' . $path);
        }
        $this->complete = false;
        $this->tail = '';
        $buf = $this->read($fh);
        if (strncmp($buf, "\xEF\xBB\xBF", 3) === 0) {
            $buf = substr($buf, 3);
        }
        $eof = feof($fh);
        $pos = 0;
        $len = strlen($buf);
        $stmt = '';
        $state = 0;

        while (true) {
            // make sure at least 3 bytes are available (for "-- ", "/*!", "\x")
            if (!$eof && $len - $pos < 3) {
                $buf = (string)substr($buf, $pos) . $this->read($fh);
                $pos = 0;
                $len = strlen($buf);
                $eof = feof($fh);
                continue;
            }
            if ($pos >= $len) {
                if ($eof) {
                    break;
                }
                continue;
            }

            if ($state === 0) {
                $n = strcspn($buf, "';\"`#-/", $pos);
                if ($n) {
                    $stmt .= substr($buf, $pos, $n);
                    $pos += $n;
                    if ($pos >= $len) {
                        $this->refill($fh, $buf, $pos, $len, $eof);
                        continue;
                    }
                }
                $c = $buf[$pos];
                if ($c === ';') {
                    $pos++;
                    $s = trim($stmt);
                    $stmt = '';
                    if ($s !== '') {
                        yield $s;
                    }
                } elseif ($c === "'") {
                    $stmt .= $c;
                    $pos++;
                    $state = 1;
                } elseif ($c === '"') {
                    $stmt .= $c;
                    $pos++;
                    $state = 2;
                } elseif ($c === '`') {
                    $stmt .= $c;
                    $pos++;
                    $state = 3;
                } elseif ($c === '#') {
                    $pos++;
                    $state = 4;
                } elseif ($c === '-') {
                    if (substr($buf, $pos, 2) === '--' && ($pos + 2 >= $len || ctype_space($buf[$pos + 2]))) {
                        $pos += 2;
                        $state = 4;
                    } else {
                        $stmt .= $c;
                        $pos++;
                    }
                } else { // '/'
                    if (substr($buf, $pos, 3) === '/*!') {
                        $stmt .= '/*!';
                        $pos += 3;
                        $state = 6;
                    } elseif (substr($buf, $pos, 2) === '/*') {
                        $pos += 2;
                        $state = 5;
                    } else {
                        $stmt .= $c;
                        $pos++;
                    }
                }
            } elseif ($state <= 3) {
                $stop = ($state === 1) ? "'\\" : (($state === 2) ? "\"\\" : '`');
                $n = strcspn($buf, $stop, $pos);
                if ($n) {
                    $stmt .= substr($buf, $pos, $n);
                    $pos += $n;
                    if ($pos >= $len) {
                        $this->refill($fh, $buf, $pos, $len, $eof);
                        continue;
                    }
                }
                if ($buf[$pos] === '\\') {
                    // escape: copy the backslash and the next byte
                    $stmt .= substr($buf, $pos, 2);
                    $pos += 2;
                } else {
                    // closing quote ('' inside a string closes and reopens it: same result)
                    $stmt .= $buf[$pos];
                    $pos++;
                    $state = 0;
                }
            } elseif ($state === 4) {
                $p = strpos($buf, "\n", $pos);
                if ($p === false) {
                    $pos = $len;
                    $this->refill($fh, $buf, $pos, $len, $eof);
                } else {
                    $pos = $p + 1;
                    $stmt .= "\n";
                    $state = 0;
                }
            } else { // 5, 6
                $p = strpos($buf, '*/', $pos);
                if ($p === false) {
                    // keep the last byte, it may be the "*" of "*/"
                    $end = max($pos, $len - 1);
                    if ($state === 6) {
                        $stmt .= substr($buf, $pos, $end - $pos);
                    }
                    $pos = $end;
                    if ($eof) {
                        if ($state === 6) {
                            $stmt .= substr($buf, $pos);
                        }
                        $pos = $len;
                    } else {
                        $this->refill($fh, $buf, $pos, $len, $eof, true);
                    }
                } else {
                    $stmt .= ($state === 6) ? substr($buf, $pos, $p + 2 - $pos) : ' ';
                    $pos = $p + 2;
                    $state = 0;
                }
            }
        }
        fclose($fh);
        $s = trim($stmt);
        // a comment on the last line is fine, an open string or a statement without ";" is not
        $this->complete = ($s === '' && ($state === 0 || $state === 4));
        if ($s !== '') {
            yield $s;
        }
    }

    /**
     * Drops the parsed part of the buffer and reads the next chunk.
     */
    protected function refill($fh, &$buf, &$pos, &$len, &$eof, $force = false)
    {
        if ($eof) {
            return;
        }
        if ($pos < $len && !$force) {
            return;
        }
        $buf = (string)substr($buf, $pos) . $this->read($fh);
        $pos = 0;
        $len = strlen($buf);
        $eof = feof($fh);
    }

    /**
     * Executes all the statements of $path on $conn. Stops at the first error.
     *
     * @param mysqli $conn
     * @param string $path
     * @return array statements, errors (array of strings)
     */
    public function import($conn, $path)
    {
        $result = array('statements' => 0, 'errors' => array());
        // non strict mode, like the header of mysqldump: dumps of EvoBackup 1.3.x
        // (and other old dumpers) write NULL dates as '' and have no header
        $oldMode = null;
        try {
            $rs = $conn->query('SELECT @@SESSION.sql_mode');
            if ($rs instanceof mysqli_result) {
                $row = $rs->fetch_row();
                $oldMode = $row ? (string)$row[0] : null;
                $rs->free();
            }
            $conn->query("SET SESSION sql_mode = 'NO_AUTO_VALUE_ON_ZERO'");
            $conn->query('SET FOREIGN_KEY_CHECKS = 0');
        } catch (Throwable $e) {
        }
        try {
            foreach ($this->statements($path) as $sql) {
                $result['statements']++;
                // the restore always goes to the database of the site
                if (preg_match('/^(?:\/\*!\d*\s*)?(?:USE\s|(?:CREATE|DROP)\s+(?:DATABASE|SCHEMA)\b)/i', $sql)) {
                    continue;
                }
                try {
                    $ok = $conn->query($sql);
                    if ($ok instanceof mysqli_result) {
                        $ok->free();
                    }
                    if ($ok === false) {
                        $result['errors'][] = '#' . $result['statements'] . ': ' . $conn->error . ' [' . $this->excerpt($sql) . ']';
                        break;
                    }
                } catch (Throwable $e) {
                    $result['errors'][] = '#' . $result['statements'] . ': ' . $e->getMessage() . ' [' . $this->excerpt($sql) . ']';
                    break;
                }
            }
        } catch (Throwable $e) {
            $result['errors'][] = $e->getMessage();
        }
        try {
            $conn->query('SET FOREIGN_KEY_CHECKS = 1');
            if ($oldMode !== null) {
                $conn->query("SET SESSION sql_mode = '" . $conn->real_escape_string($oldMode) . "'");
            }
        } catch (Throwable $e) {
        }
        return $result;
    }

    /**
     * @param string $sql
     * @return string
     */
    protected function excerpt($sql)
    {
        $sql = preg_replace('/\s+/', ' ', $sql);
        return (strlen($sql) > 160) ? substr($sql, 0, 160) . '...' : $sql;
    }
}
