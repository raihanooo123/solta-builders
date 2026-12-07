<?php

namespace App\Http\Controllers\Site;

use App\Actions\Site\CheckCoverage;
use App\Http\Controllers\Controller;
use App\Rules\UkPostcode;
use App\Settings\SiteSettings;
use App\Support\Postcodes\Postcode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The postcode checker (hero teaser, quote form step 1 and the coverage
 * map). Rate limited.
 */
class CoverageCheckController extends Controller
{
    public function __invoke(Request $request, CheckCoverage $checkCoverage, SiteSettings $site): JsonResponse
    {
        $validated = $request->validate(['postcode' => ['required', 'string', new UkPostcode]]);
        $postcode = Postcode::parse($validated['postcode']);
        abort_if($postcode === null, 422);

        $result = $checkCoverage($postcode);

        return response()->json([
            'postcode' => $postcode->formatted,
            'outcome' => $result->outcome->value,
            'message' => $site->coverageMessage($result->outcome),
            'quoteHref' => route('quote.create', ['postcode' => $postcode->formatted], absolute: false),
            // For the coverage map's pin; null when postcodes.io could not place it.
            'latitude' => $result->lookup->latitude,
            'longitude' => $result->lookup->longitude,
        ]);
    }
}
