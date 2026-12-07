<?php

namespace App\Data;

use App\Enums\PageSectionType;
use App\Models\PageSection;
use App\Settings\CompanySettings;
use App\Settings\SiteSettings;
use App\Support\OpeningHours;
use App\Support\PhoneNumber;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Company details for the header, footer and mobile action bar. Contact methods
 * are null when not set (or not usable), and the UI hides them.
 */
#[TypeScript]
class CompanyData extends Data
{
    /**
     * @param  array<int, OpeningHoursData>  $openingHours
     * @param  array<int, SocialLinkData>  $socials
     */
    public function __construct(
        public string $legalName,
        public string $tradingName,
        public string $companyNumber,
        public string $placeOfRegistration,
        public ?string $registeredOffice,
        public ?string $vatNumber,
        public ?ContactLinkData $phone,
        public ?ContactLinkData $whatsapp,
        public ?ContactLinkData $email,
        #[DataCollectionOf(OpeningHoursData::class)]
        public array $openingHours,
        #[DataCollectionOf(SocialLinkData::class)]
        public array $socials,
        public string $serviceAreaLabel,
        public ContactLinkData $quote,
        public ?OpeningScheduleData $schedule = null,
        public ?WhatsAppMessagesData $whatsappMessages = null,
        public ?string $callbackHref = null,
    ) {}

    public static function fromSettings(CompanySettings $company, SiteSettings $site): self
    {
        $phone = self::contact($company->phone, PhoneNumber::telHref(...));
        $whatsapp = self::contact($company->whatsapp, PhoneNumber::whatsAppHref(...));
        $email = filled($company->email) && filter_var($company->email, FILTER_VALIDATE_EMAIL)
            ? new ContactLinkData($company->email, 'mailto:'.$company->email)
            : null;

        $hours = OpeningHours::fromSettings($company->opening_hours);
        $openingHours = $hours->displayRows();

        $socials = [];
        foreach ($company->socials as $network => $url) {
            if (filled($url) && Str::startsWith((string) $url, 'https://')) {
                $socials[] = new SocialLinkData((string) $network, (string) $url);
            }
        }

        return new self(
            legalName: $company->legal_name,
            tradingName: $company->trading_name,
            companyNumber: $company->company_number,
            placeOfRegistration: $company->place_of_registration,
            registeredOffice: $company->registered_office ?: null,
            vatNumber: $company->vat_number ?: null,
            phone: $phone,
            whatsapp: $whatsapp,
            email: $email,
            openingHours: $openingHours,
            socials: $socials,
            serviceAreaLabel: $company->service_area_label,
            quote: new ContactLinkData($site->cta_label, route('quote.create', absolute: false)),
            schedule: $hours->isEmpty() ? null : new OpeningScheduleData($hours->periodsByDay(), OpeningHours::upcomingClosures($company->closures)),
            whatsappMessages: $whatsapp === null ? null : new WhatsAppMessagesData($site->whatsapp_message, $site->whatsapp_message_service, $site->whatsapp_message_postcode),
            // "Request a callback" (shown with "Closed now"), while the contact page offers it.
            callbackHref: array_filter($site->callback_slots, 'filled') !== []
                && PageSection::query()->forPage('contact')->where('type', PageSectionType::Callback)->exists()
                ? route('contact', absolute: false).'#callback'
                : null,
        );
    }

    /**
     * @param  callable(string): ?string  $toHref
     */
    private static function contact(?string $number, callable $toHref): ?ContactLinkData
    {
        if (blank($number)) {
            return null;
        }

        $href = $toHref($number);

        return $href === null ? null : new ContactLinkData(trim($number), $href);
    }
}
