#!/bin/sh
# Starts the app for Playwright on port 8400 with a throwaway SQLite database,
# separate from the local MySQL data. External services are switched off:
# Turnstile and postcodes.io are covered by the Pest tests with fakes.
set -e
cd "$(dirname "$0")/../.."

export APP_ENV=e2e
export APP_URL=http://127.0.0.1:8400
export DB_CONNECTION=sqlite
export DB_DATABASE="$PWD/database/e2e.sqlite"
export CACHE_STORE=file
export SESSION_DRIVER=file
export QUEUE_CONNECTION=null        # emails and logo jobs are discarded
export MAIL_MAILER=array
export SHOW_DEMO_DATA=true         # demo estimator rates, for the estimator journey
export TURNSTILE_ENABLED=false
export POSTCODES_IO_ENABLED=false
export INERTIA_SSR_ENABLED=false
export QUOTE_RATE_LIMIT=100        # every journey shares one IP
export SOLTA_DEV_PREVIEW=1          # built assets, even if a Vite dev server is running

rm -f "$DB_DATABASE" && touch "$DB_DATABASE"
php artisan migrate:fresh --seed --force --no-interaction > /dev/null
# Estimator on; campaign tracking offered (so the cookie banner shows); two old URLs.
php artisan tinker --execute '$s = app(App\Settings\SiteSettings::class); $s->estimator_enabled = true; $s->attribution_consent_enabled = true; $s->save(); App\Models\Redirect::create(["from_path" => "/old-extensions", "to_path" => "/services/house-extensions"]); App\Models\Redirect::create(["from_path" => "/old-offer", "status_code" => 410]);' > /dev/null
# Admin journey: an owner with a known authenticator secret, and one new lead.
php artisan tinker --execute '$u = new App\Models\User; $u->forceFill(["name" => "E2E Owner", "email" => "owner@e2e.test", "password" => "e2e-password-123", "is_admin" => true, "role" => "owner", "app_authentication_secret" => "JBSWY3DPEHPK3PXP"])->save(); App\Models\Lead::factory()->create(["reference" => "SB-E2E-0001", "name" => "Admin Journey"]);' > /dev/null
php artisan cache:clear > /dev/null
exec php artisan serve --host=127.0.0.1 --port=8400 --no-reload
