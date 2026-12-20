# Setting up the portal on SiteGround GoGeek

These steps put the portal at `portal.majenta.ie`. Menu names are from SiteGround Site Tools; check them against the current screens.

## 1. Prepare the site

1. **Subdomain:** Site Tools → Domain → Subdomains → create `portal.majenta.ie`.
2. **PHP version:** Site Tools → Devs → PHP Manager → set the subdomain to PHP 8.3 or newer (Laravel 13 needs 8.3+).
3. **Database:** Site Tools → Site → MySQL → create a database and a user with all privileges on it. Note the database name, user and password.
4. **HTTPS:** Site Tools → Security → SSL Manager → install a free Let's Encrypt certificate for `portal.majenta.ie`, then turn on HTTPS Enforce.
5. **Mailbox for alerts:** Site Tools → Email → Accounts → create `portal@majenta.ie` (or similar). The SMTP server name is shown under Mail Configuration for that account.
6. **SSH:** Site Tools → Devs → SSH Keys Manager → create or import a key, and note the SSH host, port and username.

## 2. Get the code onto the server

Connect over SSH, then:

```sh
cd ~/www/portal.majenta.ie
git clone https://github.com/FinnAnglokom/translation-portal.git app
cd app
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

The repository is private, so `git clone` asks for a GitHub username and a personal access token (GitHub → Settings → Developer settings → Fine-grained tokens, read-only access to this repository), or use a deploy key.

## 3. Point the subdomain at the app's `public` folder

Only the `public` folder may be reachable from the web. Replace the subdomain's `public_html` with a link to it:

```sh
cd ~/www/portal.majenta.ie
mv public_html public_html.old
ln -s app/public public_html
```

If SiteGround does not follow the link, ask their support to set the document root of `portal.majenta.ie` to `~/www/portal.majenta.ie/app/public`.

## 4. Fill in `.env`

Edit `~/www/portal.majenta.ie/app/.env`:

```ini
APP_NAME="Majenta review portal"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://portal.majenta.ie

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=<database name>
DB_USERNAME=<database user>
DB_PASSWORD=<database password>

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true

MAIL_MAILER=smtp
MAIL_HOST=<SMTP server from Mail Configuration>
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=portal@majenta.ie
MAIL_PASSWORD=<mailbox password>
MAIL_FROM_ADDRESS=portal@majenta.ie
MAIL_FROM_NAME="Majenta review portal"

PORTAL_FILES_DISK=private
PORTAL_RETENTION_DAYS=90
```

Then:

```sh
cd ~/www/portal.majenta.ie/app
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan portal:create-admin finn@majenta.ie "Finn"
```

The last command prints a link. Open it to set your password, then sign in at https://portal.majenta.ie.

## 5. Scheduled tasks

Site Tools → Devs → Cron Jobs → add, running every minute:

```sh
cd ~/www/portal.majenta.ie/app && php artisan schedule:run >> /dev/null 2>&1
```

This sends due-tomorrow and overdue reminders at 08:00, and deletes files 90 days after a job closes at 02:30 (server time).

## 6. Moving files to EU cloud storage (when volumes grow)

GoGeek has 100 GB in total, shared with the websites. Before that fills up, create a bucket in an EU region with Cloudflare R2 (EU jurisdiction) or Backblaze B2 (EU Central), create an access key limited to that bucket, and set:

```ini
PORTAL_FILES_DISK=files_cloud
FILES_CLOUD_KEY=<access key id>
FILES_CLOUD_SECRET=<secret>
FILES_CLOUD_BUCKET=<bucket name>
FILES_CLOUD_ENDPOINT=<S3 endpoint shown by the provider>
FILES_CLOUD_REGION=auto
```

Run `php artisan config:cache`. New uploads go to the bucket; files already uploaded stay where they are and remain downloadable. Downloads use short-lived signed links, so the bucket stays private.

## 7. Updating the portal

```sh
cd ~/www/portal.majenta.ie/app
php artisan down
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```

## 8. Inviting linguists

Sign in as admin → Users. Add people one by one, or import a CSV with the columns `name`, `email`, `language_pairs` (for example `DE>EN-GB; FR>EN-GB`). Each person gets an email with a link to set their password; it is valid for 3 days, after which they can use "Forgot your password?".
