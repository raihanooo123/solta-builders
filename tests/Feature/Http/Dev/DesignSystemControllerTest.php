<?php

use Inertia\Testing\AssertableInertia;

test('the design preview is not available outside local development', function (string $environment) {
    app()['env'] = $environment;

    $this->get('/_design')->assertNotFound();
})->with(['production', 'staging', 'testing']);

test('the design preview renders locally with trust data and the shared brand', function () {
    app()['env'] = 'local';

    $this->get('/_design')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dev/design-system')
            ->has('trustSummary.coverageLabel')
            ->has('projectTypeBadges', 2)
            ->has('brand.name'));
});
