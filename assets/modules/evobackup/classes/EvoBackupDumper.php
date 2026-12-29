<?php
/**
 * EvoBackupDumper
 *
 * Streaming MySQL/MariaDB dump for Evolution CMS:
 * - rows are read with an unbuffered query (MYSQLI_USE_RESULT), so a big table
 *   is never loaded in memory;
 * - the connection uses time_zone +00:00 like the header of the dump, so
 *   TIMESTAMP columns are restored with the same value;
 * - NULL values are kept, rows are grouped in multi-row INSERT statements;
 * - all the tables are read at the same point in time: a snapshot for InnoDB,
 *   a short read lock when there are MyISAM tables (Evo 1.4);
 * - only BASE TABLEs with the given prefix are dumped (`_` in the prefix is
 *   not a LIKE wildcard any more).
 *
 * Every statement ends with ";\n" and values never contain a raw newline, so
 * the file can also be restored by the Backup Manager of Evolution (a=93).
 * A path ending with .gz or .gz.part is written compressed.
 */
class EvoBackupDumper
{
    /** @var array */
    protected $cfg;
    /** @var mysqli|null */
    protected $conn = null;
    /** @var int maximum size of a single INSERT statement */
    public $insertMaxBytes = 1048576;

    /**
     * @param array $cfg host, user, pass, dbase, charset, prefix
     */
    public function __construct(array $cfg)
    {
        $this->cfg = array_merge(array(
            'host'    => 'localhost',
            'port'    => '',
            'socket'  => '',
            'user'    => '',
            'pass'    => '',
            'dbase'   => '',
            'charset' => 'utf8mb4',
            'prefix'  => '',
        ), $cfg);
        $this->cfg['dbase'] = trim((string)$this->cfg['dbase'], '`');
        if ((string)$this->cfg['charset'] === '') {
            $this->cfg['charset'] = 'utf8mb4';
        }
    }

    /**
     * Opens a mysqli connection.
     * $cfg: host (may be "host:port" or "host:/socket"), port, socket, user, pass, dbase, charset
     *
     * @param array $cfg
     * @return mysqli
     * @throws RuntimeException
     */
    public static function open(array $cfg)
    {
        $host = isset($cfg['host']) ? (string)$cfg['host'] : 'localhost';
        $port = (isset($cfg['port']) && (string)$cfg['port'] !== '') ? (int)$cfg['port'] : null;
        $socket = (isset($cfg['socket']) && (string)$cfg['socket'] !== '') ? (string)$cfg['socket'] : null;
        $parts = explode(':', $host, 2);
        if (isset($parts[1])) {
            $host = $parts[0];
            if (ctype_digit($parts[1])) {
                $port = (int)$parts[1];
            } elseif ($parts[1] !== '') {
                $socket = $parts[1];
            }
        }
        $dbase = trim((string)(isset($cfg['dbase']) ? $cfg['dbase'] : ''), '`');
        try {
            $conn = new mysqli($host, (string)$cfg['user'], (string)$cfg['pass'], $dbase, $port, $socket);
        } catch (Throwable $e) {
            throw new RuntimeException('Database connection failed: ' . $e->getMessage());
        }
        if ($conn->connect_error) {
            throw new RuntimeException('Database connection failed: ' . $conn->connect_error);
        }
        $charset = (isset($cfg['charset']) && (string)$cfg['charset'] !== '') ? (string)$cfg['charset'] : 'utf8mb4';
        try {
            if (!$conn->set_charset($charset)) {
                $conn->set_charset('utf8');
            }
        } catch (Throwable $e) {
            $conn->set_charset('utf8');
        }
        return $conn;
    }

    /**
     * @return mysqli
     * @throws RuntimeException
     */
    protected function connect()
    {
        $conn = self::open($this->cfg);
        $this->query($conn, "SET time_zone = '+00:00'");
        $this->query($conn, "SET SESSION sql_mode = ''");
        $this->query($conn, "SET SQL_QUOTE_SHOW_CREATE = 1");
        return $conn;
    }

    /**
     * @param mysqli $conn
     * @param string $sql
     * @param int $mode
     * @return mysqli_result|bool
     * @throws RuntimeException
     */
    protected function query($conn, $sql, $mode = MYSQLI_STORE_RESULT)
    {
        try {
            $rs = $conn->query($sql, $mode);
        } catch (Throwable $e) {
            throw new RuntimeException($e->getMessage() . ' [' . substr($sql, 0, 200) . ']');
        }
        if ($rs === false) {
            throw new RuntimeException($conn->error . ' [' . substr($sql, 0, 200) . ']');
        }
        return $rs;
    }

