<?php
// ---------------------------------------------------------------
// :: EvoBackup
// ----------------------------------------------------------------
//
// 	Short Description:
//         Backup Evo files and compress into .zip for easy download.
//
//   Version:
//         1.2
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
$_lang['backup'] = 'backup';
$_lang["bk_manager"] = 'Backup manager';
$_lang['TabManageBackup'] = 'Beheer backup archief';
$_lang['TabMODxBackup'] = 'Beheer database backups';
//Manage Backups
$_lang['manage_backup'] = 'Beheer EvoBackup gearchiveerde Backups';
$_lang['manage_modx_backup'] = 'Beheer EVO Systeem .sql Backups';
$_lang['manage_backup_descr'] = 'Download of verwijder oudere backup archieven';
$_lang['backup_filename'] = 'Bestandsnaam';
$_lang['backup_filesize'] = 'Bestandsgrootte';
$_lang['backup_filedate'] = 'Datum';
$_lang['backup_file_options'] = 'Opties';
$_lang['delete_backup'] = 'Verwijder backup';
$_lang['download_backup'] = 'Download backup';
$_lang['extract_zip_backup'] = 'Back-uparchief uitpakken';
$_lang['restore_sql_backup'] = 'SQL-back-up herstellen';
//Generate Backup
$_lang['generate_backup'] = 'Genereer een nieuw backup archief';
$_lang['choose_backup'] = 'Selecteer backup type:';
$_lang['light_backup'] = 'Small backup';
$_lang['medium_backup'] = 'Medium backup';
$_lang['full_backup'] = 'Full backup';
//assets Backup
$_lang['assets_backup'] = 'Assets backup';
$_lang['check_all'] = 'Selecteer alle';
$_lang['whole_assets'] = 'volledige assets map';
$_lang['assets_user_folders'] = 'Gebruikers mappen';
$_lang['assets_elements_folders'] = 'Elementen mappen';
$_lang['assets_system_folders'] = 'Systeem mappen';
//manager backup
$_lang['manager_backup'] = 'Manager backup';
$_lang['whole_manager'] = 'volledige manager map';
$_lang['only_those_manager_files'] = 'Alleen deze manager bestanden en mappen:';
$_lang['manager_config_file'] = 'config bestand';
$_lang['manager_themes'] = 'managerthema\'s';
//root backup
$_lang['root_backup'] = 'Root bestanden backup';
$_lang['root_backup_descr'] = 'Selecteer additionele root bestanden om toe te voegen in het archief';
//db backup
$_lang['db_backup'] = 'Database backup';
$_lang['include_db_to_zip'] = '.sql database backup toevoegen als zip ';
// custom backup
$_lang['custom_files_backup'] = 'Custom bestanden en mappen';
//buttons
$_lang['backup_button_text'] = 'Backup maken!';
$_lang['backupdb_button_text'] = 'Database back-uppen';
$_lang['backupdbonly_button_text'] = 'Alleen database back-uppen';
$_lang['close'] = 'Sluiten';
$_lang['help'] = 'Help';
$_lang['settings_module'] = 'Instellingen';
//help
$_lang['help_light_backup'] = '<p>Deze backup bevat alleen vereiste bestanden, gebruikersbestanden en database.<br/> Genereert een klein zip-archief en vereist minder geheugen en ruimte</p> ';
$_lang['help_medium_backup'] = '<p>Deze backup bevat benodigde bestanden, gebruikersbestanden, elementen (fragmenten, modules, plugins ..) en database.<br/> Genereert een middelgroot zip-archief</p> ';
$_lang['help_full_backup'] = '<p>Deze backup bevat hele activa en manager map (inclusief aangepaste submappen), root bestanden en database backup<br/> Genereert een groter zip-archief en meer geheugen nodig en de middelen</p>';
$_lang['archive_backup_help_title'] = 'Download of EvoBackup zip-archief back-ups te verwijderen';
$_lang['archive_backup_help'] = '<p>Opmerking: zip-archief met <b>_db</b> achtervoegsel bevat een .sql bestand met de Database Backup</p><p>Archieven zonder <b>_db</b> achtervoegsel bevat gewoon bestanden</p> ';
$_lang['sql_backup_help_title'] = 'Download of verwijder .sql backups';
$_lang['sql_backup_help'] = '<p>Sql backups kunnen handmatig worden gegenereerd met standaard <a href="index.php?a=93">EVO Backup snapshot manager</a></p> <p>Om automatische .sql back-ups te maken, download en installeer <a href="https://github.com/Nicola1971/AutoSnapshot1.4.x" target="_blank">AutoSnapshot</a></p>';
//Alerts
$_lang['backup_successful'] = 'Backup gelukt!';
$_lang['backupdb_successful'] = 'Database Backup gelukt!';
$_lang['backupzip_successful'] = 'Archief Backup gelukt!';
$_lang['backup_directory'] = 'Backup locatie';
$_lang['does_not_exist'] = 'bestaat niet';
$_lang['is_not_writable'] = 'is NIET schrijfbaar!';
$_lang['file'] = 'Bestand';
$_lang['deleted'] = 'Verwijderd';
$_lang['unable_to_backup_db'] = 'Backup database lukt niet';
$_lang['archive_extracted'] = 'Archief uitgepakt';
$_lang['db_extracted'] = 'Database hersteld';
$_lang['error_open_archive'] = 'Kan het archief niet openen';
// Confirm windows alerts
$_lang['delete_confirm'] = 'Weet je zeker dat je wilt verwijderen:';
$_lang['delete_confirm_info'] = 'Verwijderde bestanden kunnen niet worden hersteld!';
$_lang['extract_zip_confirm'] = 'Weet je zeker dat je wilt uitpakken:';
$_lang['extract_to'] = 'naar';
$_lang['backup_folder'] = 'Back-upmap';
$_lang['extract_folder'] = 'Uitpakmap';
$_lang['extract_zip_info'] = 'Een archief uitpakken in de root van de site overschrijft alle bestaande bestanden. Dit kan zeer gevaarlijk zijn!';
$_lang['restore_sql_confirm'] = 'Weet je zeker dat je wilt herstellen:';
$_lang['restore_sql_info'] = 'Bij het herstellen van deze .sql-back-up worden alle gegevens van de database overschreven. Dit kan zeer gevaarlijk zijn!';
$_lang['Processing_Backup'] = 'Back-up bezig. Even geduld';
// 2.0.0
$_lang['invalid_request'] = 'Ongeldig of verlopen verzoek. Laad de module opnieuw en probeer het nog eens.';
$_lang['invalid_file'] = 'Bestand niet gevonden of niet toegestaan';
$_lang['zip_missing'] = 'De PHP-extensie zip (ZipArchive) is niet geïnstalleerd: archieven kunnen niet worden gemaakt of uitgepakt.';
$_lang['unable_to_create_dir'] = 'Kan de map niet aanmaken';
$_lang['snapshot_folder'] = 'Map van de databaseback-ups';
$_lang['backup_summary'] = '[+files+] bestanden, [+size+]';
$_lang['db_summary'] = '[+tables+] tabellen, [+rows+] rijen, [+size+]';
$_lang['files_skipped'] = 'Onleesbare bestanden of mappen (niet opgenomen)';
$_lang['email_sent'] = 'E-mail verzonden naar';
$_lang['email_failed'] = 'Kan de e-mail niet verzenden naar';
$_lang['restore_locked'] = 'Sommige resources of elementen zijn geopend om te bewerken. Sluit ze (of vraag de andere gebruikers om uit te loggen) voordat je herstelt.';
$_lang['restore_safety'] = 'Voor het herstellen is een back-up van de huidige database opgeslagen';
$_lang['restore_failed'] = 'Herstel gestopt: fout in het SQL-bestand';
$_lang['restore_statements'] = 'Uitgevoerde SQL-opdrachten';
$_lang['restore_safety_failed'] = 'Kan de veiligheidsback-up van de huidige database niet maken: herstel geannuleerd';
$_lang['protect_info'] = 'De back-upmappen zijn beschermd met .htaccess (Apache, LiteSpeed). Op nginx moet de toegang tot deze mappen in de serverconfiguratie worden geweigerd, of gebruik een map buiten de document root.';
$_lang['extract_root_warning'] = 'De uitpakmap is de root van de site: bij het uitpakken van een archief worden de bestanden van de site overschreven!';
$_lang['download_link'] = 'Downloaden (inloggen in de manager vereist)';
$_lang['db_driver_unsupported'] = 'Back-up en herstel van de database werken alleen met MySQL/MariaDB (deze site gebruikt: [+driver+]). Gebruik voor de database de Backup Manager van Evolution.';
$_lang['email_open_module'] = 'Open de manager (Modules > EvoBackup) om het te downloaden';
$_lang['core_backup'] = 'Core-back-up (Evo 3)';
$_lang['whole_core'] = 'met vendor, zonder storage: cache, logs, sessies';
