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
$_lang['backup'] = 'резервна копія';
$_lang['bk_manager'] = 'Менеджер резервних копій';
$_lang['TabManageBackup'] = 'Архіви резервних копій';
$_lang['TabMODxBackup'] = 'Резервні копії бази даних';
$_lang['manage_backup'] = 'Керування архівами, створеними EvoBackup';
$_lang['manage_modx_backup'] = 'Керування системними копіями .sql';
$_lang['manage_backup_descr'] = 'Завантажити або видалити попередні резервні копії';
$_lang['backup_filename'] = 'Назва файлу';
$_lang['backup_filesize'] = 'Розмір';
$_lang['backup_filedate'] = 'Дата';
$_lang['backup_file_options'] = 'Дії';
$_lang['delete_backup'] = 'Видалити копію';
$_lang['download_backup'] = 'Завантажити копію';
$_lang['extract_zip_backup'] = 'Розпакувати архів';
$_lang['restore_sql_backup'] = 'Відновити копію SQL';
$_lang['generate_backup'] = 'Створити новий архів';
$_lang['choose_backup'] = 'Оберіть тип копії:';
$_lang['light_backup'] = 'Легка копія';
$_lang['medium_backup'] = 'Середня копія';
$_lang['full_backup'] = 'Повна копія';
$_lang['assets_backup'] = 'Копія папки assets';
$_lang['check_all'] = 'Обрати все';
$_lang['whole_assets'] = 'уся папка assets';
$_lang['assets_user_folders'] = 'Користувацькі';
$_lang['assets_elements_folders'] = 'Елементи';
$_lang['assets_system_folders'] = 'Системні';
$_lang['manager_backup'] = 'Копія менеджера';
$_lang['whole_manager'] = 'уся папка менеджера';
$_lang['only_those_manager_files'] = 'Лише ці файли та папки:';
$_lang['manager_config_file'] = 'конфігурація';
$_lang['manager_themes'] = 'теми менеджера';
$_lang['root_backup'] = 'Файли в корені сайту';
$_lang['root_backup_descr'] = 'Оберіть файли з кореня сайту для архіву';
$_lang['db_backup'] = 'Копія бази даних';
$_lang['include_db_to_zip'] = 'додати до архіву копію бази даних .sql';
$_lang['custom_files_backup'] = 'Інші файли та папки';
$_lang['backup_button_text'] = 'Створити копію!';
$_lang['backupdb_button_text'] = 'Копія бази даних';
$_lang['backupdbonly_button_text'] = 'Лише база даних';
$_lang['close'] = 'Закрити';
$_lang['help'] = 'Допомога';
$_lang['settings_module'] = 'Конфігурація';
$_lang['help_light_backup'] = '<p>Ця копія містить лише необхідні файли, файли користувача та базу даних.<br/> Архів менший, потрібно менше пам\'яті та ресурсів</p>';
$_lang['help_medium_backup'] = '<p>Ця копія містить необхідні файли, файли користувача, елементи (сніпети, модулі, плагіни...) та базу даних.<br/> Архів середнього розміру</p>';
$_lang['help_full_backup'] = '<p>Ця копія містить папки assets та менеджера повністю (разом із власними підпапками), файли з кореня сайту та базу даних<br/> Архів більший, потрібно більше пам\'яті та ресурсів</p>';
$_lang['archive_backup_help_title'] = 'Завантажити або видалити архіви .zip EvoBackup';
$_lang['archive_backup_help'] = '<p>Примітка: архіви із суфіксом <b>_db</b> містять файл .sql з копією бази даних</p><p>Архіви без суфікса <b>_db</b> містять лише файли</p>';
$_lang['sql_backup_help_title'] = 'Завантажити або видалити копії .sql';
$_lang['sql_backup_help'] = '<p>Копії .sql можна також створити в <a href="index.php?a=93">менеджері резервних копій Evolution</a></p><p>Для автоматичних копій .sql завантажте та встановіть <a href="https://github.com/Nicola1971/AutoSnapshot1.4.x" target="_blank">AutoSnapshot</a></p>';
$_lang['backup_successful'] = 'Резервну копію створено!';
$_lang['backupdb_successful'] = 'Копію бази даних створено!';
$_lang['backupzip_successful'] = 'Архів створено!';
$_lang['backup_directory'] = 'Папка резервних копій';
$_lang['does_not_exist'] = 'не існує';
$_lang['is_not_writable'] = 'НЕ доступна для запису!';
$_lang['file'] = 'Файл';
$_lang['deleted'] = 'видалено';
$_lang['unable_to_backup_db'] = 'Не вдалося створити копію бази даних';
$_lang['archive_extracted'] = 'Архів розпаковано';
$_lang['db_extracted'] = 'Базу даних відновлено';
$_lang['error_open_archive'] = 'Не вдалося відкрити архів';
$_lang['delete_confirm'] = 'Видалити';
$_lang['delete_confirm_info'] = 'Видалені файли не можна буде відновити!';
$_lang['extract_zip_confirm'] = 'Розпакувати';
$_lang['extract_to'] = 'до';
$_lang['backup_folder'] = 'Папка копій';
$_lang['extract_folder'] = 'Папка розпакування';
$_lang['extract_zip_info'] = 'Під час розпакування архіву в корінь сайту всі наявні файли буде перезаписано. Це може бути дуже небезпечно!';
$_lang['restore_sql_confirm'] = 'Відновити';
$_lang['restore_sql_info'] = 'Під час відновлення цієї копії .sql усі дані бази буде перезаписано. Це може бути дуже небезпечно!';
$_lang['Processing_Backup'] = 'Створення копії. Будь ласка, зачекайте';
$_lang['invalid_request'] = 'Недійсний або застарілий запит. Перезавантажте модуль і спробуйте ще раз.';
$_lang['invalid_file'] = 'Файл не знайдено або не дозволено';
$_lang['zip_missing'] = 'Розширення PHP zip (ZipArchive) не встановлено: створювати та розпаковувати архіви неможливо.';
$_lang['unable_to_create_dir'] = 'Не вдалося створити папку';
$_lang['snapshot_folder'] = 'Папка копій бази даних';
$_lang['backup_summary'] = 'файлів: [+files+], [+size+]';
$_lang['db_summary'] = 'таблиць: [+tables+], рядків: [+rows+], [+size+]';
$_lang['files_skipped'] = 'Файли або папки, які не вдалося прочитати (не включено)';
$_lang['email_sent'] = 'Лист надіслано на';
$_lang['email_failed'] = 'Не вдалося надіслати лист на';
$_lang['restore_locked'] = 'Деякі ресурси або елементи відкриті для редагування. Закрийте їх (або попросіть інших користувачів вийти) перед відновленням.';
$_lang['restore_safety'] = 'Перед відновленням збережено копію поточної бази даних';
$_lang['restore_failed'] = 'Відновлення зупинено: помилка у файлі SQL';
$_lang['restore_statements'] = 'Виконано SQL-запитів';
$_lang['restore_safety_failed'] = 'Не вдалося створити страхувальну копію поточної бази даних: відновлення скасовано';
$_lang['protect_info'] = 'Папки копій захищено файлом .htaccess (Apache, LiteSpeed). На nginx забороніть доступ до цих папок у конфігурації сервера або вкажіть папку поза коренем сайту.';
$_lang['extract_root_warning'] = 'Папка розпакування — це корінь сайту: під час розпакування архіву файли сайту буде перезаписано!';
$_lang['download_link'] = 'Завантажити (потрібен вхід до менеджера)';
$_lang['db_driver_unsupported'] = 'Копіювання та відновлення бази даних працюють лише з MySQL/MariaDB (цей сайт використовує: [+driver+]). Для бази даних використовуйте менеджер резервних копій Evolution.';
$_lang['email_open_module'] = 'Відкрийте менеджер (Модулі > EvoBackup), щоб завантажити копію';
$_lang['core_backup'] = 'Копія core (Evo 3)';
$_lang['whole_core'] = 'з vendor, без storage: кеш, логи, сесії';
