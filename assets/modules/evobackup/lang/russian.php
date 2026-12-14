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
$_lang['backup'] = 'резервная копия';
$_lang['bk_manager'] = 'Менеджер резервных копий';
$_lang['TabManageBackup'] = 'Архивы резервных копий';
$_lang['TabMODxBackup'] = 'Резервные копии базы данных';
$_lang['manage_backup'] = 'Управление архивами, созданными EvoBackup';
$_lang['manage_modx_backup'] = 'Управление системными копиями .sql';
$_lang['manage_backup_descr'] = 'Скачать или удалить предыдущие резервные копии';
$_lang['backup_filename'] = 'Имя файла';
$_lang['backup_filesize'] = 'Размер';
$_lang['backup_filedate'] = 'Дата';
$_lang['backup_file_options'] = 'Действия';
$_lang['delete_backup'] = 'Удалить копию';
$_lang['download_backup'] = 'Скачать копию';
$_lang['extract_zip_backup'] = 'Распаковать архив';
$_lang['restore_sql_backup'] = 'Восстановить копию SQL';
$_lang['generate_backup'] = 'Создать новый архив';
$_lang['choose_backup'] = 'Выберите тип копии:';
$_lang['light_backup'] = 'Лёгкая копия';
$_lang['medium_backup'] = 'Средняя копия';
$_lang['full_backup'] = 'Полная копия';
$_lang['assets_backup'] = 'Копия папки assets';
$_lang['check_all'] = 'Выбрать все';
$_lang['whole_assets'] = 'вся папка assets';
$_lang['assets_user_folders'] = 'Пользовательские';
$_lang['assets_elements_folders'] = 'Элементы';
$_lang['assets_system_folders'] = 'Системные';
$_lang['manager_backup'] = 'Копия менеджера';
$_lang['whole_manager'] = 'вся папка менеджера';
$_lang['only_those_manager_files'] = 'Только эти файлы и папки:';
$_lang['manager_config_file'] = 'конфигурация';
$_lang['manager_themes'] = 'темы менеджера';
$_lang['root_backup'] = 'Файлы в корне сайта';
$_lang['root_backup_descr'] = 'Выберите файлы из корня сайта для архива';
$_lang['db_backup'] = 'Копия базы данных';
$_lang['include_db_to_zip'] = 'добавить в архив копию базы данных .sql';
$_lang['custom_files_backup'] = 'Другие файлы и папки';
$_lang['backup_button_text'] = 'Создать копию!';
$_lang['backupdb_button_text'] = 'Копия базы данных';
$_lang['backupdbonly_button_text'] = 'Только база данных';
$_lang['close'] = 'Закрыть';
$_lang['help'] = 'Помощь';
$_lang['settings_module'] = 'Конфигурация';
$_lang['help_light_backup'] = '<p>Эта копия содержит только необходимые файлы, файлы пользователя и базу данных.<br/> Архив получается меньше, требуется меньше памяти и ресурсов</p>';
$_lang['help_medium_backup'] = '<p>Эта копия содержит необходимые файлы, файлы пользователя, элементы (сниппеты, модули, плагины...) и базу данных.<br/> Архив среднего размера</p>';
$_lang['help_full_backup'] = '<p>Эта копия содержит папки assets и менеджера целиком (включая собственные подпапки), файлы из корня сайта и базу данных<br/> Архив получается больше, требуется больше памяти и ресурсов</p>';
$_lang['archive_backup_help_title'] = 'Скачать или удалить архивы .zip EvoBackup';
$_lang['archive_backup_help'] = '<p>Примечание: архивы с суффиксом <b>_db</b> содержат файл .sql с копией базы данных</p><p>Архивы без суффикса <b>_db</b> содержат только файлы</p>';
$_lang['sql_backup_help_title'] = 'Скачать или удалить копии .sql';
$_lang['sql_backup_help'] = '<p>Копии .sql можно также создать в <a href="index.php?a=93">менеджере резервных копий Evolution</a></p><p>Для автоматических копий .sql скачайте и установите <a href="https://github.com/Nicola1971/AutoSnapshot1.4.x" target="_blank">AutoSnapshot</a></p>';
$_lang['backup_successful'] = 'Резервная копия создана!';
$_lang['backupdb_successful'] = 'Копия базы данных создана!';
$_lang['backupzip_successful'] = 'Архив создан!';
$_lang['backup_directory'] = 'Папка резервных копий';
$_lang['does_not_exist'] = 'не существует';
$_lang['is_not_writable'] = 'НЕ доступна для записи!';
$_lang['file'] = 'Файл';
$_lang['deleted'] = 'удалён';
$_lang['unable_to_backup_db'] = 'Не удалось создать копию базы данных';
$_lang['archive_extracted'] = 'Архив распакован';
$_lang['db_extracted'] = 'База данных восстановлена';
$_lang['error_open_archive'] = 'Не удалось открыть архив';
$_lang['delete_confirm'] = 'Удалить';
$_lang['delete_confirm_info'] = 'Удалённые файлы нельзя будет восстановить!';
$_lang['extract_zip_confirm'] = 'Распаковать';
$_lang['extract_to'] = 'в';
$_lang['backup_folder'] = 'Папка копий';
$_lang['extract_folder'] = 'Папка распаковки';
$_lang['extract_zip_info'] = 'При распаковке архива в корень сайта все существующие файлы будут перезаписаны. Это может быть очень опасно!';
$_lang['restore_sql_confirm'] = 'Восстановить';
$_lang['restore_sql_info'] = 'При восстановлении этой копии .sql все данные базы будут перезаписаны. Это может быть очень опасно!';
$_lang['Processing_Backup'] = 'Создание копии. Пожалуйста, подождите';
$_lang['invalid_request'] = 'Неверный или устаревший запрос. Перезагрузите модуль и повторите попытку.';
$_lang['invalid_file'] = 'Файл не найден или не разрешён';
$_lang['zip_missing'] = 'Расширение PHP zip (ZipArchive) не установлено: создавать и распаковывать архивы невозможно.';
$_lang['unable_to_create_dir'] = 'Не удалось создать папку';
$_lang['snapshot_folder'] = 'Папка копий базы данных';
$_lang['backup_summary'] = 'файлов: [+files+], [+size+]';
$_lang['db_summary'] = 'таблиц: [+tables+], строк: [+rows+], [+size+]';
$_lang['files_skipped'] = 'Нечитаемые файлы или папки (не включены)';
$_lang['email_sent'] = 'Письмо отправлено на';
$_lang['email_failed'] = 'Не удалось отправить письмо на';
$_lang['restore_locked'] = 'Некоторые ресурсы или элементы открыты для редактирования. Закройте их (или попросите других пользователей выйти) перед восстановлением.';
$_lang['restore_safety'] = 'Перед восстановлением сохранена копия текущей базы данных';
$_lang['restore_failed'] = 'Восстановление остановлено: ошибка в файле SQL';
$_lang['restore_statements'] = 'Выполнено SQL-запросов';
$_lang['restore_safety_failed'] = 'Не удалось создать страховочную копию текущей базы данных: восстановление отменено';
$_lang['protect_info'] = 'Папки копий защищены файлом .htaccess (Apache, LiteSpeed). На nginx запретите доступ к этим папкам в конфигурации сервера или укажите папку вне корня сайта.';
$_lang['extract_root_warning'] = 'Папка распаковки — это корень сайта: при распаковке архива файлы сайта будут перезаписаны!';
$_lang['download_link'] = 'Скачать (нужен вход в менеджер)';
$_lang['db_driver_unsupported'] = 'Копирование и восстановление базы данных работают только с MySQL/MariaDB (этот сайт использует: [+driver+]). Для базы данных используйте менеджер резервных копий Evolution.';
$_lang['email_open_module'] = 'Откройте менеджер (Модули > EvoBackup), чтобы скачать копию';
$_lang['core_backup'] = 'Копия core (Evo 3)';
$_lang['whole_core'] = 'с vendor, без storage: кэш, логи, сессии';
