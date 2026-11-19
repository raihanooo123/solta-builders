<?php

namespace App\Rules;

use App\Support\Postcodes\Postcode;
use App\Support\Postcodes\PostcodeLookup;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A correctly formatted UK postcode that postcodes.io doesn't report as unknown
 * (if postcodes.io is unavailable, the format check alone decides).
 */
class UkPostcode implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $postcode = is_string($value) ? Postcode::parse($value) : null;

        if ($postcode === null) {
            $fail('site.validation.postcode_format')->translate();

            return;
        }

        if (! app(PostcodeLookup::class)->find($postcode)->exists) {
            $fail('site.validation.postcode_unknown')->translate();
        }
    }
}
