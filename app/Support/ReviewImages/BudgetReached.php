<?php

namespace App\Support\ReviewImages;

use RuntimeException;

/** The run's request limit (or the API's remaining quota) would be exceeded. */
final class BudgetReached extends RuntimeException {}
