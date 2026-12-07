<?php

/*
 * A stand-in for postcodes.io for the Playwright server (php -S router).
 * Every well-formed postcode or district gets a made-up but steady position
 * in South East England; "ZZ" codes are unknown. Positions are not real.
 */
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

if (preg_match('~^/(postcodes|outcodes)/([A-Z0-9 ]{2,8})$~i', $path, $match) !== 1 || str_starts_with(strtoupper($match[2]), 'ZZ')) {
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['status' => 404, 'error' => 'Not found']);

    return true;
}

$hash = crc32(strtoupper(str_replace(' ', '', $match[2])));

header('Content-Type: application/json');
echo json_encode(['status' => 200, 'result' => [
    'latitude' => round(51.30 + ($hash % 800) / 1000, 6),
    'longitude' => round(-0.90 + (intdiv($hash, 800) % 1500) / 1000, 6),
]]);

return true;
