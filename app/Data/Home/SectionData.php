<?php

namespace App\Data\Home;

use Spatie\LaravelData\Data;

/**
 * Base for home page sections. Each subclass carries `type` so the front end
 * can pick the component.
 */
abstract class SectionData extends Data {}
