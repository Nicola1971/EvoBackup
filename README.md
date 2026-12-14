# EvoBackup 2.0.0 for Evolution CMS 1.4.x and 3.x

Backup Evo files and database into .zip archives, manage and restore .sql backups.

Requires Evolution CMS 1.4.x or 3.x (tested on 1.4.37 and 3.5.12), PHP 7.4 – 8.4, PHP `zip` extension (ZipArchive), `mysqli`.
The same package works on both versions.

<img width="1400" height="671" alt="evobackup-v2" src="https://github.com/user-attachments/assets/996ffc2c-b16e-400f-9fea-bc3ee679173e" />


## Features

* Checkbox options to choose which folders and files to add to the archive
* 3 preselected backup types: Light, Medium, Full
* Up to 5 custom files or folders (ie: assets/galleries), only inside the site root
* Database dump included in the .zip, or database-only .sql backup
* Manage .zip archives and .sql backups (EvoBackup, AutoSnapshot, Evo Backup Manager)
* Extract archives, restore .sql backups (with automatic safety backup before restoring)
* Optional email with the download link
* Multilanguage, support for custom/renamed manager folder

## What's new in 2.0.0

**Security**
* Downloads go through the module: manager login and `bk_manager` permission required.
  `download.php` and `downloadsql.php` were reachable without login and accepted `../`
  in the file name (ie `download.php?filename=../manager/includes/config.inc.php`).
  They are now empty files that answer 403: they can be deleted.
* File names (download, delete, extract, restore) must be plain names of files that exist in
  the backup folders. POST actions are protected by a token.
* Backup, database and extract folders are created if missing and protected with
  `.htaccess` + `index.html`. Each archive is extracted in its own subfolder, so the
  `.htaccess` of the site inside the archive cannot replace the protection.
* The email link points to the module (login required); subject and addresses are validated,
  the mail is sent with `$modx->sendmail()`.

**PHP 8 / database**
* ZipArchive instead of PclZip 2.8 (2009). Already compressed files (jpg, png, zip, mp4…) are stored.
* New streaming dump, derived from AutoSnapshot: unbuffered queries (constant memory),
  NULL values kept, multi-row INSERTs, `time_zone = +00:00` during dump and restore
  (TIMESTAMP columns keep their value), only BASE TABLEs with the exact table prefix
  (`_` is no longer a LIKE wildcard, views are skipped).
* The dump can also be restored by the Backup Manager of Evo (a=93).
* Restore reads the file in chunks with a parser that understands quotes and comments,
  stops at the first error and shows it, keeps `site_url`, `base_url`, `rb_base_dir`,
  `filemanager_path` (like the Backup Manager of Evo) and clears the cache.
  Dumps of EvoBackup 1.3.x can still be restored.
* "Dump logs tables" = no: excludes the data of `event_log` and `manager_log` only
  (1.3.x excluded every table with "log" in the name, ie `blog_posts`). For these two tables the
  dump contains only `CREATE TABLE IF NOT EXISTS`: a restore keeps the current logs of the site
  (and creates the tables if missing). With "yes" logs are saved and restored like the other tables.
  This is why the .sql is smaller than an Evo snapshot or an AutoSnapshot backup: no data is missing.
* Memory limit is only raised, never lowered. The module no longer overwrites the `$_lang`
  of the manager. Reloading the page after an action does not repeat it.

## Evolution 3.x

* Database backup and restore: MySQL / MariaDB only. On PostgreSQL or SQLite the file archives
  work, the database must be saved with the Backup Manager of Evo.
* Extra options: whole `core` folder (with `vendor`; `core/storage` – cache, logs, sessions – is
  never included), `core/config` + `core/custom` + `.env` (configuration), `views` (Blade).
* Since 3.5.8 every manager request to a module must carry the CSRF token: links and forms of
  the module add it. For the same reason the email does not contain a direct download link on
  Evo 3, only the file name and a link to the manager.
* `.sql.gz` snapshots (Evo 3.6) are listed, downloaded and restored.

## Setup

1. Install EvoBackup with the Extras module (Store), or copy `assets/modules/evobackup/`
   and create the module with the code of `install/assets/modules/EvoBackup.tpl`.
2. Run EvoBackup module.
3. Choose the backup type and folders, click Backup.

### Upgrade from 1.3.x

* Overwrite `assets/modules/evobackup/` and update the module code (Store does both).
* Delete the old files that are no longer used: `settings.php`, `display.php`,
  `evobackup.php`, `dumpsql.php`, `pclzip.lib.php` (and, if you want, the new stub
  `download.php`, `downloadsql.php`).
* Saved settings keep working. `Backup Directory` is now relative to the site root
  (or an absolute path): the old default `/_evobackup_archives/` still points to the same folder
  when the site is in the document root.
* If the module properties contain both the old format and JSON (`&…;string;… &{…}=`),
  open Configuration and save, or keep only the JSON part.
* **AutoEvoBackup** (old companion plugin) has the same public `download.php` in
  `assets/snippets/evobackup/`: remove it. For automatic database backups use
  [AutoSnapshot](https://github.com/Nicola1971/AutoSnapshot1.4.x).

## Module configuration

| Property | Default | |
|---|---|---|
| Backup Directory | `_evobackup_archives/` | relative to the site root, or absolute (can be outside the document root) |
| Extract zip archive Directory | `_extract/` | empty = site root (extracting overwrites the site files!) |
| ZIP / DB time limit | 600 | seconds |
| ZIP / DB memory limit | 256M | only raised |
| Dump logs tables | false | data of event_log and manager_log (false: restore keeps the current logs) |
| Custom file or folder 1–5 | | relative to the site root |
| Send download backup link, Send to, CC, Subject | no | |

Database-only backups are saved in the snapshot folder of Evo (`snapshot_path`, default
`assets/backup/`), the same folder of the Backup Manager and AutoSnapshot.
Note: when the Backup Manager of Evo creates a snapshot, it keeps only the last 10 `.sql`
files of that folder (EvoBackup ones included).

**nginx:** `.htaccess` files are ignored. Deny access to the backup folders in the server
configuration, or use a backup folder outside the document root.

## Credits
* Based on modbak by stempy https://modx.com/extras/package/modbak
* styles improvements and various fixes by [@pmfx](https://github.com/pmfx)

## Available Languages

English, Italian, German, Spanish, French, Dutch, Russian, Ukrainian.
The language follows the manager language, with both naming styles:
Evo 1.4 (`english`, `italian`, `german`, `spanish`, `francais`, `nederlands`, `russian`, `ukrainian`,
also with `-utf8`) and Evo 3 (`en`, `it`, `de`, `es`, `fr`, `nl`, `ru`, `uk`).
Other languages use English. Missing strings in a language file fall back to English.

* nederlands by [@fourroses666](https://github.com/fourroses666) (2.0.0 strings added)
* spanish by [@risingisland](https://github.com/risingisland) (2.0.0 strings added)
