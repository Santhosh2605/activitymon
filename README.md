# NetOps Maintenance: Ubuntu, Apache, PHP and MySQL setup

This guide installs a fresh application on **Ubuntu Server 24.04 LTS** using Apache 2, PHP 8.3, MySQL, Composer and Laravel 12. The application is server-rendered; Node.js and Docker are not required. Use a dedicated, unprivileged `netops` login for application files and deployment. A separate server administrator with `sudo` performs the explicitly marked system, MySQL and Apache steps. Do not give the deployment account root or unrestricted sudo. Replace example values with your own.

> **Important:** This package is an overlay, not a complete Laravel installation. Composer downloads the Laravel framework and its dependencies. The package has not been tested in this environment: validate it on a staging server before using it in production. If you previously installed the earlier version of this project, the bundled migration is for a fresh database only. Do not run `migrate:fresh` on an existing database; a separate data-preserving upgrade migration is needed.

## Contents

- [1. Prepare the server](#1-prepare-the-server-server-administrator)
- [2. Install Composer](#2-install-composer-server-administrator)
- [3. Create the MySQL database](#3-create-the-mysql-database-database-administrator)
- [4. Create a deployment login](#4-create-a-dedicated-deployment-login-server-administrator)
- [5. Clone the application overlay](#5-clone-the-application-overlay-deployment-user)
- [6. Create the Laravel application](#6-create-laravel-in-the-application-folder-deployment-user)
- [7. Configure the environment](#7-configure-env-deployment-user)
- [8. Create tables and set permissions](#8-create-tables-and-set-permissions)
- [9. Create the first administrator](#9-create-the-first-administrator-deployment-user)
- [10. Configure Apache](#10-configure-apache-server-administrator)
- [11. Enable HTTPS](#11-enable-https-server-administrator)
- [12. Cache configuration and verify](#12-cache-configuration-and-verify)
- [Back up and restore](#backup-and-restore)
- [Troubleshooting](#troubleshooting)
- [Production considerations](#scope-and-production-considerations)
- [Upgrade existing installations](#upgrading-an-existing-installation)

## 1. Prepare the server (server administrator)

Point your domain's DNS A record to the server's public IP address. If behind a firewall or cloud security group, permit SSH (22), HTTP (80) and HTTPS (443). Use a real domain for HTTPS; `netops.example.com` below is only an example.

```bash
sudo apt update
sudo apt upgrade -y
sudo apt install -y apache2 mysql-server unzip curl git \
  php8.3 php8.3-cli php8.3-fpm php8.3-mysql php8.3-mbstring \
  php8.3-xml php8.3-curl php8.3-zip php8.3-bcmath php8.3-intl
sudo systemctl enable --now apache2 mysql php8.3-fpm
php -v
mysql --version
apache2 -v
```

Enable Apache's PHP-FPM integration and rewrite rules:

```bash
sudo a2enmod proxy_fcgi setenvif rewrite
sudo a2enconf php8.3-fpm
sudo systemctl reload apache2
```

## 2. Install Composer (server administrator)

Follow the official, current installer and signature-verification instructions at <https://getcomposer.org/download/>. Install `composer` on your PATH, then verify:

```bash
composer --version
```

Avoid running Composer as root. Composer needs access to Packagist and GitHub to download dependencies.

## 3. Create the MySQL database (database administrator)

Optionally run `sudo mysql_secure_installation` to harden a new MySQL installation. Open the MySQL administrative shell:

```bash
sudo mysql
```

Run the following SQL, replacing the example password with a long, unique password. Keep the quotes and semicolon; use a password that you can safely enter as an SQL string. The database account below is restricted to local connections.

```sql
CREATE DATABASE netops CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'netops'@'localhost' IDENTIFIED BY 'REPLACE_WITH_A_STRONG_PASSWORD';
GRANT SELECT, INSERT, UPDATE, DELETE ON netops.* TO 'netops'@'localhost';
-- A separate migration account is used only during installation/upgrades.
CREATE USER 'netops_migrate'@'localhost' IDENTIFIED BY 'REPLACE_WITH_A_DIFFERENT_STRONG_PASSWORD';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES ON netops.* TO 'netops_migrate'@'localhost';
EXIT;
```

Test the account. MySQL will prompt for the password:

```bash
mysql -u netops -p -h localhost netops -e 'SELECT 1;'
```

## 4. Create a dedicated deployment login (server administrator)

Create a non-root account with SSH key access according to your organization's policy. Do not add it to the `sudo` or `www-data` groups. Create only the application directory for that account:

```bash
sudo adduser --disabled-password netops
sudo install -d -o netops -g netops -m 0755 /home/netops/activitymon
# Allow Apache to traverse the home directory without allowing directory listing.
sudo chmod 711 /home/netops
```

Configure a trusted SSH public key for `netops` using your standard secure provisioning process, then log in as that user. The following deployment commands (steps 5–8) run as **`netops`**, without `sudo`. The server administrator will perform the marked permission and Apache steps separately.

## 5. Clone the application overlay (deployment user)

First upload the **contents** of the `netops-laravel` folder to the root of your GitHub repository, including `.env.example` but never a real `.env`, passwords, or application keys. The supplied ZIP is an overlay, not a complete Laravel repository: it has no `composer.json`, `artisan`, `vendor` or Laravel framework files. Therefore, **cloning this repository directly into the final application folder is not sufficient** to run it.

Log in as `netops` and clone the repository into a separate source folder. Substitute your actual repository URL:

```bash
cd /home/netops
git clone https://github.com/Santhosh2605/activitymon.git netops-source
ls -la /home/netops/netops-source
```

For a private repository, configure GitHub SSH keys or another approved credential method; do not place access tokens in the command URL or repository. The commands below assume the repository root directly contains `app`, `database`, `resources`, `routes` and `.env.example`. If your repository instead contains an enclosing `netops-laravel` folder, adjust the source paths accordingly.

## 6. Create Laravel in the application folder (deployment user)

Create a fresh Laravel 12 project in the **empty** `/home/netops/activitymon` folder created in step 4:

```bash
composer create-project 'laravel/laravel:^12.0' /home/netops/activitymon
```

Copy the cloned application files over the scaffold. This replaces the scaffold's `routes/web.php`; do not use this procedure on a project with custom changes without reviewing them first.

```bash
cd /home/netops/activitymon
cp -r /home/netops/netops-source/app/. app/
cp -r /home/netops/netops-source/database/. database/
cp -r /home/netops/netops-source/resources/. resources/
cp -r /home/netops/netops-source/routes/. routes/
cp /home/netops/netops-source/.env.example .env
```

**On later deployments**, pull the repository in `/home/netops/netops-source` and copy the changed application files again; do **not** copy `.env.example` over your existing `.env`, regenerate `APP_KEY`, or recreate the Laravel project. Run any new migrations using the separate migration account and refresh the configuration cache as described below. Back up and test changes before deployment. To clone directly into `/home/netops/activitymon` in future, first convert the repository into a complete Laravel project containing the framework scaffold and Composer manifests.

Do not change ownership of unrelated directories or applications. Apache needs execute (traverse) access on `/home/netops` and read/traverse access to the application files; ensure other files in the home directory remain private. The `711` permission prevents directory listing but does not protect files whose names are already known if their own permissions allow access.

## 7. Configure `.env` (deployment user)

```bash
nano /home/netops/activitymon/.env
```

Update the following values. `DB_PASSWORD` must match the runtime account password chosen in step 3. For a password containing special characters, use appropriate dotenv quoting; do not publish the file.

```dotenv
APP_NAME="NetOps Maintenance"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://netops.example.com

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=netops
DB_USERNAME=netops
DB_PASSWORD="REPLACE_WITH_A_STRONG_PASSWORD"

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
```

`DB_HOST=localhost` normally uses the local MySQL socket. For a remote database, set the correct host and use encrypted connectivity and appropriately restricted MySQL grants. The example enables secure cookies: the login session requires HTTPS. For temporary local HTTP testing only, set `SESSION_SECURE_COOKIE=false`, then restore it before production.

Temporarily restrict access to the deployment account and create the application key:

```bash
cd /home/netops/activitymon
chmod 600 .env
php artisan key:generate
```

Do not commit or share `.env` or `APP_KEY`. Keep a secure backup of `APP_KEY`; losing or changing it may invalidate encrypted data and sessions.

To display and interpret activity times in Chennai, edit `/home/netops/activitymon/config/app.php` and change the existing timezone entry to:

```php
    'timezone' => 'Asia/Kolkata',
```

Use one consistent timezone for all users. Changing it later can reinterpret existing stored schedule values. Times entered in the application are not converted per user.

## 8. Create tables and set permissions

As the deployment user, temporarily set `DB_USERNAME=netops_migrate` and its separate password in `.env`, then run:

```bash
cd /home/netops/activitymon
php artisan config:clear
php artisan migrate --force
```

Immediately change `.env` back to the `netops` runtime account and runtime password. Clear the cached config again with `php artisan config:clear`. The runtime account has no schema-changing permissions; repeat the temporary migration-account procedure when applying future migrations. Keep both credentials secure. If the migration account is not needed between upgrades, the database administrator can lock it and unlock it for migrations.

Next, the **server administrator** grants Apache access only where needed:

```bash
sudo chown netops:www-data /home/netops/activitymon/.env
sudo chmod 640 /home/netops/activitymon/.env
sudo chown -R netops:www-data /home/netops/activitymon/storage /home/netops/activitymon/bootstrap/cache
sudo chmod -R u=rwX,g=rwX,o= /home/netops/activitymon/storage /home/netops/activitymon/bootstrap/cache
```

The deployment user owns `.env`; Apache's `www-data` group can read it. Other local users must not be members of that group unless trusted with the credentials. Cached configuration can contain secrets, so protect `bootstrap/cache` too. PHP-FPM also needs read and traverse access to `/home/netops`, the application directory, and application code; the default Laravel/Composer file permissions normally provide this. Ensure the deployment login’s home contains no unrelated sensitive files readable by other users. Avoid making the whole application writable by Apache.

Laravel creates the `users`, `activities`, `activity_history` and standard framework tables. Apache's `www-data` user needs write access to `storage` and `bootstrap/cache`, but not to the entire project. Protect application source and `.env` from other server users as appropriate for your environment.

## 9. Create the first administrator (deployment user)

Run Tinker (included in the standard Laravel 12 scaffold):

```bash
cd /home/netops/activitymon
php artisan tinker
```

Enter these commands inside the Tinker prompt. Replace the name and email. Set a strong password when prompted; `readline` **echoes** the password on screen, so use a private terminal.

```php
$u = new App\Models\User;
$u->name = 'Administrator';
$u->username = 'admin';
$u->email = 'admin@example.com';
$u->role = 'administrator';
$u->password = Illuminate\Support\Facades\Hash::make(readline('Password (at least 12 characters): '));
$u->save();
exit
```

Sign in later with this username and password. Email remains a required contact field, but is not used for login. Administrators can then create other administrators and viewers and reset passwords in **Administration**. Passwords are stored as hashes. Share administrator-set passwords through a secure channel; this version does not force a password change or revoke existing sessions when a password is reset.

## 10. Configure Apache (server administrator)

Create a site configuration:

```bash
sudo nano /etc/apache2/sites-available/netops.conf
```

Paste the following, replacing the domain and email:

```apache
<VirtualHost *:80>
    ServerName netops.example.com
    ServerAdmin admin@example.com
    DocumentRoot /home/netops/activitymon/public

    <Directory /home/netops/activitymon/public>
        AllowOverride All
        Require all granted
        Options -Indexes +FollowSymLinks
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/netops-error.log
    CustomLog ${APACHE_LOG_DIR}/netops-access.log combined
</VirtualHost>
```

The document root must be **`/home/netops/activitymon/public`**, never `/home/netops/activitymon`: the project root contains `.env` and other private files. Laravel's included `public/.htaccess` uses `mod_rewrite` to route requests.

Enable the site and check the configuration:

```bash
sudo a2ensite netops.conf
sudo a2dissite 000-default.conf
sudo apache2ctl configtest
sudo systemctl reload apache2
```

## 11. Enable HTTPS (server administrator)

With DNS resolving to this server and ports 80 and 443 reachable, install Certbot and obtain a certificate:

```bash
sudo apt install -y certbot python3-certbot-apache
sudo certbot --apache -d netops.example.com
sudo certbot renew --dry-run
```

Follow the prompts and enable HTTP-to-HTTPS redirection. Confirm `APP_URL` uses HTTPS and `SESSION_SECURE_COOKIE=true`. See <https://certbot.eff.org/> for certificate setup and troubleshooting.

## 12. Cache configuration and verify

As the deployment user:

```bash
cd /home/netops/activitymon
php artisan config:cache
php artisan route:list
```

If a PHP-FPM reload is required, ask the server administrator to run `sudo systemctl reload php8.3-fpm`.

Open `https://netops.example.com`, sign in as the administrator using the username, create a test activity, reschedule it, and mark it complete or cancelled. Confirm it appears in History. Create a viewer and verify that the viewer can see activities but cannot access Administration or modify data.

After editing `.env`, rebuild the configuration cache with `php artisan config:cache`. Do not use `php artisan serve` as the production web server.

## Back up and restore

Run these commands as the deployment user (`netops`). Keep the SQL dump and application archive from the same backup ID so the database and code match. The archive includes `.env` and `APP_KEY`; keep the backup directory private and copy backups to encrypted off-server storage.

### Create a backup

For a consistent backup, put the site into maintenance mode first. If the application is already unavailable, skip `php artisan down`. Bring it back online with `php artisan up` after the backup, even if a backup command fails.

```bash
cd /home/netops/activitymon
mkdir -p /home/netops/backups
chmod 700 /home/netops/backups
php artisan down
BACKUP_ID="$(date +%F_%H%M%S)"
mysqldump --single-transaction --quick --no-tablespaces -u netops -p netops > "/home/netops/backups/netops-${BACKUP_ID}.sql"
tar -czf "/home/netops/backups/activitymon-${BACKUP_ID}.tar.gz" -C /home/netops activitymon
chmod 600 "/home/netops/backups/netops-${BACKUP_ID}.sql" "/home/netops/backups/activitymon-${BACKUP_ID}.tar.gz"
sha256sum "/home/netops/backups/netops-${BACKUP_ID}.sql" "/home/netops/backups/activitymon-${BACKUP_ID}.tar.gz" > "/home/netops/backups/SHA256SUMS-${BACKUP_ID}"
php artisan up
```

Enter the MySQL password at the prompt; do not put it in the command. If the migration account is locked, the database administrator must unlock it before restore. Test backups regularly by restoring them to a staging server.

### Restore a backup

**Restoring the SQL dump replaces the tables in the `netops` database.** First make a separate backup of the current database and application. Choose the matching backup ID from the filenames below; do not use `migrate:fresh`.

```bash
cd /home/netops/activitymon
BACKUP_ID="YYYY-MM-DD_HHMMSS"
RESTORE_ID="$(date +%F_%H%M%S)"
APP_ARCHIVE="/home/netops/backups/activitymon-${BACKUP_ID}.tar.gz"
SQL_DUMP="/home/netops/backups/netops-${BACKUP_ID}.sql"
php artisan down
tar -tzf "$APP_ARCHIVE" > /dev/null
mkdir -m 700 "/home/netops/restore-${RESTORE_ID}"
tar -xzf "$APP_ARCHIVE" -C "/home/netops/restore-${RESTORE_ID}"
mv /home/netops/activitymon "/home/netops/activitymon-before-restore-${RESTORE_ID}"
mv "/home/netops/restore-${RESTORE_ID}/activitymon" /home/netops/activitymon
rmdir "/home/netops/restore-${RESTORE_ID}"
mysql -u netops_migrate -p netops < "$SQL_DUMP"
php artisan config:clear
```

The old application folder is kept as `activitymon-before-restore-<timestamp>` until the restored site is verified. The server administrator must reapply the Apache permissions from step 8 after restoring:

```bash
sudo chown netops:www-data /home/netops/activitymon/.env
sudo chmod 640 /home/netops/activitymon/.env
sudo chown -R netops:www-data /home/netops/activitymon/storage /home/netops/activitymon/bootstrap/cache
sudo chmod -R u=rwX,g=rwX,o= /home/netops/activitymon/storage /home/netops/activitymon/bootstrap/cache
```

Then, as `netops`, run `php artisan up`, verify the site and sign-in, and rebuild configuration with `php artisan config:cache`. Keep the previous application folder and current safety backup until verification is complete.

## Troubleshooting

- **Database connection error:** Check `.env`, MySQL service status, account grants, password and `mysql -u netops -p -h localhost netops -e 'SELECT 1;'`; then run `php artisan config:clear` or rebuild the config cache.
- **500 error:** Check `/home/netops/activitymon/storage/logs/laravel.log` and `/var/log/apache2/netops-error.log`. Confirm PHP extensions and write permissions on `storage` and `bootstrap/cache`. Keep `APP_DEBUG=false` on an internet-facing server.
- **Login doesn't persist:** Check HTTPS, `SESSION_SECURE_COOKIE`, the sessions table and `APP_URL`.
- **404 on application routes:** Confirm `mod_rewrite` is enabled, `AllowOverride All` is set on the public directory and Apache was reloaded.

## Scope and production considerations

- Administrators can create and manage activities and users; viewers have read-only home, history and detail access. Activity detail is a separate page; edit and reschedule share a dialog.
- Completed and cancelled activities are moved transactionally from `activities` into `activity_history`, with required remarks recorded and shown on the history detail page. The separate Remove action permanently deletes an active activity.
- The amber card counts starts in the next 5 rolling 24-hour periods, including those counted in the red 2-day card. Overdue starts are flagged in the list and excluded from both due cards.
- Before production, add automated tests, monitoring, audit logs, a password-change and session-revocation workflow, and regular tested backups of both MySQL and the application key. Review access control and server hardening for your environment.

## Upgrading an existing installation

Back up the database and application first. Deploy the updated files, including any pending migrations such as `2026_01_01_000002_add_username_to_users.php` and `2026_01_01_000003_add_remarks_to_activity_history.php`. These additive migrations update existing installations. Temporarily use the migration MySQL account in `.env` as described in step 8, clear config, run `php artisan migrate --force` as the deployment user, restore runtime credentials and clear config again. Do not run `migrate:fresh`.

Existing accounts receive a null username and cannot sign in until each is assigned a unique username. During planned maintenance, assign usernames to existing accounts in Tinker before reopening access; the Administration page does not currently edit usernames. Use letters, numbers, dashes or underscores. New accounts should be created as described in step 9. Verify administrator and viewer login before reopening access. This package has not been tested in a PHP environment.
