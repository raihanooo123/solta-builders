<?php

use App\Support\OpeningHours;

/**
 * @param  list<array{opens: string, closes: string}>  $periods
 * @return array{day: string, closed: bool, periods: list<array{opens: string, closes: string}>}
 */
function day(string $day, array $periods = [], bool $closed = false): array
{
    return ['day' => $day, 'closed' => $closed, 'periods' => $periods];
}

$weekday = [['opens' => '08:00', 'closes' => '18:00']];

test('consecutive days with the same hours are merged for display', function () use ($weekday) {
    $hours = OpeningHours::fromSettings([
        day('monday', $weekday), day('tuesday', $weekday), day('wednesday', $weekday),
        day('thursday', $weekday), day('friday', $weekday),
        day('saturday', [['opens' => '09:00', 'closes' => '13:30']]),
        day('sunday', closed: true),
    ]);

    expect(array_map(fn ($row) => [$row->days, $row->hours], $hours->displayRows()))->toBe([
        ['Monday to Friday', '8am to 6pm'],
        ['Saturday', '9am to 1:30pm'],
        ['Sunday', 'Closed'],
    ]);
});

test('split hours are shown as separate periods in time order', function () {
    $hours = OpeningHours::fromSettings([
        day('monday', [['opens' => '13:00', 'closes' => '17:00'], ['opens' => '08:30', 'closes' => '12:00']]),
    ]);

    expect($hours->displayRows()[0]->hours)->toBe('8:30am to 12pm, 1pm to 5pm');
});

test('two days are joined with "and", and gaps in the week break a group', function () use ($weekday) {
    $hours = OpeningHours::fromSettings([
        day('saturday', closed: true), day('sunday', closed: true),
        day('monday', $weekday), day('wednesday', $weekday),
    ]);

    expect(array_map(fn ($row) => $row->days, $hours->displayRows()))
        ->toBe(['Monday', 'Wednesday', 'Saturday and Sunday']);
});

test('invalid entries are ignored', function () {
    $hours = OpeningHours::fromSettings([
        day('funday', [['opens' => '08:00', 'closes' => '18:00']]),
        day('monday', [['opens' => '18:00', 'closes' => '08:00']]),
        day('tuesday', [['opens' => '25:00', 'closes' => '26:00']]),
        ['day' => 'wednesday'],
        'not an entry',
    ]);

    expect($hours->isEmpty())->toBeTrue()->and($hours->displayRows())->toBe([]);
});

test('schema.org specifications group days by period and leave out closed days', function () use ($weekday) {
    $hours = OpeningHours::fromSettings([
        day('monday', [...$weekday]),
        day('tuesday', [['opens' => '08:00', 'closes' => '12:00'], ['opens' => '13:00', 'closes' => '18:00']]),
        day('friday', $weekday),
        day('sunday', closed: true),
    ]);

    expect($hours->schemaSpecifications())->toBe([
        ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['https://schema.org/Monday', 'https://schema.org/Friday'], 'opens' => '08:00', 'closes' => '18:00'],
        ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['https://schema.org/Tuesday'], 'opens' => '08:00', 'closes' => '12:00'],
        ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['https://schema.org/Tuesday'], 'opens' => '13:00', 'closes' => '18:00'],
    ]);
});
