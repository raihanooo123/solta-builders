<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * The combined size of an array of uploads must not exceed $kilobytes.
 */
class TotalUploadSize implements ValidationRule
{
    public function __construct(private int $kilobytes) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $bytes = 0;

        foreach (is_array($value) ? $value : [] as $file) {
            $bytes += $file instanceof UploadedFile ? (int) $file->getSize() : 0;
        }

        if ($bytes > $this->kilobytes * 1024) {
            $fail('site.validation.files_total')->translate(['max' => (string) round($this->kilobytes / 1024)]);
        }
    }
}
