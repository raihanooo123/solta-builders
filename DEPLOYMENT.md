# Deployment checklist

Production target: Hostinger VPS (PHP 8.4, MySQL 8, Node 22), Cloudflare in front.
Work through this list for the first deployment, and re-check it after server changes.
`php artisan solta:launch-check` must pass before the site goes live (it exits non-zero
while anything blocks launch).

## 1. Server software

- [ ] PHP 8.4 with `gd`, `fileinfo`, `intl`, `mbstring`, `pdo_mysql`, `exif`, `bcmath`, `zip`.
- [ ] **GD and AVIF.** Check `php -r 'var_dump(function_exists("imageavif"), gd_info()["AVIF Support"] ?? false);'`.
      Local MAMP has no AVIF support, so the site currently serves WebP only. If the server
      supports AVIF, it can be added later; until then nothing depends on it.
- [ ] **HEIC detection.** Upload types are checked from file contents (libmagic via `fileinfo`).
      Check with an iPhone photo: `file --mime-type IMG_0001.HEIC` should print `image/heic`.
      (Local libmagic does.) If it prints `application/octet-stream`, HEIC uploads will be
      refused: update the `file`/libmagic package.
- [ ] `cwebp` available (used by the image optimiser; optional but recommended).
- [ ] Node 22 for the SSR server and builds.
- [ ] `ffmpeg` (`apt install ffmpeg`), so imported project videos have their metadata
      (which can include where they were filmed) removed. Without it the importer warns.

## 2. Upload limits (must match the quote form: 5 files, 10 MB each, 30 MB total)

- [ ] `php.ini` (FPM and CLI): `upload_max_filesize = 60M`, `post_max_size = 64M` (admin video uploads are up to 50 MB; see config/livewire.php), and the web server's request body limit to match (nginx `client_max_body_size 64m`)
      (30 MB of files plus the form), `max_file_uploads = 10`, `memory_limit = 256M` or more.
- [ ] nginx: `client_max_body_size 32m;`
- [ ] Cloudflare: the request body limit on the current plan is above 32 MB.

## 3. Processes (Supervisor)

- [ ] **Queue worker** (lead emails, logo versions, image conversions):
      `php artisan queue:work --tries=3 --backoff=30 --max-time=3600`, `autorestart=true`.
      Without it, lead emails are never sent (leads are still saved).
- [ ] **SSR server**: `php artisan inertia:start-ssr`, `autorestart=true`. If it is down, pages
      fall back to client rendering (the launch check warns).
- [ ] **Scheduler**: cron `* * * * * php /path/artisan schedule:run`.
- [ ] After each deploy: `php artisan queue:restart` and restart the SSR process.

## 4. Email (soltabuilders.co.uk)

- [ ] **SPF** TXT record including the mail provider's servers, ending `-all` or `~all`.
- [ ] **DKIM** key published for the sending provider; signing enabled.
- [ ] **DMARC** TXT at `_dmarc.soltabuilders.co.uk`, starting with `p=none; rua=mailto:…`
      for monitoring, then `quarantine`/`reject` once reports are clean.
- [ ] `.env`: `MAIL_MAILER` (not `log`), host/port/credentials, `MAIL_FROM_ADDRESS` on the
      company domain (e.g. `hello@soltabuilders.co.uk`), `MAIL_FROM_NAME`.
- [ ] Send a test quote and check both emails arrive, pass SPF/DKIM/DMARC (view the headers)
      and the file links open after signing in to `/admin`.
- [ ] Lead notification addresses set in Site settings (launch check).

## 5. Cloudflare

- [ ] **Turnstile**: create a widget for `soltabuilders.co.uk`; set `TURNSTILE_SITE_KEY` and
      `TURNSTILE_SECRET_KEY` (the `.env.example` values are Cloudflare's always-pass test keys;
      the launch check blocks them). `TURNSTILE_ENABLED=true`.
- [ ] **Visitor IPs**: restrict the origin firewall to Cloudflare's IP ranges, then set
      `TRUSTED_PROXIES="*"` so rate limits (5 quotes per hour per IP) and lead records use the
      visitor's IP, not Cloudflare's. Without this, all visitors share the limit.
