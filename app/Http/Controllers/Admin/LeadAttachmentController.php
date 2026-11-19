<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;

/**
 * Downloads a lead attachment from the private disk. Requires both a valid,
 * unexpired signed URL (from the new-lead email) and a signed-in admin; anyone
 * else is sent to the admin login, then back here.
 */
class LeadAttachmentController extends Controller
{
    public function __invoke(Request $request, Media $media): Response|RedirectResponse
    {
        abort_unless($request->hasValidSignature(), 403);
        abort_unless($media->model instanceof Lead && $media->collection_name === 'attachments', 404);

        $user = $request->user();
        $panel = Filament::getPanel('admin');

        if (! $user instanceof User) {
            return redirect()->guest($panel->getLoginUrl());
        }

        abort_unless($user->canAccessPanel($panel), 403);

        $response = response()->download(
            $media->getPath(),
            (string) $media->getCustomProperty('original_name', $media->file_name),
        );

        // Personal data: never cached by shared caches or the browser.
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
