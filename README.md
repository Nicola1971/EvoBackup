# EvoBackup for Evolution CMS 1.4.x and 3.x

**Back up and restore your Evolution CMS site from the manager.** Files and database in a .zip archive, or the database alone. One zip for 1.4, 3.1 Community Edition and 3.5.

**more info and instructions:** https://www.tattoocms.it/extras/modules/evobackup.html

## Features

- **Three types of backup**: Light, Medium and Full, or check the folders one by one.
- **The real folders of your site**, with their sizes, including the ones you added.
- **Database included** in the archive, or on its own as a .sql file, compressed if you want.
- **Notes**: write why you made a backup and find it in the list, with its contents.
- **Automatic cleanup**: keep only the last archives and database backups. Delete several at once.
- **Safe restore**: the .sql file is checked first and the current database is saved. Incomplete files and files from a site with another table prefix are refused.
- **Keep working**: the manager stays usable during a backup.
- **One list for all the .sql backups**: EvoBackup, AutoSnapshot and Evolution Backup Manager.
- **Tables of other programs** in the same database: choose them in the list, or have them in every backup.
- **Automatic backups** with the [AutoEvoBackup](https://www.tattoocms.it/extras/plugins/autoevobackup.html) plugin, database only or database and files.
- **Your own folders**: up to 5 extra files or folders in the full backup.
- **Email** with the download link, if you want it.
- **Help on the page**, that you can close, and a Help tab with the full guide and every option.
- **Speaks 8 languages**: English, Italian, German, Spanish, French, Dutch, Russian and Ukrainian. Light and dark theme.

Requires PHP 7.4 or later with the `zip` and `mysqli` extensions, MySQL or MariaDB.

Install the zip with **Extras**. Updating keeps your settings and your backups.

## 2.1.0

- New look, the same as AdvancedUserManager, ElementCleaner and MakeExtras
- The folders are read from the site, with their sizes
- Automatic cleanup, multiple delete, notes and contents of each backup
- The tables without the prefix of the site are listed and can be added to the backup. A restore asks before it overwrites them
- Option to compress the database backups (.sql.gz), off by default
- Fixed: on Evolution 3 the extracted full archive did not start, the core/storage folders were missing
- Fixed: a restore could be reported as successful with an incomplete file or with another table prefix
- Fixed: the manager was blocked during a backup or a download
- Fixed: an interrupted backup left partial files in the folder
- Fixed: the full backup also contained the old .sql backups
- Fixed: an archive was created even with nothing selected
- Fixed: changes made during a backup could leave the tables out of step