    /**
     * Tables (BASE TABLE) with the configured prefix
     * @param mysqli $conn
     * @return array
     */
    public function getTables($conn = null)
    {
        $own = false;
        if ($conn === null) {
            $conn = $this->connect();
            $own = true;
        }
        $sql = 'SHOW FULL TABLES';
        if ((string)$this->cfg['prefix'] !== '') {
            $like = addcslashes($this->cfg['prefix'], '\\%_');
            $sql .= " LIKE '" . $conn->real_escape_string($like) . "%'";
        }
        $rs = $this->query($conn, $sql);
        $tables = array();
        while ($row = $rs->fetch_row()) {
            if (!isset($row[1]) || strtoupper($row[1]) === 'BASE TABLE') {
                $tables[] = $row[0];
            }
        }
        $rs->free();
        if ($own) {
            $conn->close();
        }
        sort($tables);
        return $tables;
    }

    /**
     * Tables (BASE TABLE) of the same database without the prefix of the site:
     * another program, another site...
     *
     * @param mysqli $conn
     * @return array name => size in bytes
     */
    public function getOtherTables($conn = null)
    {
        if ((string)$this->cfg['prefix'] === '') {
            return array();
        }
        $own = ($conn === null);
        if ($own) {
            $conn = $this->connect();
        }
        $tables = array();
        $rs = $this->query($conn, 'SHOW TABLE STATUS');
        while ($row = $rs->fetch_assoc()) {
            // a view has no engine, a broken table neither
            if ($row['Engine'] !== null && strpos($row['Name'], $this->cfg['prefix']) !== 0) {
                $tables[$row['Name']] = (int)$row['Data_length'] + (int)$row['Index_length'];
            }
        }
        $rs->free();
        if ($own) {
            $conn->close();
        }
        ksort($tables);
        return $tables;
    }

    /**
     * Freezes the content of $tables for the following SELECTs.
     *
     * @param mysqli $conn
     * @param array $tables
     * @return bool true if the tables are locked: only they can be read until UNLOCK TABLES
     */
    protected function freeze($conn, array $tables)
    {
        $transactional = true;
        $rs = $this->query($conn, 'SHOW TABLE STATUS');
        while ($row = $rs->fetch_assoc()) {
            if (in_array($row['Name'], $tables, true) && strcasecmp((string)$row['Engine'], 'InnoDB') !== 0) {
                $transactional = false;
            }
        }
        $rs->free();
        try {
            if ($transactional) {
                $this->query($conn, 'SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
                $this->query($conn, 'START TRANSACTION WITH CONSISTENT SNAPSHOT');
                return false;
            }
            if (count($tables)) {
                $this->query($conn, 'SET SESSION lock_wait_timeout = 15');
                $this->query($conn, 'LOCK TABLES ' . implode(' READ, ', array_map(array($this, 'quoteName'), $tables)) . ' READ');
                return true;
            }
        } catch (RuntimeException $e) {
            // no LOCK TABLES privilege, or a table busy for too long: the backup is made anyway
        }
        return false;
    }

    /**
     * @param string $name
     * @return string
     */
    protected function quoteName($name)
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }

    /**
     * Columns to write in the INSERT statements: generated columns cannot be inserted.
     *
     * @param mysqli $conn
     * @param string $qt quoted table name
     * @return string '' for all the columns, or "`a`,`b`"
     */
    protected function insertColumns($conn, $qt)
    {
        $columns = array();
        $generated = false;
        $rs = $this->query($conn, 'SHOW COLUMNS FROM ' . $qt);
        while ($row = $rs->fetch_assoc()) {
            // "DEFAULT_GENERATED" (MySQL 8) is only a default value
            if (preg_match('/\b(VIRTUAL|STORED|PERSISTENT)\b/i', $row['Extra'])) {
                $generated = true;
            } else {
                $columns[] = $this->quoteName($row['Field']);
            }
        }
        $rs->free();
        return $generated ? implode(',', $columns) : '';
    }

