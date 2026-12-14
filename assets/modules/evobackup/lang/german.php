<?php
// ---------------------------------------------------------------
// :: EvoBackup
// ----------------------------------------------------------------
//
// 	Short Description:
//         Backup Evo files and compress into .zip for easy download.
//
//   Version:
//         1.3.3
//
//   Created by:
// 	    Nicola Lambathakis http://www.tattoocms.it/
//
//
// ----------------------------------------------------------------
// :: Copyright & Licencing
// ----------------------------------------------------------------
//
//   GNU General Public License (GPL - http://www.gnu.org/copyleft/gpl.html)
//

$_lang['modulename'] = 'EvoBackup';
$_lang['backup'] = 'Backup';
$_lang['bk_manager'] = 'Backup-Manager';
$_lang['TabManageBackup'] = 'Backup-Archive verwalten';
$_lang['TabMODxBackup'] = 'Datenbank-Backups verwalten';
$_lang['manage_backup'] = 'Von EvoBackup erstellte Backup-Archive verwalten';
$_lang['manage_modx_backup'] = '.sql-Backups des Systems verwalten';
$_lang['manage_backup_descr'] = 'Frühere Backups herunterladen oder löschen';
$_lang['backup_filename'] = 'Dateiname';
$_lang['backup_filesize'] = 'Größe';
$_lang['backup_filedate'] = 'Datum';
$_lang['backup_file_options'] = 'Optionen';
$_lang['delete_backup'] = 'Backup löschen';
$_lang['download_backup'] = 'Backup herunterladen';
$_lang['extract_zip_backup'] = 'Backup-Archiv entpacken';
$_lang['restore_sql_backup'] = 'SQL-Backup wiederherstellen';
$_lang['generate_backup'] = 'Neues Backup-Archiv erstellen';
$_lang['choose_backup'] = 'Backup-Typ wählen:';
$_lang['light_backup'] = 'Leichtes Backup';
$_lang['medium_backup'] = 'Mittleres Backup';
$_lang['full_backup'] = 'Vollständiges Backup';
$_lang['assets_backup'] = 'Assets-Backup';
$_lang['check_all'] = 'Alle auswählen';
$_lang['whole_assets'] = 'gesamter assets-Ordner';
$_lang['assets_user_folders'] = 'Benutzer';
$_lang['assets_elements_folders'] = 'Elemente';
$_lang['assets_system_folders'] = 'System';
$_lang['manager_backup'] = 'Manager-Backup';
$_lang['whole_manager'] = 'gesamter Manager-Ordner';
$_lang['only_those_manager_files'] = 'Nur diese Dateien und Ordner:';
$_lang['manager_config_file'] = 'Konfiguration';
$_lang['manager_themes'] = 'Manager-Themes';
$_lang['root_backup'] = 'Dateien im Hauptverzeichnis';
$_lang['root_backup_descr'] = 'Weitere Dateien des Hauptverzeichnisses für das Archiv auswählen';
$_lang['db_backup'] = 'Datenbank-Backup';
$_lang['include_db_to_zip'] = '.sql-Backup der Datenbank in das Archiv aufnehmen';
$_lang['custom_files_backup'] = 'Weitere Dateien und Ordner';
$_lang['backup_button_text'] = 'Backup!';
$_lang['backupdb_button_text'] = 'Datenbank sichern';
$_lang['backupdbonly_button_text'] = 'Nur Datenbank sichern';
$_lang['close'] = 'Schließen';
$_lang['help'] = 'Hilfe';
$_lang['settings_module'] = 'Konfiguration';
$_lang['help_light_backup'] = '<p>Dieses Backup enthält nur die notwendigen Dateien, die Benutzerdateien und die Datenbank.<br/> Es erzeugt ein kleineres Archiv und braucht weniger Speicher und Ressourcen</p>';
$_lang['help_medium_backup'] = '<p>Dieses Backup enthält die notwendigen Dateien, die Benutzerdateien, die Elemente (Snippets, Module, Plugins...) und die Datenbank.<br/> Es erzeugt ein mittelgroßes Archiv</p>';
$_lang['help_full_backup'] = '<p>Dieses Backup enthält die gesamten Ordner assets und manager (mit eigenen Unterordnern), die Dateien des Hauptverzeichnisses und die Datenbank<br/> Es erzeugt ein größeres Archiv und braucht mehr Speicher und Ressourcen</p>';
$_lang['archive_backup_help_title'] = '.zip-Archive von EvoBackup herunterladen oder löschen';
$_lang['archive_backup_help'] = '<p>Hinweis: Archive mit der Endung <b>_db</b> enthalten eine .sql-Datei mit dem Datenbank-Backup</p><p>Archive ohne <b>_db</b> enthalten nur Dateien</p>';
$_lang['sql_backup_help_title'] = '.sql-Backups herunterladen oder löschen';
$_lang['sql_backup_help'] = '<p>.sql-Backups können auch mit dem <a href="index.php?a=93">Backup-Manager von Evolution</a> erstellt werden</p><p>Für automatische .sql-Backups <a href="https://github.com/Nicola1971/AutoSnapshot1.4.x" target="_blank">AutoSnapshot</a> herunterladen und installieren</p>';
$_lang['backup_successful'] = 'Backup erfolgreich!';
$_lang['backupdb_successful'] = 'Datenbank-Backup erfolgreich!';
$_lang['backupzip_successful'] = 'Archiv-Backup erfolgreich!';
$_lang['backup_directory'] = 'Das Backup-Verzeichnis';
$_lang['does_not_exist'] = 'existiert nicht';
$_lang['is_not_writable'] = 'ist NICHT beschreibbar!';
$_lang['file'] = 'Datei';
$_lang['deleted'] = 'gelöscht';
$_lang['unable_to_backup_db'] = 'Datenbank-Backup nicht möglich';
$_lang['archive_extracted'] = 'Archiv entpackt';
$_lang['db_extracted'] = 'Datenbank wiederhergestellt';
$_lang['error_open_archive'] = 'Das Archiv kann nicht geöffnet werden';
$_lang['delete_confirm'] = 'Wirklich löschen:';
$_lang['delete_confirm_info'] = 'Gelöschte Dateien können nicht wiederhergestellt werden!';
$_lang['extract_zip_confirm'] = 'Wirklich entpacken:';
$_lang['extract_to'] = 'nach';
$_lang['backup_folder'] = 'Backup-Ordner';
$_lang['extract_folder'] = 'Entpack-Ordner';
$_lang['extract_zip_info'] = 'Wird ein Archiv im Hauptverzeichnis der Website entpackt, werden alle vorhandenen Dateien überschrieben. Dieser Vorgang kann sehr gefährlich sein!';
$_lang['restore_sql_confirm'] = 'Wirklich wiederherstellen:';
$_lang['restore_sql_info'] = 'Beim Wiederherstellen dieses .sql-Backups werden alle Daten der Datenbank überschrieben. Dieser Vorgang kann sehr gefährlich sein!';
$_lang['Processing_Backup'] = 'Backup läuft. Bitte warten';
$_lang['invalid_request'] = 'Ungültige oder abgelaufene Anfrage. Modul neu laden und erneut versuchen.';
$_lang['invalid_file'] = 'Datei nicht gefunden oder nicht erlaubt';
$_lang['zip_missing'] = 'Die PHP-Erweiterung zip (ZipArchive) ist nicht installiert: Archive können weder erstellt noch entpackt werden.';
$_lang['unable_to_create_dir'] = 'Verzeichnis kann nicht erstellt werden';
$_lang['snapshot_folder'] = 'Ordner der Datenbank-Backups';
$_lang['backup_summary'] = '[+files+] Dateien, [+size+]';
$_lang['db_summary'] = '[+tables+] Tabellen, [+rows+] Zeilen, [+size+]';
$_lang['files_skipped'] = 'Nicht lesbare Dateien oder Ordner (nicht enthalten)';
$_lang['email_sent'] = 'E-Mail gesendet an';
$_lang['email_failed'] = 'E-Mail konnte nicht gesendet werden an';
$_lang['restore_locked'] = 'Einige Ressourcen oder Elemente sind zur Bearbeitung geöffnet. Vor der Wiederherstellung schließen (oder die anderen Benutzer bitten, sich abzumelden).';
$_lang['restore_safety'] = 'Vor der Wiederherstellung wurde ein Backup der aktuellen Datenbank gespeichert';
$_lang['restore_failed'] = 'Wiederherstellung abgebrochen: Fehler in der SQL-Datei';
$_lang['restore_statements'] = 'Ausgeführte SQL-Anweisungen';
$_lang['restore_safety_failed'] = 'Das Sicherheits-Backup der aktuellen Datenbank konnte nicht erstellt werden: Wiederherstellung abgebrochen';
$_lang['protect_info'] = 'Die Backup-Ordner sind mit .htaccess geschützt (Apache, LiteSpeed). Unter nginx muss der Zugriff auf diese Ordner in der Serverkonfiguration gesperrt werden, oder es wird ein Ordner außerhalb des Document Root verwendet.';
$_lang['extract_root_warning'] = 'Der Entpack-Ordner ist das Hauptverzeichnis der Website: Beim Entpacken eines Archivs werden die Dateien der Website überschrieben!';
$_lang['download_link'] = 'Herunterladen (Manager-Anmeldung erforderlich)';
$_lang['db_driver_unsupported'] = 'Backup und Wiederherstellung der Datenbank funktionieren nur mit MySQL/MariaDB (diese Website verwendet: [+driver+]). Für die Datenbank den Backup-Manager von Evolution verwenden.';
$_lang['email_open_module'] = 'Zum Herunterladen den Manager öffnen (Module > EvoBackup)';
$_lang['core_backup'] = 'Core-Backup (Evo 3)';
$_lang['whole_core'] = 'mit vendor, ohne storage: Cache, Logs, Sitzungen';
