# HourTrack

A personal, hour-by-hour time tracker. Start a timer or log time by hand, then see your day as a 24-hour ring coloured by what took up each hour, with totals and 7/30-day reports.

- Laravel 12 on PHP 8.5, Blade, plain CSS and [Alpine.js](https://alpinejs.dev) (vendored in `public/js`, no Node or build step)
- SQLite for local development, MySQL in production
- Dark, mobile-first, and installable to a phone home screen

## Features

- **Accounts**: login, logout, register. The first account can always register; after that registration is closed unless `ALLOW_REGISTRATION=true`. Login is throttled (5 failed attempts per email and IP per minute).
- **Categories**: your own names and colours. New accounts get Sleep, Work/Study, Prayer, Meals, Exercise, Family & Social, Rest/Leisure and Commute/Errands. Deleting a category keeps its entries as uncategorized.
- **Timer**: start with a task and category (this stops any running timer first), stop, and a live elapsed counter.
- **Manual entries**: date, start, end, task and category. The end must be after the start.
- **Home = the day's plan** (`/`): after login you land on a colourful overview of the day: date, a progress ring, done/doing/to do/skipped counts and planned vs tracked hours; a **Now** spotlight with big Done/Doing/Skip buttons; a category-coloured timeline of every task (filters All/Left/Done/Skipped, one-tap status buttons, start timer, edit or move to another time, remove); quick add with optional finish time, category and repeat; and planned vs tracked time per category. The timer sits below, and the ring, totals and entries are folded under *Tracked time*.
- **Day view** (`/?date=YYYY-MM-DD`): a 24-hour ring with one wedge per hour, coloured by the category that took most of that hour, a tap/hover breakdown in minutes, a "now" hand on today, totals with tracked and unlogged time, and the entry list. Entries that cross midnight are clipped to each day.
- **Daily planner** (`/plan?date=YYYY-MM-DD`): all 24 hours listed, each with as many planned tasks as you like (title, category and an optional finish time; a task from 08:00 to 10:00 also shows a "continues" link at 09:00). Set each task's status by hand: To do, In progress, Done or Skipped. Edit, move to another hour or delete a task. Today's current hour is highlighted, and a "Planned" filter hides empty hours. Planned tasks are separate from tracked time entries.
- **Calendar** (`/calendar?date=YYYY-MM-DD`): a month grid showing how many tasks each day has and how many are done. Tap a day to see and manage its tasks right below the grid (change status, edit, delete, add), or open its full day planner. The week starts on Monday; set `WEEK_START` (0 = Sunday, 6 = Saturday) to change it.
- **Repeating tasks** (`/plan/repeating`): pick *Repeat* when adding a task (every day, chosen weekdays, every 2 weeks on chosen weekdays, or monthly), with an optional end date. Each day gets its own copy with its own status, created the first time that day is shown. Removing one day's copy leaves the rest. Editing a series updates upcoming days you haven't marked; *Stop repeating* ends it after today and keeps the history; *Delete series* removes every day.
- **Weekly review** (`/review?week=YYYY-MM-DD`): one week (any date in it) with planned tasks done vs skipped, a per-day chart, each repeating task's score, skipped and unmarked tasks, tracked hours by category with the top 3, and a comparison with the week before. Uses `WEEK_START`.
- **Offline**: a service worker (`public/sw.js`) caches the app's CSS/JS/icons and every page you open, so the home-screen app opens offline and shows the last saved copy with an "offline" banner. Pages never opened show `offline.html`, which lists what is saved. Changes can't be saved offline. Saved pages are cleared on log out. Needs HTTPS (or localhost).
- **Reports**: last 7 or 30 days, hours per category, a stacked bar per day, the daily average and percentage shares.

Every query is scoped to the logged-in user. Another user's entries and categories return 404.

## Requirements

- PHP 8.5 (`composer.json` requires `^8.5`) with `pdo_sqlite` (local) or `pdo_mysql` (production), `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `fileinfo`
- Composer 2
- Nginx with PHP 8.5-FPM in production
- MySQL 8 / MariaDB 10.6+ in production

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
| `WEEK_START` | `1` | First day of the calendar week: `0` Sunday, `1` Monday, `6` Saturday. |
| `DB_CONNECTION` | `sqlite` | Use `mysql` in production with `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. |

## Deploying with Nginx (aaPanel or plain server)

These steps assume a Linux host with Nginx, PHP 8.5-FPM, Composer and MySQL, for example an aaPanel site.

1. **Create the site and database.** In aaPanel add a site for your domain with PHP 8.5, and create a MySQL database and user.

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

8. **Nginx config.** A complete, tested server block is in [`deploy/nginx.conf.example`](deploy/nginx.conf.example). It sends every request to `public/index.php`, caches static assets, and refuses `.env`, other dotfiles and any other `.php` file.
   - **aaPanel:** in the site's *URL rewrite* tab pick `laravel5` (or paste the `location /` block from the example). In the site's *Config* tab, make sure PHP 8.5 is selected; aaPanel's FPM socket is `unix:/tmp/php-cgi-85.sock`.
   - **Plain Nginx:** copy the example to `/etc/nginx/sites-available/hourtrack`, set `server_name`, `root` (ending in `/public`) and `fastcgi_pass` (`unix:/run/php/php8.5-fpm.sock` on Debian/Ubuntu), link it into `sites-enabled`, then run `sudo nginx -t && sudo systemctl reload nginx`.
   - On a plain server the PHP-FPM user is usually `www-data` rather than `www`, so use that in step 6.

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

After changing `public/sw.js` or `public/offline.html`, bump `VERSION` at the top of `sw.js` so phones drop the old caches. Add the `location = /sw.js` block from `deploy/nginx.conf.example` so the service worker is never cached for long.

### Troubleshooting

- **500 error right after deploy**: check `storage/logs/laravel.log`, confirm `storage` and `bootstrap/cache` are writable, and that `APP_KEY` is set.
- **404 on every page except `/`**: the `try_files` rewrite is missing (step 8).
- **502 Bad Gateway**: `fastcgi_pass` points at the wrong PHP-FPM socket, or PHP 8.5-FPM isn't running.
- **You see a file listing or `.env`**: the document root is not `/public` (step 7).
- **"419 Page Expired" on forms**: the session cookie is not being kept; check `APP_URL` matches your domain and HTTPS is on when `SESSION_SECURE_COOKIE=true`.

## Add to your phone's home screen

- **iPhone (Safari)**: Share, then *Add to Home Screen*.
- **Android (Chrome)**: menu, then *Add to Home screen* or *Install app*.

It opens full screen with the dark theme. After you've opened it once online, it also opens offline and shows the pages you viewed last; changes need a connection.

## Licence

MIT. Alpine.js is MIT licensed.
