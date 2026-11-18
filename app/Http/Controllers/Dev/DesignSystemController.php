<?php

namespace App\Http\Controllers\Dev;

use App\Actions\Site\BuildTrustSummary;
use App\Enums\ProjectType;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Local-only preview of the design system at /_design.
 */
class DesignSystemController extends Controller
{
    public function __invoke(BuildTrustSummary $buildTrustSummary): Response
    {
        abort_unless(app()->isLocal(), 404);

        return Inertia::render('dev/design-system', [
            'trustSummary' => $buildTrustSummary->handle(),
            'projectTypeBadges' => collect(ProjectType::cases())
                ->filter(fn (ProjectType $type): bool => $type->requiresDisclosure())
                ->map(fn (ProjectType $type): array => [
                    'type' => $type->value,
                    'badge' => $type->publicBadge(),
                    'disclosure' => $type->publicDisclosure(),
                ])
                ->values(),
        ]);
    }
}
