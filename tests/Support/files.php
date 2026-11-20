<?php

use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Minimal files whose *contents* identify their type (the upload rule checks
 * contents, not names), optionally padded to a size in kilobytes.
 */
function fakeUpload(string $name, string $type, int $kilobytes = 1): UploadedFile
{
    $header = match ($type) {
        'jpeg' => "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00",
        'png' => "\x89PNG\r\n\x1a\n\x00\x00\x00\rIHDR",
        'pdf' => "%PDF-1.4\n",
        'heic' => pack('N', 24).'ftypheic'.pack('N', 0).'mif1heic',
        'heif' => pack('N', 24).'ftypmif1'.pack('N', 0).'mif1heic',
        'text' => "MZ this is not an image\n",
    };

    $path = tempnam(sys_get_temp_dir(), 'upload-');
    file_put_contents($path, $header.str_repeat("\0", max(0, $kilobytes * 1024 - strlen($header))));

    return new UploadedFile($path, $name, null, null, true);
}

/**
 * One switchable fake for postcodes.io and Turnstile, so a test can change the
 * answer after beforeEach (Laravel uses the first matching fake).
 *
 * @param  array{postcodes?: Response|callable|null, turnstile?: bool}  $state
 */
function fakeServices(array $state = []): void
{
    $GLOBALS['fakeServices'] = [...($GLOBALS['fakeServices'] ?? []), ...$state];

    if ($GLOBALS['fakeServicesRegistered'] ?? false) {
        return;
    }

    $GLOBALS['fakeServicesRegistered'] = true;

    Http::fake(function (Request $request) {
        $state = $GLOBALS['fakeServices'];

        if (str_contains($request->url(), 'challenges.cloudflare.com')) {
            return Http::response(['success' => $state['turnstile'] ?? true]);
        }

        if (str_contains($request->url(), 'api.postcodes.io')) {
            $postcodes = $state['postcodes'] ?? null;

            return is_callable($postcodes)
                ? $postcodes($request)
                : ($postcodes ?? Http::response(['result' => ['latitude' => 51.8787, 'longitude' => -0.4200]]));
        }

        return null;
    });
}

/**
 * A valid quote request (tests/Feature/Quote, Seo/ConsentTest).
 *
 * * @return array<string, mixed>
 */
function validQuote(array $overrides = []): array
{
    $overrides = array_map(fn ($value) => $value instanceof Closure ? $value() : $value, $overrides);

    return [
        'postcode' => 'lu1 1aa',
        'service_id' => null,
        'description' => 'A single-storey rear extension, about 4 by 3 metres.',
        'timeframe' => 'within_3_months',
        'budget_band' => '25k_50k',
        'name' => 'Sam Example',
        'email' => 'sam@example.org',
        'phone' => '07700 900123',
        'preferred_contact_method' => 'whatsapp',
        'customer_type' => 'homeowner',
        'contact_consent' => '1',
        'marketing_consent' => '0',
        'turnstile_token' => 'token',
        'website' => '',
        'form_token' => Crypt::encryptString((string) now()->subMinute()->timestamp),
        ...$overrides,
    ];
}
