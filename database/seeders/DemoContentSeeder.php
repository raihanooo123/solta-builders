<?php

namespace Database\Seeders;

use App\Enums\BudgetBand;
use App\Enums\EstimatorUnit;
use App\Enums\GuaranteeType;
use App\Enums\GuideType;
use App\Enums\InsuranceType;
use App\Enums\PlanningRoute;
use App\Enums\ProjectType;
use App\Enums\ReviewStatus;
use App\Enums\TestimonialSource;
use App\Models\Accreditation;
use App\Models\Area;
use App\Models\EstimatorRule;
use App\Models\Faq;
use App\Models\Guarantee;
use App\Models\Guide;
use App\Models\InsurancePolicy;
use App\Models\Project;
use App\Models\ProjectComparison;
use App\Models\ProjectReveal;
use App\Models\Service;
use App\Models\TeamMember;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Sample content for building and testing the front end. Every record is flagged
 * `is_demo` and hidden unless SHOW_DEMO_DATA=true. Names make the sample nature
 * obvious so nothing can be mistaken for genuine reviews, memberships or prices.
 *
 * Re-running replaces all existing demo records.
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->removeExistingDemoContent();

        $services = Service::query()->pluck('id', 'slug');
        $areas = Area::query()->pluck('id', 'slug');

        $this->seedProjects($services->all(), $areas->all());
        $this->seedTestimonials($services->all());
        $this->seedAccreditations();
        $this->seedInsurance();
        $this->seedGuarantees();
        $this->seedTeam($services->all());
        $this->seedEstimatorRules($services->all());
        $this->seedFaqs();
        $this->seedGuides($services->all(), $areas->all());
        $this->call(DemoRevealSeeder::class);
    }

    private function removeExistingDemoContent(): void
    {
        /** @var list<class-string<Model>> $models */
        $models = [
            ProjectReveal::class, ProjectComparison::class, Testimonial::class, Project::class, Faq::class,
            EstimatorRule::class, Accreditation::class, InsurancePolicy::class, Guarantee::class, Guide::class, TeamMember::class,
        ];

        foreach ($models as $model) {
            $model::query()->withoutGlobalScopes()->where('is_demo', true)->get()->each->delete();
        }
    }

    /**
     * @param  array<string, int>  $services
     * @param  array<string, int>  $areas
     */
    private function seedProjects(array $services, array $areas): void
    {
        $projects = [
            [
                // Demo projects are never `completed` (Solta's own work): only prior-team
                // and example types, labelled as they will be at launch.
                'type' => ProjectType::PriorTeam, 'service' => 'house-extensions', 'area' => 'harpenden',
                'title' => 'Single-storey rear extension with roof lights',
                'location_label' => 'Harpenden, Hertfordshire',
                'summary' => 'A 5m-deep rear extension creating an open-plan kitchen, dining and family space.',
                'brief' => 'The owners wanted a sociable kitchen that opened onto the garden.',
                'challenge' => 'A shared drain ran beneath the footprint and needed diverting with water authority approval.',
                'solution' => 'Drain diversion and build-over agreement, trench-fill foundations, steel goalpost frame and three flat roof lights.',
                'outcome' => 'Around 30m² of additional living space, completed to programme.',
                'budget_band' => BudgetBand::From50kTo100k, 'duration_weeks' => 14, 'completed_on' => now()->subYears(2),
                'is_featured' => true,
                'property_type' => '1930s semi-detached house', 'floor_area_m2' => 30, 'planning_route' => PlanningRoute::PermittedDevelopment,
                'extra_facts' => [['label' => 'Roof lights', 'value' => '3']],
                'timeline' => [
                    ['Week 1', 'Site set-up and drain diversion', 'Hoarding, skip and welfare, then the shared drain diverted under the build-over agreement.'],
                    ['Weeks 2–4', 'Foundations and slab', 'Trench-fill foundations inspected by building control, then the insulated floor slab.'],
                    ['Weeks 5–8', 'Walls, steel and roof', 'Blockwork, the steel goalpost frame and the flat roof with three roof lights.'],
                    ['Weeks 9–14', 'First fix to handover', 'Electrics, plumbing, plastering, the kitchen fit and a final walk-through.'],
                ],
            ],
            [
                'type' => ProjectType::Example, 'service' => 'loft-conversions', 'area' => null,
                'title' => 'Dormer loft conversion with en-suite',
                'location_label' => null,
                'summary' => 'How a rear dormer typically adds a double bedroom and en-suite shower room.',
                'solution' => 'A new staircase above the existing flight and a full-width rear dormer with steel floor beams.',
                'budget_band' => BudgetBand::From50kTo100k, 'duration_weeks' => 10, 'completed_on' => null,
                'is_featured' => true,
            ],
            [
                'type' => ProjectType::PriorTeam, 'service' => 'house-renovations', 'area' => 'st-albans',
                'title' => 'Victorian terrace full renovation',
                'location_label' => 'St Albans, Hertfordshire',
                'summary' => 'Complete refurbishment of a three-bedroom Victorian terrace, including rewiring, replumbing and a new kitchen.',
                'challenge' => 'Extensive damp in the rear reception room and original lath-and-plaster ceilings.',
                'solution' => 'Damp-proofing, new ceilings, a full rewire and replumb, and a new layout to the ground floor.',
                'outcome' => 'A modernised home that keeps its period features.',
                'budget_band' => BudgetBand::From100kTo250k, 'duration_weeks' => 20, 'completed_on' => now()->subYears(2),
                'is_featured' => false,
            ],
            [
                'type' => ProjectType::Example, 'service' => 'garage-conversions', 'area' => null,
                'title' => 'Integral garage converted to a home office',
                'location_label' => null,
                'summary' => 'How a typical integral garage becomes an insulated, well-lit home office.',
                'solution' => 'Infill the garage door opening with a window and cavity wall, insulate the floor, walls and ceiling, then add electrics and heating.',
                'budget_band' => BudgetBand::From10kTo25k, 'duration_weeks' => 4, 'completed_on' => null,
                'is_featured' => false,
            ],
            [
                'type' => ProjectType::Example, 'service' => 'internal-alterations', 'area' => null,
                'title' => 'Knock-through to create an open-plan ground floor',
                'location_label' => null,
                'summary' => 'Removing a load-bearing wall between kitchen and dining room, supported by a new steel beam.',
                'solution' => 'Structural engineer’s calculations, building control notice, temporary propping, steel installation and making good.',
                'budget_band' => BudgetBand::Under10k, 'duration_weeks' => 2, 'completed_on' => null,
                'is_featured' => false,
                // A stand-in YouTube video for trying the player locally: an open-licence film, not building work.
                'video' => [
                    'video_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
                    'video_title' => 'Demo video: stand-in for testing the player',
                    'video_caption' => 'Demo only. “Big Buck Bunny” (© Blender Foundation, CC BY 3.0) stands in for a real project video.',
                    'video_transcript' => "Demo transcript. A short animated film with music and no dialogue.\n\nReplace this with a transcript of the real video: what is said, and what is shown when it matters.",
                ],
            ],
        ];

        foreach ($projects as $order => $data) {
            $project = Project::query()->create([
                'type' => $data['type'],
                'service_id' => $services[$data['service']] ?? null,
                'area_id' => $data['area'] !== null ? ($areas[$data['area']] ?? null) : null,
                'title' => $data['title'],
                'slug' => 'demo-'.str($data['title'])->slug(),
                'location_label' => $data['location_label'],
                'summary' => $data['summary'],
                'brief' => $data['brief'] ?? null,
                'challenge' => $data['challenge'] ?? null,
                'solution' => $data['solution'],
                'outcome' => $data['outcome'] ?? null,
                'property_type' => $data['property_type'] ?? null,
                'floor_area_m2' => $data['floor_area_m2'] ?? null,
                'planning_route' => $data['planning_route'] ?? null,
                'extra_facts' => $data['extra_facts'] ?? null,
                'budget_band' => $data['budget_band'],
                'duration_weeks' => $data['duration_weeks'],
                'completed_on' => $data['completed_on'],
                'is_featured' => $data['is_featured'],
                'is_published' => true,
                'sort_order' => $order,
                'is_demo' => true,
            ]);

            if (isset($data['video'])) {
                $project->update($data['video']);
                $project->addMedia(database_path('seeders/demo/x-ray-finished.jpg'))
                    ->preservingOriginal()
                    ->withCustomProperties(['alt' => 'Demo illustration: open-plan room after a knock-through'])
                    ->toMediaCollection(Project::VIDEO_POSTER);
            }

            foreach ($data['timeline'] ?? [] as $step => [$label, $title, $body]) {
                $project->timelineSteps()->create(['stage_label' => $label, 'title' => $title, 'body' => $body, 'sort_order' => $step, 'is_demo' => true]);
            }

            if ($data['type'] !== ProjectType::Example) {
                ProjectComparison::query()->create([
                    'project_id' => $project->id,
                    'caption' => 'Before and after (demo – add images in the admin)',
                    'is_demo' => true,
                ]);
            }
        }
    }

    /**
     * @param  array<string, int>  $services
     */
    private function seedTestimonials(array $services): void
    {
        $testimonials = [
            ['Demo Reviewer A', 'Harpenden', 'house-extensions', 5, TestimonialSource::Google,
                'Sample review text. The team kept us updated every day and left the site tidy. Our new kitchen extension is exactly what we wanted.'],
            ['Demo Reviewer B', 'Luton', 'loft-conversions', 5, TestimonialSource::Checkatrade,
                'Sample review text. Clear quote, no surprises, and the loft was finished on the date they gave us.'],
            ['Demo Reviewer C', 'Watford', 'bathroom-renovations', 4, TestimonialSource::Google,
                'Sample review text. Great workmanship on our bathroom. A small delay on tiles, but they communicated it straight away.'],
            ['Demo Reviewer D', 'St Albans', 'house-renovations', 5, TestimonialSource::Direct,
                'Sample review text. Professional from survey to handover. We would use them again.'],
            ['Demo Reviewer E.', 'Dunstable', 'garage-conversions', 3, TestimonialSource::Direct,
                'Sample review text. The finished room is good, but the job ran two weeks over and I had to chase for updates.'],
        ];

        foreach ($testimonials as $order => [$author, $location, $service, $rating, $source, $body]) {
            $verified = $author === 'Demo Reviewer E.';

            Testimonial::query()->create([
                'author_name' => $author,
                'author_location' => $location,
                'service_id' => $services[$service] ?? null,
                'rating' => $rating,
                'source' => $source,
                'body' => $body,
                'reviewed_on' => now()->subWeeks(($order + 1) * 5),
                'is_featured' => $order < 2,
                'status' => ReviewStatus::Published,
                // A verified review with a public reply, to show how a mixed review looks.
                'verified_at' => $verified ? now()->subWeeks(($order + 1) * 5) : null,
                'review_consent_at' => $verified ? now()->subWeeks(($order + 1) * 5) : null,
                'owner_response' => $verified ? 'Sample reply. Thank you for the honest feedback. You are right that we should have kept you better informed about the delay, and we have changed how we send progress updates.' : null,
                'sort_order' => $order,
                'is_demo' => true,
            ]);
        }

        // The extension case study features its client's review.
        $project = Project::query()->where('slug', 'demo-single-storey-rear-extension-with-roof-lights')->first();
        $review = Testimonial::query()->where('author_name', 'Demo Reviewer A')->first();

        if ($project !== null && $review !== null) {
            $review->update(['project_id' => $project->id]);
            $project->update(['featured_testimonial_id' => $review->id]);
        }
    }

    private function seedAccreditations(): void
    {
        Accreditation::query()->create([
            'name' => 'Sample Trade Association',
            'slug' => 'demo-sample-trade-association',
            'description' => 'Demo accreditation for layout testing.',
            'membership_number' => 'DEMO-0001',
            'verification_url' => 'https://example.com/verify/demo-0001',
            'issued_on' => now()->subMonths(3),
            'expires_at' => now()->addMonths(9),
            'is_published' => true,
            'is_demo' => true,
        ]);

        Accreditation::query()->create([
            'name' => 'Sample Expired Scheme',
            'slug' => 'demo-sample-expired-scheme',
            'description' => 'Demo accreditation that has expired, so it should never appear on the site.',
            'membership_number' => 'DEMO-0002',
            'issued_on' => now()->subYears(2),
            'expires_at' => now()->subMonth(),
            'is_published' => true,
            'is_demo' => true,
        ]);
    }

    private function seedInsurance(): void
    {
        $publicLiability = InsurancePolicy::query()->create([
            'type' => InsuranceType::PublicLiability,
            'insurer' => 'Sample Insurer Ltd',
            'policy_number' => 'DEMO-PL-0001',
            'cover_amount' => 5_000_000,
            'starts_at' => now()->subMonths(2),
            'expires_at' => now()->addMonths(10),
            'show_on_site' => true,
            'certificate_public' => true,
            'notes' => 'Demo policy.',
            'is_demo' => true,
        ]);

        $publicLiability->addMediaFromString(self::samplePdf('DEMO certificate - not a real policy'))
            ->usingFileName('demo-certificate.pdf')
            ->toMediaCollection(InsurancePolicy::CERTIFICATE);

        InsurancePolicy::query()->create([
            'type' => InsuranceType::EmployersLiability,
            'insurer' => 'Sample Insurer Ltd',
            'policy_number' => 'DEMO-EL-0001',
            'cover_amount' => 10_000_000,
            'starts_at' => now()->subYears(1)->subMonth(),
            'expires_at' => now()->subMonth(),
            'show_on_site' => true,
            'notes' => 'Demo policy that has expired, so it should never appear on the site.',
            'is_demo' => true,
        ]);
    }

    private function seedGuarantees(): void
    {
        Guarantee::query()->create([
            'name' => 'Demo workmanship guarantee',
            'type' => GuaranteeType::Workmanship,
            'summary' => 'Demo guarantee for layout testing: not a real offer.',
            'terms' => "Demo terms.\n\n- Covers sample defects\n- Excludes sample wear and tear",
            'duration_months' => 120,
            'is_published' => true,
            'sort_order' => 0,
            'is_demo' => true,
        ]);

        Guarantee::query()->create([
            'name' => 'Demo insurance-backed guarantee',
            'type' => GuaranteeType::InsuranceBacked,
            'summary' => 'Demo scheme for layout testing: not a real scheme.',
            'duration_months' => 120,
            'provider' => 'Sample Guarantee Provider',
            'provider_url' => 'https://example.com/demo-guarantee',
            'reference' => 'DEMO-IBG-0001',
            'is_published' => true,
            'sort_order' => 1,
            'is_demo' => true,
        ]);

        Guarantee::query()->create([
            'name' => 'Demo expired offer',
            'type' => GuaranteeType::Other,
            'summary' => 'Demo guarantee that has ended, so it should never appear on the site.',
            'expires_at' => now()->subMonth(),
            'is_published' => true,
            'sort_order' => 2,
            'is_demo' => true,
        ]);
    }

    /**
     * Sample people with no photos (the site shows initials): never stock photos.
     *
     * @param  array<string, int>  $services
     */
    private function seedTeam(array $services): void
    {
        $members = [
            ['Demo Person A', 'Director', 22, ['Sample qualification'], ['house-extensions', 'loft-conversions']],
            ['Demo Person B', 'Site manager', 15, ['Sample site safety card'], ['house-extensions', 'house-renovations']],
            ['Demo Person C', 'Lead carpenter', 9, [], ['loft-conversions']],
        ];

        foreach ($members as $order => [$name, $role, $years, $qualifications, $slugs]) {
            $member = TeamMember::query()->create([
                'name' => $name,
                'role' => $role,
                'bio' => 'Demo team member for layout testing.',
                'years_experience' => $years,
                'qualifications' => $qualifications,
                'publish_consent_at' => now()->subWeek(),
                'is_published' => true,
                'sort_order' => $order,
                'is_demo' => true,
            ]);

            $member->services()->sync(array_values(array_filter(array_map(fn (string $slug): ?int => $services[$slug] ?? null, $slugs))));
        }
    }

    /** A one-page PDF showing $text. */
    private static function samplePdf(string $text): string
    {
        $stream = 'BT /F1 18 Tf 72 720 Td ('.addcslashes($text, '()\\').') Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream).' >>'."\nstream\n".$stream."\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1).' /Root 1 0 R >>'."\nstartxref\n".$xref."\n%%EOF\n";
    }

    /**
     * @param  array<string, int>  $services
     */
    private function seedEstimatorRules(array $services): void
    {
        $finishes = ['standard' => 1, 'mid' => 1.15, 'premium' => 1.35];

        $rules = [
            ['house-extensions', 'Single-storey extension', EstimatorUnit::SquareMetre, 1800, 2600, 30000, [
                ['key' => 'roof_lights', 'label' => 'Roof lights', 'low' => 1500, 'high' => 3500],
                ['key' => 'bifold_doors', 'label' => 'Bi-fold or sliding doors', 'low' => 4000, 'high' => 9000],
            ], ['Floor area', 10, 80]],
            ['loft-conversions', 'Dormer loft conversion', EstimatorUnit::Project, 45000, 65000, null, [
                ['key' => 'en_suite', 'label' => 'En-suite shower room', 'low' => 6000, 'high' => 10000],
            ], [null, null, null]],
            ['kitchen-renovations', 'Kitchen renovation (excluding units)', EstimatorUnit::Project, 8000, 15000, null, [], [null, null, null]],
            ['bathroom-renovations', 'Bathroom renovation', EstimatorUnit::Project, 7000, 12000, null, [
                ['key' => 'wet_room', 'label' => 'Wet room conversion', 'low' => 2000, 'high' => 4000],
            ], [null, null, null]],
        ];

        foreach ($rules as $order => [$service, $name, $unit, $low, $high, $minimum, $extras, [$quantityLabel, $minQuantity, $maxQuantity]]) {
            if (! isset($services[$service])) {
                continue;
            }

            EstimatorRule::query()->create([
                'service_id' => $services[$service],
                'name' => $name,
                'unit' => $unit,
                'quantity_label' => $quantityLabel,
                'min_quantity' => $minQuantity,
                'max_quantity' => $maxQuantity,
                'rate_low' => $low,
                'rate_high' => $high,
                'minimum_charge' => $minimum,
                'finish_multipliers' => $finishes,
                'extras' => $extras,
                // Demo split for the extension rule only (a placeholder, like the rates).
                'cost_breakdown' => $service === 'house-extensions' ? [
                    ['label' => 'Groundwork and foundations', 'percent' => 20],
                    ['label' => 'Structure and roof', 'percent' => 35],
                    ['label' => 'Windows and doors', 'percent' => 15],
                    ['label' => 'Services and finishing', 'percent' => 30],
                ] : null,
                'prices_include_vat' => true,
                'notes' => 'DEMO PRICING – placeholder figures, not Solta Builders rates. Replace before enabling the estimator.',
                'is_active' => true,
                'sort_order' => $order,
                'is_demo' => true,
            ]);
        }
    }

    private function seedFaqs(): void
    {
        $extensions = Service::query()->where('slug', 'house-extensions')->first();
        $lofts = Service::query()->where('slug', 'loft-conversions')->first();

        $faqs = [
            [$extensions, 'Do I need planning permission for an extension?',
                'Demo answer. Many single-storey rear extensions fall under permitted development, but limits apply. We will confirm what your project needs before work starts.'],
            [$extensions, 'How long does a single-storey extension take?',
                'Demo answer. Build time depends on size and specification; we give you a programme with your quote.'],
            [$lofts, 'Will I need to move out during a loft conversion?',
                'Demo answer. Most of the work happens from the roof, so many households stay at home. We will discuss this at the survey.'],
            [null, 'Are your quotes free?',
                'Demo answer. Replace with the company’s actual quoting policy.'],
        ];

        foreach ($faqs as $order => [$parent, $question, $answer]) {
            Faq::query()->create([
                'faqable_type' => $parent?->getMorphClass(),
                'faqable_id' => $parent?->getKey(),
                'question' => $question,
                'answer' => $answer,
                'sort_order' => $order,
                'is_published' => true,
                'is_demo' => true,
            ]);
        }
    }

    /**
     * One cost guide and one planning guide, with demo wording throughout.
     *
     * @param  array<string, int>  $services
     * @param  array<string, int>  $areas
     */
    private function seedGuides(array $services, array $areas): void
    {
        $author = TeamMember::query()->where('name', 'Demo Person B')->first();

        $guides = [
            [
                GuideType::Cost, 'Demo guide: what a house extension costs', 'house-extensions',
                'Demo summary. A sample cost guide for testing the layout; the figures in the box come from the demo estimator rates.',
                [
                    ['What affects the price', 'Demo text. Size, the structure needed, the finish you choose and access to the site all change the price.'],
                    ['Fees on top of the build', 'Demo text. Architect, structural engineer, building control and party wall fees are usually paid separately.'],
                    ['How to keep costs down', 'Demo text. Fix the design before work starts and choose finishes early.'],
                ],
                [['Is VAT included in the figures?', 'Demo answer. The box above says whether VAT is included.']],
            ],
            [
                GuideType::Planning, 'Demo guide: do you need planning permission for a loft conversion?', 'loft-conversions',
                'Demo summary. A sample planning guide for testing the layout.',
                [
                    ['Permitted development', 'Demo text. Many loft conversions fall under permitted development, but limits apply.'],
                    ['When you need to apply', 'Demo text. Flats, listed buildings and conservation areas usually need permission.'],
                    ['Building regulations', 'Demo text. Building regulations approval is needed whether or not planning permission is.'],
                ],
                [['How long does a planning decision take?', 'Demo answer. Replace with checked wording.']],
            ],
        ];

        foreach ($guides as $order => [$type, $title, $serviceSlug, $summary, $sections, $faqs]) {
            $guide = Guide::query()->create([
                'type' => $type,
                'title' => $title,
                'summary' => $summary,
                'body' => implode("\n\n", array_map(fn (array $section): string => "# {$section[0]}\n\n{$section[1]}", $sections)),
                'author_id' => $author?->id,
                'last_reviewed_on' => now()->subMonth(),
                'is_published' => true,
                'sort_order' => $order,
                'is_demo' => true,
            ]);

            $guide->services()->sync(array_filter([$services[$serviceSlug] ?? null]));
            $guide->areas()->sync(array_filter([$areas['luton'] ?? null]));

            foreach ($faqs as $faqOrder => [$question, $answer]) {
                $guide->faqs()->create([
                    'question' => $question,
                    'answer' => $answer,
                    'sort_order' => $faqOrder,
                    'is_published' => true,
                    'is_demo' => true,
                ]);
            }
        }
    }
}