    /**
     * @param resource $fh
     * @param string $str
     * @throws RuntimeException
     */
    protected function write($fh, $str)
    {
        $len = strlen($str);
        if ($len === 0) {
            return;
        }
        if (fwrite($fh, $str) !== $len) {
            throw new RuntimeException('Unable to write the dump file (disk full?)');
        }
    }

    /**
     * Writes the dump to $path.
     *
     * @param string $path
     * @param array $options skip_data => array of table names (structure only),
     *                       extra => array of tables without the prefix to add (ignored if missing),
     *                       live => array of table names that change all the time (not locked),
     *                       description => string, note => string, generator => string
     * @return array tables, rows, bytes, extra (names of the tables without the prefix)
     * @throws RuntimeException
     */
    public function dumpToFile($path, array $options = array())
    {
        $skipData = isset($options['skip_data']) ? (array)$options['skip_data'] : array();
        $description = isset($options['description']) ? (string)$options['description'] : '';
        $generator = isset($options['generator']) ? (string)$options['generator'] : 'EvoBackup';

        $conn = $this->connect();
        $fh = null;
        $stats = array('tables' => 0, 'rows' => 0, 'bytes' => 0, 'extra' => array());
        try {
            $tables = $this->getTables($conn);
            if (!count($tables)) {
                throw new RuntimeException('No tables found with prefix "' . $this->cfg['prefix'] . '"');
            }
            if (!empty($options['extra'])) {
                $names = array_map('strval', array_keys($this->getOtherTables($conn)));
                $stats['extra'] = array_values(array_intersect($names, array_map('strval', (array)$options['extra'])));
                $tables = array_merge($tables, $stats['extra']);
            }
            $fh = preg_match('/\.gz(\.part)?$/', $path) ? @gzopen($path, 'wb6') : @fopen($path, 'wb');
            if (!$fh) {
                throw new RuntimeException('Unable to open ' . $path . ' for writing');
            }
            $server = $conn->server_info;
            $nl = "\n";
            $charset = $conn->character_set_name();

            $h = '#' . $nl;
            $h .= '# ' . $this->oneLine($generator) . ' Database Dump' . $nl;
            $h .= '#' . $nl;
            $h .= '# Database: `' . $this->oneLine($this->cfg['dbase']) . '`' . $nl;
            $h .= '# Table prefix: ' . $this->oneLine($this->cfg['prefix']) . $nl;
            $h .= '# Generation Time: ' . date('Y-m-d H:i:s') . $nl;
            $h .= '# Server version: ' . $this->oneLine($server) . $nl;
            $h .= '# PHP Version: ' . PHP_VERSION . $nl;
            if ($description !== '') {
                $h .= '# Description: ' . $this->oneLine($description) . $nl;
            }
            if (isset($options['note']) && (string)$options['note'] !== '') {
                $h .= '# Note: ' . $this->oneLine($options['note']) . $nl;
            }
            $h .= '# Tables: ' . count($tables) . $nl;
            if (count($stats['extra'])) {
                $h .= '# Other tables: ' . $this->oneLine(implode(', ', $stats['extra'])) . $nl;
            }
            $h .= '#' . $nl . $nl;
            $h .= '/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;' . $nl;
            $h .= '/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;' . $nl;
            $h .= '/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;' . $nl;
            $h .= '/*!40101 SET NAMES ' . $charset . ' */;' . $nl;
            $h .= '/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;' . $nl;
            $h .= "/*!40103 SET TIME_ZONE='+00:00' */;" . $nl;
            $h .= '/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;' . $nl;
            $h .= "/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;" . $nl . $nl;
            $this->write($fh, $h);

            // structure first: once the tables are locked the other ones cannot be read
            $structure = array();
            $insert = array();
            foreach ($tables as $table) {
                $qt = $this->quoteName($table);
                $rs = $this->query($conn, 'SHOW CREATE TABLE ' . $qt);
                $row = $rs->fetch_row();
                $rs->free();
                if (!$row || !isset($row[1])) {
                    throw new RuntimeException('SHOW CREATE TABLE returned nothing for ' . $table);
                }
                $structure[$table] = $row[1];
                $insert[$table] = in_array($table, $skipData, true) ? '' : $this->insertColumns($conn, $qt);
            }
            // sessions, locks and logs are written at every click: not locked, dumped last
            $live = array_intersect($tables, array_merge($skipData, isset($options['live']) ? (array)$options['live'] : array()));
            $frozen = array_values(array_diff($tables, $live));
            $locked = $this->freeze($conn, $frozen);

            foreach (array_merge($frozen, array_values($live)) as $i => $table) {
                if ($locked && $i === count($frozen)) {
                    $this->query($conn, 'UNLOCK TABLES');
                    $locked = false;
                }
                $qt = $this->quoteName($table);
                $noData = in_array($table, $skipData, true);
                $out = $nl . '#' . $nl . '# Table structure for table ' . $qt . $nl . '#' . $nl . $nl;
                if ($noData) {
                    // data not included: on restore the table is created only if missing,
                    // the current rows (ie the event log of the site) are kept
                    $out .= preg_replace('/^CREATE TABLE /', 'CREATE TABLE IF NOT EXISTS ', $structure[$table], 1) . ';' . $nl . $nl;
                    $out .= '# Data of ' . $qt . ' not included' . $nl;
                } else {
                    $out .= 'DROP TABLE IF EXISTS ' . $qt . ';' . $nl;
                    // a CREATE TABLE never contains a raw ";\n", but COMMENTs may contain newlines
                    $out .= $structure[$table] . ';' . $nl . $nl;
                }
                $this->write($fh, $out);
                $stats['tables']++;

                if ($noData) {
                    continue;
                }

                $rs = $this->query($conn, 'SELECT ' . ($insert[$table] !== '' ? $insert[$table] : '*') . ' FROM ' . $qt, MYSQLI_USE_RESULT);
                // BIT columns are read as numbers: quoted, they would be stored as text
                $bits = array();
                foreach ($rs->fetch_fields() as $n => $field) {
                    if ($field->type === MYSQLI_TYPE_BIT) {
                        $bits[$n] = true;
                    }
                }
                $prefixSql = 'INSERT INTO ' . $qt . ($insert[$table] !== '' ? ' (' . $insert[$table] . ')' : '') . ' VALUES' . $nl;
                $buffer = '';
                $count = 0;
                while ($r = $rs->fetch_row()) {
                    $vals = array();
                    foreach ($r as $n => $v) {
                        if ($v === null) {
                            $vals[] = 'NULL';
                        } elseif (isset($bits[$n])) {
                            $vals[] = $v;
                        } else {
                            $vals[] = "'" . $conn->real_escape_string($v) . "'";
                        }
                    }
                    $tuple = '(' . implode(',', $vals) . ')';
                    if ($buffer !== '' && strlen($buffer) + strlen($tuple) > $this->insertMaxBytes) {
                        $this->write($fh, $prefixSql . $buffer . ';' . $nl);
                        $buffer = '';
                    }
                    $buffer .= ($buffer === '' ? '' : ',' . $nl) . $tuple;
                    $count++;
                }
                if ($conn->errno) {
                    $err = $conn->error;
                    $rs->free();
                    throw new RuntimeException('Error reading ' . $table . ': ' . $err);
                }
                $rs->free();
                if ($buffer !== '') {
                    $this->write($fh, $prefixSql . $buffer . ';' . $nl);
                }
                $stats['rows'] += $count;
            }

            $f = $nl . '/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;' . $nl;
            $f .= '/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;' . $nl;
            $f .= '/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;' . $nl;
            $f .= '/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;' . $nl;
            $f .= '/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;' . $nl;
            $f .= '/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;' . $nl;
            $f .= $nl . '# Dump completed: ' . $stats['tables'] . ' tables, ' . $stats['rows'] . ' rows' . $nl;
            $this->write($fh, $f);

            if (!fclose($fh)) {
                $fh = null;
                throw new RuntimeException('Unable to close the dump file');
            }
            $fh = null;
            $conn->close();
            clearstatcache(true, $path);
            $stats['bytes'] = (int)filesize($path);
            return $stats;
        } catch (Throwable $e) {
            if ($fh) {
                fclose($fh);
            }
            @unlink($path);
            try {
                $conn->close();
            } catch (Throwable $ignore) {
            }
            throw ($e instanceof RuntimeException) ? $e : new RuntimeException($e->getMessage());
        }
    }

    /**
     * @param string $s
     * @return string
     */
    protected function oneLine($s)
    {
        return str_replace(array("\r", "\n"), ' ', (string)$s);
    }
}
