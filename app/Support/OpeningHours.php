<?php

namespace App\Support;

use App\Data\OpeningHoursData;
use App\Enums\Weekday;

/**
 * Structured opening hours from CompanySettings: per day, either closed or one
 * or more open periods (split hours). Invalid entries are ignored, and days
 * that aren't set are simply not shown.
 */
final class OpeningHours
{
    /**
     * @param  array<string, array{closed: bool, periods: list<array{opens: string, closes: string}>}>  $days  keyed by Weekday value, in week order
     */
    private function __construct(private readonly array $days) {}

    /**
     * @param  array<int, mixed>  $entries
     */
    public static function fromSettings(array $entries): self
    {
        $parsed = [];

        foreach ($entries as $entry) {
            if (! is_array($entry) || ! is_string($entry['day'] ?? null)) {
                continue;
            }

            $day = Weekday::tryFrom($entry['day']);

            if ($day === null) {
                continue;
            }

            $periods = [];
            foreach (is_array($entry['periods'] ?? null) ? $entry['periods'] : [] as $period) {
                $opens = is_array($period) ? self::time($period['opens'] ?? null) : null;
                $closes = is_array($period) ? self::time($period['closes'] ?? null) : null;

                if ($opens !== null && $closes !== null && $opens < $closes) {
                    $periods[] = ['opens' => $opens, 'closes' => $closes];
                }
            }

            usort($periods, fn (array $a, array $b): int => strcmp($a['opens'], $b['opens']));
            $closed = (bool) ($entry['closed'] ?? false);

            if ($closed || $periods !== []) {
                $parsed[$day->value] = ['closed' => $closed, 'periods' => $closed ? [] : $periods];
            }
        }

        $ordered = [];
        foreach (Weekday::cases() as $day) {
            if (isset($parsed[$day->value])) {
                $ordered[$day->value] = $parsed[$day->value];
            }
        }

        return new self($ordered);
    }

    public function isEmpty(): bool
    {
        return $this->days === [];
    }

    /**
     * Open periods per weekday, for the live status (closed days have none).
     *
     * @return array<string, array<int, array{opens: string, closes: string}>>
     */
    public function periodsByDay(): array
    {
        return array_map(fn (array $schedule): array => $schedule['periods'], $this->days);
    }

    /**
     * Valid closure dates from today on (up to a year ahead), sorted.
     *
     * @param  array<int, mixed>  $closures
     * @return array<int, string>
     */
    public static function upcomingClosures(array $closures): array
    {
        $today = now('Europe/London')->toDateString();
        $limit = now('Europe/London')->addYear()->toDateString();
        $dates = [];

        foreach ($closures as $closure) {
            $date = is_array($closure) ? ($closure['date'] ?? null) : null;

            if (is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 && $date >= $today && $date <= $limit) {
                $dates[] = $date;
            }
        }

        sort($dates);

        return array_values(array_unique($dates));
    }

    /**
     * Rows for display, merging consecutive days with the same hours,
     * e.g. "Monday to Friday" / "8am to 6pm", "Sunday" / "Closed".
     *
     * @return list<OpeningHoursData>
     */
    public function displayRows(): array
    {
        $rows = [];
        $group = [];
        $previousIndex = null;

        foreach (Weekday::cases() as $index => $day) {
            $schedule = $this->days[$day->value] ?? null;

            $continues = $schedule !== null && $group !== [] && $previousIndex === $index - 1
                && $this->days[$group[0]->value] === $schedule;

            if (! $continues && $group !== []) {
                $rows[] = $this->row($group);
                $group = [];
            }

            if ($schedule !== null) {
                $group[] = $day;
                $previousIndex = $index;
            }
        }

        if ($group !== []) {
            $rows[] = $this->row($group);
        }

        return $rows;
    }

    /**
     * schema.org OpeningHoursSpecification entries: one per distinct period,
     * listing every day it applies to. Closed days are left out.
     *
     * @return list<array{'@type': string, dayOfWeek: list<string>, opens: string, closes: string}>
     */
    public function schemaSpecifications(): array
    {
        $byPeriod = [];

        foreach ($this->days as $dayValue => $schedule) {
            foreach ($schedule['periods'] as $period) {
                $key = $period['opens'].'-'.$period['closes'];
                $byPeriod[$key] ??= ['opens' => $period['opens'], 'closes' => $period['closes'], 'days' => []];
                $byPeriod[$key]['days'][] = Weekday::from($dayValue)->schemaUrl();
            }
        }

        return array_values(array_map(fn (array $spec): array => [
            '@type' => 'OpeningHoursSpecification',
            'dayOfWeek' => $spec['days'],
            'opens' => $spec['opens'],
            'closes' => $spec['closes'],
        ], $byPeriod));
    }

    /**
     * @param  non-empty-list<Weekday>  $days
     */
    private function row(array $days): OpeningHoursData
    {
        $first = $days[0];
        $last = $days[array_key_last($days)];

        $label = match (count($days)) {
            1 => $first->getLabel(),
            2 => __('site.hours.day_pair', ['first' => $first->getLabel(), 'second' => $last->getLabel()]),
            default => __('site.hours.day_range', ['first' => $first->getLabel(), 'last' => $last->getLabel()]),
        };

        $schedule = $this->days[$first->value];

        $hours = $schedule['closed']
            ? __('site.hours.closed')
            : implode(', ', array_map(
                fn (array $period): string => __('site.hours.period', [
                    'opens' => self::display($period['opens']),
                    'closes' => self::display($period['closes']),
                ]),
                $schedule['periods'],
            ));

        return new OpeningHoursData($label, $hours);
    }

    /**
     * "08:00" or "8:00" to "08:00"; null if not a valid 24-hour time.
     */
    private static function time(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim($value), $match) !== 1) {
            return null;
        }

        return sprintf('%02d:%s', (int) $match[1], $match[2]);
    }

    /**
     * "08:00" to "8am", "13:30" to "1:30pm", "12:00" to "12pm".
     */
    private static function display(string $time): string
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));
        $suffix = $hour < 12 ? 'am' : 'pm';
        $hour12 = $hour % 12 === 0 ? 12 : $hour % 12;

        return $minute === 0 ? "{$hour12}{$suffix}" : sprintf('%d:%02d%s', $hour12, $minute, $suffix);
    }
}
