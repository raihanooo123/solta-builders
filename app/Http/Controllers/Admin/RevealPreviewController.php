<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Site\BuildProjectPage;
use App\Data\Home\SeoData;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin preview of a project page with its X-ray Reveal as it stands
 * (published or not). Needs a valid, unexpired signed URL from the reveal
 * editor and a signed-in editor or owner with two-factor sign-in. Opening
 * it records the preview, but only if nothing has changed since the link
 * was made (the `fingerprint` it carries). Never cached or indexed.
 */
class RevealPreviewController extends Controller
{
    public function __invoke(Request $request, Project $project, BuildProjectPage $buildPage): Response|RedirectResponse
    {
        abort_unless($request->hasValidSignature(), 403);

        $user = $request->user();
        $panel = Filament::getPanel('admin');

        if (! $user instanceof User) {
            return redirect()->guest($panel->getLoginUrl());
        }

        abort_unless($user->canAccessPanel($panel) && $user->can('update', $project) && $user->hasTwoFactorEnabled(), 403);

        $reveal = $project->reveal;
        abort_if($reveal === null, 404);

        $reveal->recordPreview($request->string('fingerprint')->toString());

        $seo = new SeoData(
            title: __('admin.reveal.preview_title', ['project' => $project->title]),
            description: null,
            canonical: route('projects.show', $project, absolute: true),
            noindex: true,
        );

        $response = Inertia::render('projects/show', [
            'project' => $buildPage($project, draftReveal: true)->toArray(),
            'seo' => $seo->toArray(),
            'revealPreview' => true,
        ])->withViewData(['seo' => $seo, 'jsonLd' => []])->toResponse($request);

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
