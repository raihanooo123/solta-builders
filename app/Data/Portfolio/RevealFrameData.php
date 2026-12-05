<?php

namespace App\Data\Portfolio;

use App\Support\Portfolio\RevealFrame;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** How a reveal photo sits in the 4:3 frame (see RevealFrame). */
#[TypeScript]
class RevealFrameData extends Data
{
    public function __construct(
        public float $x,
        public float $y,
        public float $scale,
        public float $rotate,
    ) {}

    public static function fromFrame(RevealFrame $frame): self
    {
        $values = $frame->toArray();

        return new self($values['x'], $values['y'], $values['scale'], $values['rotate']);
    }
}
