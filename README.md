# Majenta review portal

A small Laravel app where Majenta project managers hand translation files (mainly Transit NXT `.PPF` and `.TPF` packages) to a named linguist for review, and get the reviewed file back.

- **Roles:** admin, project manager, linguist. Linguists only see jobs assigned to them.
- **Job flow:** created → assigned → accepted (in review) → reviewed file in → closed. A linguist can decline (the job returns to the project manager), and a project manager can send a reviewed file back with a note.
- **Files:** uploaded in 5 MB chunks with automatic retry, up to 2 GB per file. Stored privately on the hosting account or in S3-compatible EU storage. Deleted 90 days after a job closes.
- **Transit packages:** the language pair is read from the `.PRJ` file inside a `.PPF` package.
- **Email alerts:** assignment, accepted or declined, reviewed file in, sent back, due tomorrow, overdue. Project manager alerts go only to the job's own project manager.
- **Admin:** add users, import linguists from CSV, deactivate accounts, activity log of every upload and download.

## Running locally

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan portal:create-admin you@example.com "Your Name"   # prints a link to set the password
php artisan serve
```

Tests: `php artisan test`.

## Deploying

See [DEPLOY.md](DEPLOY.md) for setting it up on SiteGround GoGeek.
