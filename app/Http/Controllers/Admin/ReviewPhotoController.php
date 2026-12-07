<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows a customer's review photo that is still awaiting approval (private
 * disk) to a signed-in admin, through a short-lived signed URL. Used for the
 * previews in the moderation screens.
 */
class ReviewPhotoController extends Controller
{
    public function __invoke(Request $request, Media $media): Response|RedirectResponse
    {
        abort_unless($request->hasValidSignature(), 403);
        abort_unless($media->model instanceof Testimonial && $media->collection_name === Testimonial::SUBMITTED_PHOTOS, 404);

        $user = $request->user();
        $panel = Filament::getPanel('admin');

        if (! $user instanceof User) {
            return redirect()->guest($panel->getLoginUrl());
        }

        abort_unless($user->canAccessPanel($panel) && $user->can('update', $media->model), 403);

        $response = response()->file($media->getPath(), ['Content-Type' => $media->mime_type]);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
