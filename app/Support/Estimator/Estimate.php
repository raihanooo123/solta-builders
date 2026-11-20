<?php

namespace App\Support\Estimator;

/**
 * A calculated price range, already rounded for display.
 */
final readonly class Estimate
{
    /**
     * @param  array{rule_id: int, service_id: int, quantity: float|null, finish: string, extras: list<string>}  $inputs
     */
    public function __construct(
        public int $low,
        public int $high,
        public array $inputs,
        public bool $vatRegistered,
    ) {}

    public function display(): string
    {
        return __('site.estimate.range', ['low' => self::money($this->low), 'high' => self::money($this->high)]);
    }

    public function vatNote(): string
    {
        return $this->vatRegistered ? __('site.estimate.vat_registered') : __('site.estimate.vat_not_registered');
    }

    public static function money(int $pounds): string
    {
        return '£'.number_format($pounds);
    }
}
