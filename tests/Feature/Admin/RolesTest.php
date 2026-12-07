<?php

use App\Filament\Pages\ManageBrand;
use App\Filament\Pages\ManageCompanySettings;
use App\Filament\Pages\ManageSiteSettings;
use App\Filament\Resources\Accreditations\AccreditationResource;
use App\Filament\Resources\Activities\ActivityResource;
use App\Filament\Resources\Areas\AreaResource;
use App\Filament\Resources\CoverageRules\CoverageRuleResource;
use App\Filament\Resources\EstimatorRules\EstimatorRuleResource;
use App\Filament\Resources\Guarantees\GuaranteeResource;
use App\Filament\Resources\InsurancePolicies\InsurancePolicyResource;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\NavigationItems\NavigationItemResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\PageSections\PageSectionResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Redirects\RedirectResource;
use App\Filament\Resources\ServiceCategories\ServiceCategoryResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Resources\TeamMembers\TeamMemberResource;
use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Filament\Resources\Users\UserResource;
use App\Jobs\GenerateLogoVariants;
use App\Models\Accreditation;
use App\Models\Area;
use App\Models\CoverageRule;
use App\Models\EstimatorRule;
use App\Models\Guarantee;
use App\Models\InsurancePolicy;
use App\Models\Lead;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\Redirect;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    Storage::fake('public');
    Queue::fake([GenerateLogoVariants::class]);
    config(['solta.show_demo_data' => true]);
    $this->seed(DatabaseSeeder::class);
    Lead::factory()->create();
    Redirect::factory()->create();
    Accreditation::factory()->create();
    InsurancePolicy::factory()->create();
    EstimatorRule::factory()->create();
    Guarantee::factory()->create();
    TeamMember::factory()->create();
});

/**
 * Index, create and edit pages for every resource (edit uses the first record).
 *
 * @return array<string, string>
 */
function adminUrls(array $resources): array
{
    $urls = [];

    foreach ($resources as $resource => $model) {
        $urls[class_basename($resource).' list'] = $resource::getUrl('index', panel: 'admin');

        if ($resource::hasPage('create')) {
            $urls[class_basename($resource).' create'] = $resource::getUrl('create', panel: 'admin');
        }

        $record = $model::query()->withoutGlobalScopes()->first();
        expect($record)->not->toBeNull("No {$model} to edit.");

        foreach (['edit', 'view'] as $page) {
            if ($resource::hasPage($page)) {
                $urls[class_basename($resource)." {$page}"] = $resource::getUrl($page, ['record' => $record], panel: 'admin');
            }
        }
    }

    return $urls;
}

const CONTENT_RESOURCES = [
    ServiceResource::class => Service::class,
    ServiceCategoryResource::class => ServiceCategory::class,
    AreaResource::class => Area::class,
    PageResource::class => Page::class,
    PageSectionResource::class => PageSection::class,
    ProjectResource::class => Project::class,
    TestimonialResource::class => Testimonial::class,
    NavigationItemResource::class => NavigationItem::class,
    RedirectResource::class => Redirect::class,
    TeamMemberResource::class => TeamMember::class,
];

const OWNER_RESOURCES = [
    LeadResource::class => Lead::class,
    AccreditationResource::class => Accreditation::class,
    InsurancePolicyResource::class => InsurancePolicy::class,
    GuaranteeResource::class => Guarantee::class,
    CoverageRuleResource::class => CoverageRule::class,
    EstimatorRuleResource::class => EstimatorRule::class,
    UserResource::class => User::class,
];

test('owners can open every admin page', function () {
    $this->actingAs(User::factory()->owner()->withTwoFactor()->create());

    $urls = [
        ...adminUrls(CONTENT_RESOURCES),
        ...adminUrls(OWNER_RESOURCES),
        'dashboard' => Dashboard::getUrl(panel: 'admin'),
        'activity log' => ActivityResource::getUrl('index', panel: 'admin'),
        'company settings' => ManageCompanySettings::getUrl(panel: 'admin'),
        'site settings' => ManageSiteSettings::getUrl(panel: 'admin'),
        'brand' => ManageBrand::getUrl(panel: 'admin'),
    ];

    foreach ($urls as $name => $url) {
        expect($this->get($url)->status())->toBe(200, "{$name}: {$url}");
    }
});

test('editors manage content but get 403 on leads, settings, users, the activity log and business details', function () {
    $this->actingAs(User::factory()->editor()->withTwoFactor()->create());

    foreach (adminUrls(CONTENT_RESOURCES) as $name => $url) {
        expect($this->get($url)->status())->toBe(200, "{$name}: {$url}");
    }

    $forbidden = [
        ...adminUrls(OWNER_RESOURCES),
        'activity log' => ActivityResource::getUrl('index', panel: 'admin'),
        'company settings' => ManageCompanySettings::getUrl(panel: 'admin'),
        'site settings' => ManageSiteSettings::getUrl(panel: 'admin'),
        'brand' => ManageBrand::getUrl(panel: 'admin'),
    ];

    foreach ($forbidden as $name => $url) {
        expect($this->get($url)->status())->toBe(403, "{$name}: {$url}");
    }

    // The dashboard works, without the lead widgets.
    $this->get(Dashboard::getUrl(panel: 'admin'))->assertOk()->assertDontSee('Latest leads');
});

test('every model managed in the admin has a policy', function () {
    foreach ([...array_values(CONTENT_RESOURCES), ...array_values(OWNER_RESOURCES)] as $model) {
        expect(Gate::getPolicyFor($model))->not->toBeNull($model);
    }
});
