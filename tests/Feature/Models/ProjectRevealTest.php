<?php

use App\Models\ProjectReveal;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Storage::fake('public');
});

/**
 * A reveal with both photos (4:3, so the default frame fills it).
 */
function revealWithPhotos(): ProjectReveal
{
    $reveal = ProjectReveal::factory()->create();

    foreach (['finished', 'behind'] as $collection) {
        $reveal->addMedia(makeTestPng(400, 300, [120, 120, 120], ['x' => 0, 'y' => 0, 'width' => 10, 'height' => 10]))
            ->withCustomProperties(['alt' => ucfirst($collection), 'source' => 'Own photo'])
            ->toMediaCollection($collection);
    }

    return $reveal->refresh();
}

/**
 * Walks a reveal through every gate and publishes it.
 */
function publishedReveal(): ProjectReveal
{
    $reveal = revealWithPhotos();
    $reveal->confirmAlignment();
    $reveal->savePins([['text' => 'Steel beam', 'x' => 50, 'y' => 30]]);
    $reveal->recordPreview((string) $reveal->contentFingerprint());
    $reveal->publish();

    return $reveal;
}

test('a reveal cannot be published until each gate passes, in turn', function () {
    expect(ProjectReveal::factory()->create()->blockers())->toContain('photos');

    $reveal = revealWithPhotos();
    expect($reveal->blockers())->toBe(['alignment', 'preview'])
        ->and(fn () => $reveal->publish())->toThrow(ValidationException::class);

    $reveal->confirmAlignment();
    expect($reveal->blockers())->toBe(['preview']);

    $reveal->recordPreview((string) $reveal->contentFingerprint());
    $reveal->publish();

    expect($reveal->isLive())->toBeTrue()
        ->and($reveal->published_at)->not->toBeNull();
});

test('changing the crop or alignment takes the reveal off the site until it is reconfirmed, the pins rechecked and previewed again', function (array $finished, array $behind) {
    $reveal = publishedReveal();

    $reveal->saveFrames($finished, $behind);

    expect($reveal->isLive())->toBeFalse()
        ->and($reveal->changedSincePublishing())->toBeTrue()
        ->and($reveal->blockers())->toBe(['alignment', 'pins', 'preview']);

    $reveal->confirmAlignment();
    $reveal->savePins($reveal->pinList());
    $reveal->recordPreview((string) $reveal->contentFingerprint());
    $reveal->publish();

    expect($reveal->isLive())->toBeTrue();
})->with([
    'crop' => [['x' => 2, 'y' => 0, 'scale' => 1.2, 'rotate' => 0], []],
    'alignment' => [[], ['x' => 0, 'y' => 1, 'scale' => 1.1, 'rotate' => 1.5]],
]);

test('replacing either photo takes the reveal off the site and voids the alignment, pin check and preview', function (string $collection) {
    $reveal = publishedReveal();

    $reveal->addMedia(makeTestPng(400, 300, [10, 10, 10], ['x' => 0, 'y' => 0, 'width' => 10, 'height' => 10]))
        ->withCustomProperties(['alt' => 'New', 'source' => 'Own photo'])
        ->toMediaCollection($collection);
    $reveal->refresh();

    expect($reveal->isLive())->toBeFalse()
        ->and($reveal->blockers())->toBe(['alignment', 'pins', 'preview']);
})->with(['finished', 'behind']);

test('changing a pin needs a fresh preview but keeps the alignment confirmed', function () {
    $reveal = publishedReveal();

    $reveal->savePins([['text' => 'Steel beam on padstones', 'x' => 52, 'y' => 30]]);

    expect($reveal->isLive())->toBeFalse()
        ->and($reveal->blockers())->toBe(['preview']);
});

test('a preview only counts for the version it showed', function () {
    $reveal = revealWithPhotos();
    $reveal->confirmAlignment();
    $openedBeforeChange = (string) $reveal->contentFingerprint();

    $reveal->savePins([['text' => 'Insulation', 'x' => 40, 'y' => 10]]);

    expect($reveal->recordPreview($openedBeforeChange))->toBeFalse()
        ->and($reveal->blockers())->toBe(['preview']);
});

test('an alignment that leaves part of the frame empty cannot be confirmed', function (array $behind) {
    $reveal = revealWithPhotos();
    $reveal->saveFrames([], $behind);

    expect(fn () => $reveal->confirmAlignment())->toThrow(ValidationException::class)
        ->and($reveal->blockers())->toContain('coverage', 'alignment');
})->with([
    'shifted' => [['x' => 10]],
    'rotated without zooming' => [['rotate' => 5]],
]);

test('pins: up to three, each with a short label inside the frame', function (array $pins, string $error) {
    $reveal = revealWithPhotos();

    try {
        $reveal->savePins($pins);
        $this->fail('Expected the pins to be refused.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey($error);
    }

    expect($reveal->refresh()->pinList())->toBe([]);
})->with([
    'four pins' => [array_fill(0, 4, ['text' => 'Beam', 'x' => 10, 'y' => 10]), 'pins'],
    'no label' => [[['text' => ' ', 'x' => 10, 'y' => 10]], 'pins.0.text'],
    'label too long' => [[['text' => str_repeat('a', 61), 'x' => 10, 'y' => 10]], 'pins.0.text'],
    'outside the frame' => [[['text' => 'Beam', 'x' => 101, 'y' => 10]], 'pins.0.x'],
]);
