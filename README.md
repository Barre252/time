# HourTrack

A personal, hour-by-hour time tracker. Start a timer or log time by hand, then see your day as a 24-hour ring coloured by what took up each hour, with totals and 7/30-day reports.

- Laravel 12, PHP 8.2+, Blade, plain CSS and [Alpine.js](https://alpinejs.dev) (vendored in `public/js`, no Node or build step)
- SQLite for local development, MySQL in production
- Dark, mobile-first, and installable to a phone home screen

## Features

- **Accounts**: login, logout, register. The first account can always register; after that registration is closed unless `ALLOW_REGISTRATION=true`. Login is throttled (5 failed attempts per email and IP per minute).
- **Categories**: your own names and colours. New accounts get Sleep, Work/Study, Prayer, Meals, Exercise, Family & Social, Rest/Leisure and Commute/Errands. Deleting a category keeps its entries as uncategorized.
- **Timer**: start with a task and category (this stops any running timer first), stop, and a live elapsed counter.
- **Manual entries**: date, start, end, task and category. The end must be after the start.
- **Day view** (`/?date=YYYY-MM-DD`): a 24-hour ring with one wedge per hour, coloured by the category that took most of that hour, a tap/hover breakdown in minutes, a "now" hand on today, totals with tracked and unlogged time, and the entry list. Entries that cross midnight are clipped to each day.
- **Reports**: last 7 or 30 days, hours per category, a stacked bar per day, the daily average and percentage shares.

Every query is scoped to the logged-in user. Another user's entries and categories return 404.

## Requirements

- PHP 8.2 or newer with `pdo_sqlite` (local) or `pdo_mysql` (production), `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `fileinfo`
- Composer 2
- MySQL 5.7+ / MariaDB 10.3+ in production

## Local setup

```bash
git clone https://github.com/Barre252/time.git hourtrack
cd hourtrack
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

Open http://localhost:8000 and register. The first account is yours.

Optional demo account (`test@example.com` / `password`): `php artisan db:seed`. Because that creates the first user, registration will then be closed unless `ALLOW_REGISTRATION=true`.

### Tests

```bash
php artisan test
```

Feature tests cover auth and login throttling, the registration lock, timer start/stop, manual entry validation, midnight clipping, categories and data isolation between users.

## Configuration

| Key | Default | Notes |
| --- | --- | --- |
| `APP_TIMEZONE` | `Africa/Mogadishu` | All times are stored and shown in this timezone. Set it once, before you start logging. |
| `ALLOW_REGISTRATION` | `false` | The first account can always register. Set `true` to let more people sign up. |
| `DB_CONNECTION` | `sqlite` | Use `mysql` in production with `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. |

## Deploying to shared hosting / aaPanel

These steps assume a Linux host with PHP 8.2+, Composer and MySQL, for example an aaPanel site.

1. **Create the site and database.** In aaPanel add a site for your domain with PHP 8.2 or newer, and create a MySQL database and user.

2. **Upload the code** to the site folder, for example `/www/wwwroot/hourtrack.example.com`, with `git clone` or by uploading the files. Do not upload `vendor/`, `.env` or `database/database.sqlite`.

3. **Install dependencies** (no dev packages):

   ```bash
   cd /www/wwwroot/hourtrack.example.com
   composer install --no-dev --optimize-autoloader
   ```

4. **Create `.env`:**

   ```bash
   cp .env.example .env
   ```

   Then edit it:

   ```dotenv
   APP_NAME=HourTrack
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://hourtrack.example.com
   APP_TIMEZONE=Africa/Mogadishu
   ALLOW_REGISTRATION=false

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=hourtrack
   DB_USERNAME=hourtrack
   DB_PASSWORD=your-database-password

   LOG_LEVEL=error
   SESSION_SECURE_COOKIE=true
   ```

5. **Generate the app key and migrate:**

   ```bash
   php artisan key:generate --force
   php artisan migrate --force
   ```

6. **Set permissions** so PHP can write to `storage` and `bootstrap/cache`. On aaPanel the web user is `www`:

   ```bash
   chown -R www:www storage bootstrap/cache
   chmod -R 775 storage bootstrap/cache
   ```

7. **Point the document root to `/public`.** In aaPanel open the site's settings, go to *Site directory*, set *Running directory* to `/public`, and save. Turn off *Anti-XSS attack (open_basedir)* if it blocks access to the project folder. On other hosts, set the domain's document root to the `public` folder. Never serve the project root, because that would expose `.env`.

8. **URL rewrite.** On Nginx (aaPanel's default) choose the `laravel5` rewrite rule, or add:

   ```nginx
   location / {
       try_files $uri $uri/ /index.php?$query_string;
   }
   ```

   Apache uses the included `public/.htaccess`.

9. **Enable HTTPS** (aaPanel *SSL* tab, Let's Encrypt), then cache config for speed:

   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

10. **Register** at `https://your-domain/register`. That first account is the owner; registration closes automatically afterwards.

### Updating

```bash
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

If you change `.env` later, run `php artisan config:cache` again.

### Troubleshooting

- **500 error right after deploy**: check `storage/logs/laravel.log`, confirm `storage` and `bootstrap/cache` are writable, and that `APP_KEY` is set.
- **404 on every page except `/`**: the rewrite rule is missing (step 8).
- **You see a file listing or `.env`**: the document root is not `/public` (step 7).
- **"419 Page Expired" on forms**: the session cookie is not being kept; check `APP_URL` matches your domain and HTTPS is on when `SESSION_SECURE_COOKIE=true`.

## Add to your phone's home screen

- **iPhone (Safari)**: Share, then *Add to Home Screen*.
- **Android (Chrome)**: menu, then *Add to Home screen* or *Install app*.

It opens full screen with the dark theme. You need to be online, since there is no offline mode.

## Licence

MIT. Alpine.js is MIT licensed.
