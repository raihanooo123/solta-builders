<?php

namespace App\Models\Concerns;

use App\Models\Scopes\HideDemoDataScope;

/**
 * For models with an `is_demo` column. Demo rows are hidden unless
 * `solta.show_demo_data` is enabled.
 */
trait IsDemoContent
{
    public static function bootIsDemoContent(): void
    {
        static::addGlobalScope(new HideDemoDataScope);
    }

    public function initializeIsDemoContent(): void
    {
        $this->mergeCasts(['is_demo' => 'boolean']);
    }
}
