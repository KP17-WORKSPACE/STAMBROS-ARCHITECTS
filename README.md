# Stambros Architects: website and management system

Laravel 8.58.0, PHP 8.0 or 8.1, MySQL, Blade. The public pages use the original design; the content comes from the database and is managed at `/admin`.

- What exists, what is next and what the audit found: [docs/IMPLEMENTATION.md](docs/IMPLEMENTATION.md)
- `index.html`, `styles.css` and `script.js` in this folder are the old static site. It stays live on GitHub Pages until the move to PHP hosting. The test suite also compares the new homepage with `index.html`, so keep that file.

## Install

Needs PHP with `curl, fileinfo, gd (with WebP), mbstring, openssl, pdo_mysql` (tests also need `pdo_sqlite`), Composer 2 and MySQL 8. The `exif` extension is recommended: without it, phone photos may appear rotated.

```
composer install
copy .env.example .env
php artisan key:generate
```

Create an empty MySQL database (utf8mb4), enter it in `.env`, then:

```
php artisan migrate --seed
php artisan storage:link
php artisan stambros:admin
php artisan serve --port=8100
```

`stambros:admin` asks for a name, email and password and creates a super admin. Run it again with the same email to set a new password. Seeding twice is safe: it never overwrites edited content.

## Environment

| Name | Meaning |
|:--|:--|
| `APP_ENV` | `production` on the live server. Anything else tells search engines not to index the site. |
| `APP_DEBUG` | `false` on the live server. |
| `APP_URL` | The one public address, for example `https://stambrosgroup.com`. Used for canonical links, the sitemap and emails. |
| `SITE_ENFORCE_HOST` | `true` sends other host names and http to `APP_URL` in production. Set it to `false` if a proxy causes a redirect loop, and configure `TrustProxies`. |
| `DB_*` | MySQL connection. |
| `QUEUE_CONNECTION` | `database`. Emails are sent in the background. |
| `MAIL_*` | SMTP account. With `MAIL_MAILER=log` emails are only written to `storage/logs`. |
| `SESSION_SECURE_COOKIE` | `true` on the live server. |

## Scheduler and queue

One cron entry runs everything, including the mail queue:

```
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

Without it no enquiry email and no follow-up reminder is sent. Enquiries are still saved as leads. Failed emails appear on the dashboard.

## Tests

```
php vendor/phpunit/phpunit/phpunit
```

The tests use SQLite in memory and never touch the database in `.env`.

## Put it live

1. Hosting with PHP 8.0 or 8.1 and MySQL. The web root must be the `public` folder, not the project folder.
2. Upload the code, run `composer install --no-dev --optimize-autoloader`, set `.env` as above.
3. `php artisan migrate --seed --force`, `php artisan storage:link`, `php artisan stambros:admin`.
4. `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`. Repeat after every update.
5. Make `storage` and `bootstrap/cache` writable. Add the cron entry.
6. Check on the test address: homepage, a test enquiry and its email, `/sitemap.xml`, `/robots.txt`, `/admin`.
7. Install a certificate for both `stambrosgroup.com` and `www.stambrosgroup.com`, then point the DNS to the new server.
8. Submit `/sitemap.xml` in Google Search Console.

Back up daily: the MySQL database (`mysqldump`) and the `storage/app` folder, which holds images and private client files.

## Security notes

- Laravel 8.58.0 has published security advisories and no longer receives fixes. `composer.json` lists the three exempted packages (`laravel/framework`, `league/flysystem`, `nesbot/carbon`); Composer still blocks vulnerable versions of all others. Laravel 8.83 is the last Laravel 8 release and fixes part of them.
- Client files are stored in `storage/app/documents` and are served only after a permission check.
- The text editor is CKEditor 5 (GPL), stored in `public/vendor`.
