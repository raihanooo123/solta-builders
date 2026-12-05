<?php

namespace App\Data\Portfolio;

use App\Data\Home\ImageData;
use App\Models\ProjectReveal;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A project's X-ray Reveal: the finished photo, the aligned behind-the-finish photo and its pins. */
#[TypeScript]
class RevealData extends Data
{
    /**
     * @param  array<int, RevealPinData>  $pins
     */
    public function __construct(
        public ImageData $finished,
        public RevealFrameData $finishedFrame,
        public ImageData $behind,
        public RevealFrameData $behindFrame,
        #[DataCollectionOf(RevealPinData::class)]
        public array $pins,
    ) {}

    /** Null until both photos are uploaded and processed. */
    public static function fromReveal(ProjectReveal $reveal): ?self
    {
        $finished = $reveal->photo('finished');
        $behind = $reveal->photo('behind');

        if ($finished === null || $behind === null) {
            return null;
        }

        return new self(
            finished: $finished,
            finishedFrame: RevealFrameData::fromFrame($reveal->finishedFrame()),
            behind: $behind,
            behindFrame: RevealFrameData::fromFrame($reveal->behindFrame()),
            pins: array_map(fn (array $pin): RevealPinData => new RevealPinData($pin['text'], $pin['x'], $pin['y']), $reveal->pinList()),
        );
    }
}
