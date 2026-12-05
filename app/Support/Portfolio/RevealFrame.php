<?php

namespace App\Support\Portfolio;

/**
 * How one X-ray Reveal photo sits in the shared 4:3 frame. The photo starts
 * fitted to cover the frame, centred; then it is shifted (x, y: percent of
 * the frame's width and height), zoomed (scale) and rotated (degrees,
 * clockwise) about its centre. Everything is relative to the frame, so the
 * same values line up at every screen size.
 *
 * The same maths runs in the browser (resources/js/lib/reveal-frame.ts and
 * the admin editor); keep the three in step.
 */
final readonly class RevealFrame
{
    public const float ASPECT = 4 / 3;

    public const float MAX_SHIFT = 50.0;

    public const float MIN_SCALE = 1.0;

    public const float MAX_SCALE = 4.0;

    public const float MAX_ROTATE = 15.0;

    public function __construct(
        public float $x = 0.0,
        public float $y = 0.0,
        public float $scale = 1.0,
        public float $rotate = 0.0,
    ) {}

    /**
     * @param  array<string, mixed>|null  $values
     */
    public static function fromArray(?array $values): self
    {
        $number = fn (string $key, float $default): float => is_numeric($values[$key] ?? null) ? (float) $values[$key] : $default;

        return new self(
            x: self::clamp($number('x', 0.0), -self::MAX_SHIFT, self::MAX_SHIFT),
            y: self::clamp($number('y', 0.0), -self::MAX_SHIFT, self::MAX_SHIFT),
            scale: self::clamp($number('scale', 1.0), self::MIN_SCALE, self::MAX_SCALE),
            rotate: self::clamp($number('rotate', 0.0), -self::MAX_ROTATE, self::MAX_ROTATE),
        );
    }

    /**
     * Rounded, so the fingerprint ignores floating-point noise.
     *
     * @return array{x: float, y: float, scale: float, rotate: float}
     */
    public function toArray(): array
    {
        return [
            'x' => round($this->x, 2),
            'y' => round($this->y, 2),
            'scale' => round($this->scale, 3),
            'rotate' => round($this->rotate, 2),
        ];
    }

    public function withoutRotation(): self
    {
        return new self($this->x, $this->y, $this->scale, 0.0);
    }

    /**
     * True when the photo fills the frame: no empty corners or edges.
     * `$imageAspect` is the photo's width divided by its height.
     */
    public function coversFrame(float $imageAspect): bool
    {
        // Frame of 4 × 3 units, centred on the origin.
        [$baseWidth, $baseHeight] = $imageAspect >= self::ASPECT
            ? [3 * $imageAspect, 3.0]
            : [4.0, 4 / $imageAspect];

        $halfWidth = $baseWidth * $this->scale / 2;
        $halfHeight = $baseHeight * $this->scale / 2;
        $centreX = $this->x / 100 * 4;
        $centreY = $this->y / 100 * 3;
        $angle = deg2rad($this->rotate);
        $cos = cos($angle);
        $sin = sin($angle);

        foreach ([[-2, -1.5], [2, -1.5], [2, 1.5], [-2, 1.5]] as [$cornerX, $cornerY]) {
            $dx = $cornerX - $centreX;
            $dy = $cornerY - $centreY;

            // The corner in the photo's own (unrotated) coordinates.
            $localX = $dx * $cos + $dy * $sin;
            $localY = -$dx * $sin + $dy * $cos;

            if (abs($localX) > $halfWidth + 0.001 || abs($localY) > $halfHeight + 0.001) {
                return false;
            }
        }

        return true;
    }

    private static function clamp(float $value, float $min, float $max): float
    {
        return max($min, min($max, $value));
    }
}
