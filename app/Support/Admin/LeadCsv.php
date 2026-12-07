<?php

namespace App\Support\Admin;

use App\Models\Lead;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Leads as CSV (owner-only export). Cells that a spreadsheet would treat as
 * a formula are prefixed with an apostrophe (CSV injection).
 */
final class LeadCsv
{
    public const array COLUMNS = [
        'reference', 'received', 'status', 'service', 'customer_type', 'name', 'email', 'phone',
        'preferred_contact_method', 'postcode', 'coverage', 'budget', 'timeframe', 'estimate_low', 'estimate_high',
        'utm_source', 'utm_medium', 'utm_campaign', 'contacted', 'closed', 'anonymised',
    ];

    /**
     * @param  Collection<int, Lead>  $leads
     */
    public static function make(Collection $leads): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            throw new RuntimeException('Cannot open a temporary stream for the CSV.');
        }
        fputcsv($handle, self::COLUMNS, escape: '');

        foreach ($leads as $lead) {
            fputcsv($handle, array_map(self::safe(...), [
                $lead->reference,
                $lead->created_at?->format('Y-m-d H:i'),
                $lead->status->getLabel(),
                $lead->service?->name,
                $lead->customer_type?->getLabel() ?? '',
                $lead->name,
                $lead->email,
                $lead->phone,
                $lead->preferred_contact_method,
                $lead->postcode ?? '',
                $lead->coverage_outcome?->getLabel(),
                $lead->budget_band?->getLabel(),
                $lead->timeframe?->getLabel(),
                $lead->estimate_low,
                $lead->estimate_high,
                $lead->utm_source,
                $lead->utm_medium,
                $lead->utm_campaign,
                $lead->contacted_at?->format('Y-m-d'),
                $lead->closed_at?->format('Y-m-d'),
                $lead->anonymised_at?->format('Y-m-d'),
            ]), escape: '');
        }

        rewind($handle);

        return (string) stream_get_contents($handle);
    }

    private static function safe(mixed $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($value) ? "'".$value : $value;
    }
}
