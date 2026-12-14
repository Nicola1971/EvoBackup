<?php
/**
 * EvoBackup 2.0.0
 * Direct downloads have been removed: they were reachable without login.
 * Backups are now downloaded from the module (Modules > EvoBackup).
 * This file only replaces the old version on updated sites: it can be deleted.
 */
http_response_code(403);
header('Content-Type: text/plain; charset=utf-8');
exit('Forbidden');
