<?php

namespace App\Support\Seo;

use App\Data\Home\FaqData;
use App\Data\Home\FaqsSectionData;
use App\Data\Home\SectionData;
use App\Enums\AreaType;
use App\Models\Area;
use App\Models\Brand;
use App\Settings\CompanySettings;
use App\Support\OpeningHours;
use App\Support\PhoneNumber;
use Illuminate\Support\Str;

/**
 * schema.org JSON-LD built from settings and content. Only fields with real
 * values are included: empty strings, nulls and empty lists are removed.
 * No aggregateRating: Google does not accept a business's own reviews.
 */
class StructuredData
{
    public function __construct(private CompanySettings $company) {}

    /**
     * @param  list<SectionData>  $sections
     * @return array<string, mixed>
     */
    public function forHome(array $sections): array
    {
        $graph = [$this->generalContractor()];

        foreach ($sections as $section) {
            if ($section instanceof FaqsSectionData) {
                $graph[] = $this->faqPage($section->faqs);
            }
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /**
     * @return array<string, mixed>
     */
    public function generalContractor(): array
    {
        $siteUrl = $this->siteUrl();
        $logo = Brand::current()->getFirstMedia(Brand::LOGO_STACKED);

        return self::clean([
            '@type' => 'GeneralContractor',
            '@id' => $siteUrl.'#organisation',
            'name' => $this->company->trading_name,
            'legalName' => $this->company->legal_name,
            'url' => $siteUrl,
            'logo' => $logo === null ? null : ($logo->hasGeneratedConversion('w640') ? $logo->getFullUrl('w640') : $logo->getFullUrl()),
            'telephone' => $this->company->phone ? PhoneNumber::toE164($this->company->phone) : null,
            'email' => $this->company->email && filter_var($this->company->email, FILTER_VALIDATE_EMAIL) ? $this->company->email : null,
            'vatID' => $this->company->vat_number,
            'identifier' => [
                '@type' => 'PropertyValue',
                'propertyID' => 'Companies House company number',
                'value' => $this->company->company_number,
            ],
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => $this->company->base_town,
                'postalCode' => $this->company->base_postcode,
                'addressCountry' => 'GB',
            ],
            'areaServed' => $this->areasServed(),
            'openingHoursSpecification' => OpeningHours::fromSettings($this->company->opening_hours)->schemaSpecifications(),
            'sameAs' => array_values(array_filter(
                $this->company->socials,
                fn (string $url): bool => Str::startsWith($url, 'https://'),
            )),
        ]);
    }

    /**
     * @param  array<int, FaqData>  $faqs
     * @return array<string, mixed>
     */
    public function faqPage(array $faqs): array
    {
        return self::clean([
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (FaqData $faq): array => [
                '@type' => 'Question',
                'name' => $faq->question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq->answer],
            ], $faqs),
        ]);
    }

    /**
     * Regions without counties (e.g. London), and counties.
     *
     * @return list<array{'@type': string, name: string}>
     */
    private function areasServed(): array
    {
        return array_values(Area::query()
            ->whereIn('type', [AreaType::Region, AreaType::County])
            ->withCount(['children as county_count' => fn ($query) => $query->where('type', AreaType::County)])
            ->orderBy('sort_order')
            ->get()
            ->reject(fn (Area $area): bool => $area->type === AreaType::Region && (int) $area->getAttribute('county_count') > 0)
            ->sortBy(fn (Area $area): int => $area->type === AreaType::Region ? 0 : 1)
            ->map(fn (Area $area): array => [
                '@type' => $area->type === AreaType::County ? 'AdministrativeArea' : 'City',
                'name' => $area->name,
            ])
            ->all());
    }

    private function siteUrl(): string
    {
        return rtrim((string) config('app.url'), '/').'/';
    }

    /**
     * Recursively drop nulls, blank strings and empty arrays, and any object
     * left with nothing but its @type.
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    public static function clean(array $data): array
    {
        $isList = array_is_list($data);
        $clean = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $value = self::clean($value);

                if ($value === [] || array_keys($value) === ['@type']) {
                    continue;
                }
            }

            if ($value === null || (is_string($value) && trim($value) === '')) {
                continue;
            }

            $clean[$key] = $value;
        }

        return $isList ? array_values($clean) : $clean;
    }
}
