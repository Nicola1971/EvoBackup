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
$_lang['backup'] = 'sauvegarde';
$_lang['bk_manager'] = 'Gestionnaire de sauvegardes';
$_lang['TabManageBackup'] = 'Gérer les archives';
$_lang['TabMODxBackup'] = 'Gérer les sauvegardes de la base';
$_lang['manage_backup'] = 'Gérer les archives créées par EvoBackup';
$_lang['manage_modx_backup'] = 'Gérer les sauvegardes .sql du système';
$_lang['manage_backup_descr'] = 'Télécharger ou supprimer les sauvegardes précédentes';
$_lang['backup_filename'] = 'Nom du fichier';
$_lang['backup_filesize'] = 'Taille';
$_lang['backup_filedate'] = 'Date';
$_lang['backup_file_options'] = 'Options';
$_lang['delete_backup'] = 'Supprimer la sauvegarde';
$_lang['download_backup'] = 'Télécharger la sauvegarde';
$_lang['extract_zip_backup'] = 'Extraire l\'archive';
$_lang['restore_sql_backup'] = 'Restaurer la sauvegarde SQL';
$_lang['generate_backup'] = 'Créer une nouvelle archive de sauvegarde';
$_lang['choose_backup'] = 'Choisissez le type de sauvegarde :';
$_lang['light_backup'] = 'Sauvegarde légère';
$_lang['medium_backup'] = 'Sauvegarde moyenne';
$_lang['full_backup'] = 'Sauvegarde complète';
$_lang['assets_backup'] = 'Sauvegarde de assets';
$_lang['check_all'] = 'Tout sélectionner';
$_lang['whole_assets'] = 'tout le dossier assets';
$_lang['assets_user_folders'] = 'Utilisateur';
$_lang['assets_elements_folders'] = 'Éléments';
$_lang['assets_system_folders'] = 'Système';
$_lang['manager_backup'] = 'Sauvegarde du manager';
$_lang['whole_manager'] = 'tout le dossier du manager';
$_lang['only_those_manager_files'] = 'Seulement ces fichiers et dossiers :';
$_lang['manager_config_file'] = 'configuration';
$_lang['manager_themes'] = 'thèmes du manager';
$_lang['root_backup'] = 'Fichiers à la racine';
$_lang['root_backup_descr'] = 'Choisissez les fichiers de la racine à ajouter à l\'archive';
$_lang['db_backup'] = 'Sauvegarde de la base de données';
$_lang['include_db_to_zip'] = 'inclure une sauvegarde .sql de la base de données';
$_lang['custom_files_backup'] = 'Autres fichiers et dossiers';
$_lang['backup_button_text'] = 'Sauvegarder !';
$_lang['backupdb_button_text'] = 'Sauvegarder la base';
$_lang['backupdbonly_button_text'] = 'Sauvegarder seulement la base';
$_lang['close'] = 'Fermer';
$_lang['help'] = 'Aide';
$_lang['settings_module'] = 'Configuration';
$_lang['help_light_backup'] = '<p>Cette sauvegarde contient seulement les fichiers nécessaires, les fichiers utilisateur et la base de données.<br/> Elle crée une archive plus petite et demande moins de mémoire et de ressources</p>';
$_lang['help_medium_backup'] = '<p>Cette sauvegarde contient les fichiers nécessaires, les fichiers utilisateur, les éléments (snippets, modules, plugins...) et la base de données.<br/> Elle crée une archive de taille moyenne</p>';
$_lang['help_full_backup'] = '<p>Cette sauvegarde contient les dossiers assets et manager complets (sous-dossiers personnalisés compris), les fichiers de la racine et la base de données<br/> Elle crée une archive plus grande et demande plus de mémoire et de ressources</p>';
$_lang['archive_backup_help_title'] = 'Télécharger ou supprimer les archives .zip d\'EvoBackup';
$_lang['archive_backup_help'] = '<p>Remarque : les archives avec le suffixe <b>_db</b> contiennent un fichier .sql avec la sauvegarde de la base de données</p><p>Les archives sans le suffixe <b>_db</b> contiennent seulement des fichiers</p>';
$_lang['sql_backup_help_title'] = 'Télécharger ou supprimer les sauvegardes .sql';
$_lang['sql_backup_help'] = '<p>Les sauvegardes .sql peuvent aussi être créées avec le <a href="index.php?a=93">gestionnaire de sauvegardes d\'Evolution</a></p><p>Pour des sauvegardes .sql automatiques, téléchargez et installez <a href="https://github.com/Nicola1971/AutoSnapshot1.4.x" target="_blank">AutoSnapshot</a></p>';
$_lang['backup_successful'] = 'Sauvegarde réussie !';
$_lang['backupdb_successful'] = 'Sauvegarde de la base réussie !';
$_lang['backupzip_successful'] = 'Archive de sauvegarde réussie !';
$_lang['backup_directory'] = 'Le dossier de sauvegarde';
$_lang['does_not_exist'] = 'n\'existe pas';
$_lang['is_not_writable'] = 'n\'est PAS accessible en écriture !';
$_lang['file'] = 'Fichier';
$_lang['deleted'] = 'supprimé';
$_lang['unable_to_backup_db'] = 'Impossible de sauvegarder la base de données';
$_lang['archive_extracted'] = 'Archive extraite';
$_lang['db_extracted'] = 'Base de données restaurée';
$_lang['error_open_archive'] = 'Impossible d\'ouvrir l\'archive';
$_lang['delete_confirm'] = 'Voulez-vous vraiment supprimer';
$_lang['delete_confirm_info'] = 'Les fichiers supprimés ne pourront pas être récupérés !';
$_lang['extract_zip_confirm'] = 'Voulez-vous vraiment extraire';
$_lang['extract_to'] = 'dans';
$_lang['backup_folder'] = 'Dossier de sauvegarde';
$_lang['extract_folder'] = 'Dossier d\'extraction';
$_lang['extract_zip_info'] = 'Extraire une archive à la racine du site écrase tous les fichiers existants. Cette opération peut être très dangereuse !';
$_lang['restore_sql_confirm'] = 'Voulez-vous vraiment restaurer';
$_lang['restore_sql_info'] = 'Restaurer cette sauvegarde .sql écrase toutes les données de la base. Cette opération peut être très dangereuse !';
$_lang['Processing_Backup'] = 'Sauvegarde en cours. Veuillez patienter';
$_lang['invalid_request'] = 'Requête non valide ou expirée. Rechargez le module et réessayez.';
$_lang['invalid_file'] = 'Fichier introuvable ou non autorisé';
$_lang['zip_missing'] = 'L\'extension PHP zip (ZipArchive) n\'est pas installée : impossible de créer ou d\'extraire des archives.';
$_lang['unable_to_create_dir'] = 'Impossible de créer le dossier';
$_lang['snapshot_folder'] = 'Dossier des sauvegardes de la base';
$_lang['backup_summary'] = '[+files+] fichiers, [+size+]';
$_lang['db_summary'] = '[+tables+] tables, [+rows+] lignes, [+size+]';
$_lang['files_skipped'] = 'Fichiers ou dossiers illisibles (non inclus)';
$_lang['email_sent'] = 'E-mail envoyé à';
$_lang['email_failed'] = 'Impossible d\'envoyer l\'e-mail à';
$_lang['restore_locked'] = 'Des ressources ou des éléments sont ouverts en modification. Fermez-les (ou demandez aux autres utilisateurs de se déconnecter) avant la restauration.';
$_lang['restore_safety'] = 'Avant la restauration, une sauvegarde de la base actuelle a été enregistrée';
$_lang['restore_failed'] = 'Restauration interrompue : erreur dans le fichier SQL';
$_lang['restore_statements'] = 'Instructions SQL exécutées';
$_lang['restore_safety_failed'] = 'Impossible de créer la sauvegarde de sécurité de la base actuelle : restauration annulée';
$_lang['protect_info'] = 'Les dossiers de sauvegarde sont protégés par .htaccess (Apache, LiteSpeed). Avec nginx, il faut interdire l\'accès à ces dossiers dans la configuration du serveur, ou choisir un dossier en dehors de la racine web.';
$_lang['extract_root_warning'] = 'Le dossier d\'extraction est la racine du site : extraire une archive écrasera les fichiers du site !';
$_lang['download_link'] = 'Télécharger (connexion au manager requise)';
$_lang['db_driver_unsupported'] = 'La sauvegarde et la restauration de la base fonctionnent seulement avec MySQL/MariaDB (ce site utilise : [+driver+]). Pour la base de données, utilisez le gestionnaire de sauvegardes d\'Evolution.';
$_lang['email_open_module'] = 'Ouvrez le manager (Modules > EvoBackup) pour la télécharger';
$_lang['core_backup'] = 'Sauvegarde du core (Evo 3)';
$_lang['whole_core'] = 'avec vendor, sans storage : cache, journaux, sessions';
