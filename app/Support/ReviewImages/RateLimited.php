<?php

namespace App\Support\ReviewImages;

use RuntimeException;

/** The photo API's hourly limit was reached; run the command again later to continue. */
final class RateLimited extends RuntimeException {}
