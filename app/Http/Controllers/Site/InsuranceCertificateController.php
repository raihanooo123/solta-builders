<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\InsurancePolicy;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An insurance certificate from the private disk, only for a policy that is
 * shown on the site, current, and whose certificate the owner made public.
 * Anything else is a 404, so expired or private certificates never leak.
 */
class InsuranceCertificateController extends Controller
{
    public function __invoke(Request $request, int $policy): Response
    {
        $record = InsurancePolicy::query()->find($policy);

        abort_unless($record instanceof InsurancePolicy && $record->hasPublicCertificate(), 404);

        $media = $record->getFirstMedia(InsurancePolicy::CERTIFICATE);
        abort_if($media === null, 404);

        $response = $media->toInlineResponse($request);
        $response->headers->set('X-Robots-Tag', 'noindex');
        $response->headers->set('Cache-Control', 'private, max-age=0, must-revalidate');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
