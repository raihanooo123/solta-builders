<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Section types a page can contain. Headings on the service-page template may
 * use :service and :category; on the area-page template, :area and :parent. `defaultOptions()` documents every option
 * a type accepts; anything else in the options JSON is ignored.
 */
enum PageSectionType: string implements HasLabel
{
    case Hero = 'hero';
    case TrustStrip = 'trust_strip';
    case Services = 'services';
    case Process = 'process';
    case Areas = 'areas';
    case Projects = 'projects';
    case Testimonials = 'testimonials';
    case Faqs = 'faqs';
    case CtaBand = 'cta_band';
    case Included = 'included';
    case RelatedServices = 'related_services';
    case NearbyAreas = 'nearby_areas';
    case Estimator = 'estimator';
    case ContactDetails = 'contact_details';
    case Inspiration = 'inspiration';
    case Portfolio = 'portfolio';
    case Examples = 'examples';
    case ReviewWall = 'review_wall';
    case Protection = 'protection';
    case Commitments = 'commitments';
    case Team = 'team';
    case Timeline = 'timeline';
    case Callback = 'callback';
    case Guides = 'guides';
    case CoverageMap = 'coverage_map';
    case Video = 'video';

    public function getLabel(): string
    {
        return match ($this) {
            self::Hero => 'Hero',
            self::TrustStrip => 'Trust strip',
            self::Services => 'Services',
            self::Process => 'How we work',
            self::Areas => 'Areas covered',
            self::Projects => 'Projects',
            self::Testimonials => 'Testimonials',
            self::Faqs => 'FAQs',
            self::CtaBand => 'Call to action',
            self::Included => 'What’s included',
            self::RelatedServices => 'Related services',
            self::NearbyAreas => 'Nearby areas',
            self::Estimator => 'Cost estimator',
            self::ContactDetails => 'Contact details',
            self::Inspiration => 'Ideas & inspiration',
            self::Portfolio => 'Project grid',
            self::Examples => 'Project types we deliver',
            self::ReviewWall => 'Review wall',
            self::Protection => 'Your protection (guarantees, insurance, memberships)',
            self::Commitments => 'Our commitments',
            self::Team => 'Meet the team',
            self::Timeline => 'Build timeline',
            self::Callback => 'Callback request form',
            self::Guides => 'Guides (linked to this page)',
            self::CoverageMap => 'Coverage map (with postcode check)',
            self::Video => 'Video (the service’s own)',
        };
    }

    /**
     * @return array<string, string|int|bool|null>
     */
    public function defaultOptions(): array
    {
        return match ($this) {
            self::Hero => [
                'tone' => 'emerald',
                'show_phone' => true,
                'show_postcode_teaser' => true,
                'teaser_heading' => null,
            ],
            self::Projects => ['limit' => 3],
            self::Testimonials => ['limit' => 3],
            self::RelatedServices => ['limit' => 6],
            self::Guides => ['limit' => 3],
            self::NearbyAreas => [],
            default => [],
        };
    }
}
