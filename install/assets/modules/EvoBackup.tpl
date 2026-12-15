/**
 * EvoBackup
 *
 * Backup EVO files and database into .zip archives, manage .sql snapshots
 *
 * @category    module
 * @version     2.0.2
 * @author      Author: Nicola Lambathakis http://www.tattoocms.it/
 * @license     http://www.gnu.org/copyleft/gpl.html GNU Public License (GPL)
 * @internal    @modx_category Manager
 * @internal    @properties {"backup_dir":[{"label":"Backup Directory","type":"string","value":"_evobackup_archives/","default":"_evobackup_archives/","desc":"Relative to the site root, or an absolute path (also outside the document root). Created and protected with .htaccess if missing."}],"extract_dir":[{"label":"Extract zip archive Directory","type":"string","value":"_extract/","default":"_extract/","desc":"Relative to the site root. Warning: empty = site root, extracting will overwrite existing files!"}],"zip_t_limit":[{"label":"ZIP time limit (seconds)","type":"string","value":"600","default":"600","desc":""}],"zip_m_limit":[{"label":"ZIP memory limit","type":"string","value":"256M","default":"256M","desc":"Only raised, never lowered"}],"db_t_limit":[{"label":"DB time limit (seconds)","type":"string","value":"600","default":"600","desc":""}],"db_m_limit":[{"label":"DB memory limit","type":"string","value":"256M","default":"256M","desc":"Only raised, never lowered"}],"dump_logs":[{"label":"Dump logs tables","type":"menu","value":"false","options":"false,true","default":"false","desc":"Include the data of event_log and manager_log. false: the tables are only created if missing, a restore keeps the current logs"}],"customfold1":[{"label":"Custom file or folder 1","type":"string","value":"","default":"","desc":"example assets/galleries"}],"customfold2":[{"label":"Custom file or folder 2","type":"string","value":"","default":"","desc":"example assets/videos"}],"customfold3":[{"label":"Custom file or folder 3","type":"string","value":"","default":"","desc":"example forum"}],"customfold4":[{"label":"Custom file or folder 4","type":"string","value":"","default":"","desc":"example shop"}],"customfold5":[{"label":"Custom file or folder 5","type":"string","value":"","default":"","desc":"example google123456abcdefg789.html"}],"sendEmail":[{"label":"Send download backup link","type":"menu","value":"no","options":"yes,no","default":"no","desc":"The link opens the module: manager login required"}],"SendTo":[{"label":"Send to email address","type":"string","value":"","default":"","desc":"one or more addresses, comma separated"}],"SendToCC":[{"label":"Send to CC email address","type":"string","value":"","default":"","desc":""}],"emSubject":[{"label":"Subject","type":"string","value":"Backup Done","default":"Backup Done","desc":"ie: Backup Done"}]}
 */

/**
 * EvoBackup 2.0.2 - Evolution CMS 1.4.x and 3.x, PHP 7.4 - 8.4
 * based on modbak by Robin Stemp; database dump derived from AutoSnapshot
 */
return include MODX_BASE_PATH . 'assets/modules/evobackup/evobackup.module.php';
