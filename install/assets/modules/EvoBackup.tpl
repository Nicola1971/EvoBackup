/**
 * EvoBackup
 *
 * Backup EVO files and database into .zip archives, manage .sql snapshots
 *
 * @category    module
 * @version     2.1.0
 * @author      Nicola Lambathakis http://www.tattoocms.it/
 * @license     http://www.gnu.org/copyleft/gpl.html GNU Public License (GPL)
 * @icon        fa fa-download
 * @internal    @modx_category Manager
 * @internal    @properties &backup_dir=Backup folder (relative to the site root, or an absolute path);string;_evobackup_archives/ &extract_dir=Extract folder (relative to the site root, empty: the site root, existing files are overwritten);string;_extract/ &zip_t_limit=ZIP time limit (seconds);string;600 &zip_m_limit=ZIP memory limit;string;256M &db_t_limit=DB time limit (seconds);string;600 &db_m_limit=DB memory limit;string;256M &dump_logs=Include the data of the log tables;menu;false,true;false &sql_gzip=Compress .sql backups as .sql.gz (not listed by the Evo 1.4 Backup Manager);menu;no,yes;no &extra_tables=Other database tables to always include (comma separated, shop_* takes a group);string; &keep_zip=Archives to keep, older ones are deleted (0: keep all);string;0 &keep_sql=Database backups to keep, older ones are deleted (0: keep all);string;0 &customfold1=Custom file or folder 1 (example assets/galleries);string; &customfold2=Custom file or folder 2 (example assets/videos);string; &customfold3=Custom file or folder 3 (example forum);string; &customfold4=Custom file or folder 4 (example shop);string; &customfold5=Custom file or folder 5 (example google123456abcdefg789.html);string; &sendEmail=Send the download link by email (manager login required);menu;yes,no;no &SendTo=Send to email address (more than one: comma separated);string; &SendToCC=Send to CC email address;string; &emSubject=Email subject;string;Backup Done
 * @documentation Requirements: Evolution CMS 1.4.x or 3.x, PHP 7.4 or later. https://www.tattoocms.it/extras/modules/evobackup.html
 * @reportissues https://github.com/Nicola1971/EvoBackup/issues
 * @lastupdate  29/12/2026
 */

return include MODX_BASE_PATH . 'assets/modules/evobackup/evobackup.module.php';