- [ ] Brotli/gzip compression on (Lighthouse mobile depends on it).
- [ ] Do not cache HTML responses (sessions, CSRF); cache `/build/*` and `/storage/*` assets.
- [ ] SSL mode Full (strict).

## 6. Application `.env`

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://soltabuilders.co.uk`
- [ ] `SHOW_DEMO_DATA=false`
- [ ] `ADMIN_EMAIL_DOMAINS=soltabuilders.co.uk`
- [ ] `INERTIA_SSR_ENABLED=true`, `INERTIA_SSR_THROW_ON_ERROR=false`
- [ ] `POSTCODES_IO_ENABLED=true`
- [ ] `QUEUE_CONNECTION=database` (or redis), `CACHE_STORE`, `SESSION_DRIVER` set.

## 7. Deploy steps

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build:ssr
php artisan migrate --force
php artisan db:seed --force          # first deploy only: brand, services, areas, menus, page drafts
php artisan solta:logo-variants      # light/dark logo versions
php artisan storage:link
php artisan data:cache-structures    # every deploy: the cached Laravel Data structures survive code changes
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart            # and restart the SSR process
php artisan solta:launch-check       # must pass before going live
```

## 8. Admin, scheduler and retention

- Scheduler (lead retention runs daily at 03:15): add the cron entry `* * * * * cd /path/to/site && php artisan schedule:run >> /dev/null 2>&1`.
- The queue worker (section 3) also delivers the admin's new-lead notifications.
- First admin: `php artisan solta:create-owner`. Every admin must set up two-factor sign-in (authenticator app) at first sign-in and keep the recovery codes; the launch check blocks while anyone has it off. Add editors in the admin under Settings → Users.
- Retention periods (Site settings → Retention: spam 30 days, lost 24 months, won 6 years by default) must be stated in the privacy notice.

## 9. Search engines, analytics and cookies

- Set `APP_ENV=production`. Any other value sends `X-Robots-Tag: noindex, nofollow` on every response and serves a `robots.txt` that blocks everything, so a staging site is never indexed.
- Do not create `public/robots.txt`: the web server would serve it instead of the generated one (the launch check blocks it).
- After the first deploy, submit `https://soltabuilders.co.uk/sitemap.xml` in Google Search Console and Bing Webmaster Tools.
- Share image: upload one in the admin (cropped to 1200×630), or run `php artisan solta:logo-variants` to generate the emerald/logo fallback. Existing service and area hero images need their sharing rendition once: `php artisan media-library:regenerate --only=og`.
- Analytics (optional, cookieless): set the provider (Plausible or Fathom) and the site domain or ID in Site settings. The script loads in production only. Create goals named exactly `Quote submitted` and `Estimate calculated`. Name the provider in the privacy notice and cookie policy (the launch check warns otherwise).
- Cookie banner: appears only when an optional category is switched on (currently only "Campaign tracking", Site settings `attribution_consent_enabled`). The cookie policy must then describe `solta_consent` and `solta_attribution`.

## 10. Content and legal (before launch; the launch check lists what is missing)

- [ ] Privacy notice (build step 9) names the processors: **postcodes.io** (postcode lookup for
      the coverage checker; the postcode is sent to it), **Cloudflare** (Turnstile spam check,
      CDN), the mail provider, and the hosting provider. States lead retention.
- [ ] ICO data protection fee paid.
- [ ] Lead data retention period decided (leads hold names, contact details, IP addresses
      and photos).

## 11. Importing real projects

Projects prepared locally in `storage/app/import/projects/` (one folder per project with a
`project.json`, photos and video; see `_example`) are imported with the same command on the server.
The folder is not in git: it holds photos of customers' homes.

- [ ] Copy it up: `rsync -av storage/app/import/projects/ user@server:/path/to/site/storage/app/import/projects/`
- [ ] Check first: `php artisan solta:import-projects --dry-run`, then run it without `--dry-run`.
      Importing again updates the projects from the folders (edits made in the admin since are replaced).
- [ ] The queue worker must be running, so the image sizes are made.
- [ ] Projects are imported unpublished unless `"publish": true`: check them, then publish in the admin.
- [ ] Back up `storage/app/public` with the database from now on: it holds the uploaded media.
