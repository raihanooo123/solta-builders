<?php

namespace App\Http\Controllers\Site;

use App\Actions\Site\CreateCallback;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCallbackRequest;
use Illuminate\Http\RedirectResponse;

class CallbackController extends Controller
{
    /**
     * Back to /contact, which shows the reference in place of the form.
     */
    public function __invoke(StoreCallbackRequest $request, CreateCallback $createCallback): RedirectResponse
    {
        $lead = $createCallback($request);

        return to_route('contact')->with('callback_reference', $lead->reference);
    }
}
