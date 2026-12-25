#!/bin/sh
# Starts the app for Playwright on port 8400 with a throwaway SQLite database,
# separate from the local MySQL data. Turnstile is switched off; postcodes.io
# is replaced by a local stand-in (tests/e2e/postcodes-stub.php) giving
# made-up positions, so the coverage map has places and a pin.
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
export POSTCODES_IO_URL=http://127.0.0.1:8401
export INERTIA_SSR_ENABLED=false
export QUOTE_RATE_LIMIT=100        # every journey shares one IP
export SOLTA_DEV_PREVIEW=1          # built assets, even if a Vite dev server is running
export QUEUE_CONVERSIONS_BY_DEFAULT=false  # image renditions made at once (the queue is off)

php -S 127.0.0.1:8401 tests/e2e/postcodes-stub.php > /dev/null 2>&1 &
STUB=$!
trap 'kill $STUB 2>/dev/null' EXIT INT TERM
sleep 1

rm -f "$DB_DATABASE" && touch "$DB_DATABASE"
php artisan migrate:fresh --seed --force --no-interaction > /dev/null
# Estimator on; campaign tracking offered (so the cookie banner shows); two old URLs.
php artisan tinker --execute '$s = app(App\Settings\SiteSettings::class); $s->estimator_enabled = true; $s->attribution_consent_enabled = true; $s->save(); App\Models\Redirect::create(["from_path" => "/old-extensions", "to_path" => "/services/house-extensions"]); App\Models\Redirect::create(["from_path" => "/old-offer", "status_code" => 410]);' > /dev/null
# Enquiry journeys: contact numbers, weekday hours and a Christmas closure.
php artisan tinker --execute '$c = app(App\Settings\CompanySettings::class); $c->phone = "01632 960123"; $c->whatsapp = "07700 900123"; $h = fn (string $o, string $cl) => ["closed" => false, "periods" => [["opens" => $o, "closes" => $cl]]]; $c->opening_hours = [["day" => "monday", ...$h("08:00", "17:30")], ["day" => "tuesday", ...$h("08:00", "17:30")], ["day" => "wednesday", ...$h("08:00", "17:30")], ["day" => "thursday", ...$h("08:00", "17:30")], ["day" => "friday", ...$h("08:00", "17:30")], ["day" => "saturday", ...$h("09:00", "13:00")], ["day" => "sunday", "closed" => true, "periods" => []]]; $c->closures = [["date" => "2026-12-25", "label" => "Christmas Day"]]; $c->save();' > /dev/null
# Admin journey: an owner with a known authenticator secret, and one new lead.
php artisan tinker --execute '$u = new App\Models\User; $u->forceFill(["name" => "E2E Owner", "email" => "owner@e2e.test", "password" => "e2e-password-123", "is_admin" => true, "role" => "owner", "app_authentication_secret" => "JBSWY3DPEHPK3PXP"])->save(); App\Models\Lead::factory()->create(["reference" => "SB-E2E-0001", "name" => "Admin Journey"]);' > /dev/null
# Portfolio journey: the grid on (two earlier-work demo projects with covers meet
# a minimum of 2), generated test images on one project and two inspiration photos.
php artisan tinker --execute '
$png = function (array $rgb): string { $i = imagecreatetruecolor(1600, 1200); imagefill($i, 0, 0, imagecolorallocate($i, ...$rgb)); $p = tempnam(sys_get_temp_dir(), "e2e").".png"; imagepng($i, $p); return $p; };
$s = app(App\Settings\SiteSettings::class); $s->portfolio_min_projects = 2; $s->save();
$project = App\Models\Project::query()->where("slug", "demo-single-storey-rear-extension-with-roof-lights")->firstOrFail();
$project->addMedia($png([90, 110, 120]))->withCustomProperties(["alt" => "Test cover", "source" => "Generated test image"])->toMediaCollection("cover");
App\Models\Project::query()->where("slug", "demo-victorian-terrace-full-renovation")->firstOrFail()->addMedia($png([120, 100, 90]))->withCustomProperties(["alt" => "Test cover 2", "source" => "Generated test image"])->toMediaCollection("cover");
foreach ([[150, 130, 110], [110, 150, 130]] as $n => $rgb) { $project->addMedia($png($rgb))->withCustomProperties(["alt" => "Test photo ".($n + 2), "caption" => "Test caption ".($n + 2), "source" => "Generated test image"])->toMediaCollection("gallery"); }
$pair = $project->comparisons()->firstOrFail();
$pair->addMedia($png([60, 60, 60]))->withCustomProperties(["alt" => "Before test"])->toMediaCollection("before");
$pair->addMedia($png([200, 200, 200]))->withCustomProperties(["alt" => "After test"])->toMediaCollection("after");
$service = App\Models\Service::query()->where("slug", "kitchen-renovations")->firstOrFail();
// Video journey: a YouTube video (with a poster and transcript) on the extensions page.
$extensions = App\Models\Service::query()->where("slug", "house-extensions")->firstOrFail();
$extensions->update(["video_url" => "https://www.youtube.com/watch?v=dQw4w9WgXcQ", "video_title" => "Test extension video", "video_transcript" => "Test transcript text."]);
$extensions->addMedia($png([70, 80, 90]))->toMediaCollection("video_poster");
foreach ([1, 2] as $n) { $service->addMedia($png([180, 170, 150]))->withCustomProperties(["alt" => "Test kitchen $n", "caption" => "Test kitchen $n", "credit" => "Test Photographer", "source" => "Generated test image"])->toMediaCollection("inspiration"); }
' > /dev/null
# Review journey: a won lead with one open review link per Playwright project.
php artisan tinker --execute '$lead = App\Models\Lead::factory()->won()->create(["reference" => "SB-E2E-0002", "name" => "Sam Example"]); foreach (["mobile", "desktop"] as $project) { App\Models\ReviewInvite::factory()->for($lead)->withToken(str_pad("e2e-review-".$project, 48, "0"))->create(); }' > /dev/null
php artisan cache:clear > /dev/null
php artisan serve --host=127.0.0.1 --port=8400 --no-reload
