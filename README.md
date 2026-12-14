# EvoBackup 2.0.1 for Evolution CMS 1.4.x and 3.x

Backup Evo files and database into .zip archives, manage and restore .sql backups.

**more info and instructions**: https://www.tattoocms.it/extras/modules/evobackup.html

Requires Evolution CMS 1.4.x or 3.x (tested on 1.4.37, 3.1.30 and 3.5.12), PHP 7.4 – 8.4, PHP `zip` extension (ZipArchive), `mysqli`.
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
