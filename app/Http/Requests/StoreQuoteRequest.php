<?php

namespace App\Http\Requests;

use App\Enums\BudgetBand;
use App\Enums\CustomerType;
use App\Enums\LeadTimeframe;
use App\Models\Service;
use App\Rules\MinimumFillTime;
use App\Rules\TotalUploadSize;
use App\Rules\Turnstile;
use App\Rules\UkPostcode;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The quote form. Steps are validated one at a time with Precognition; the
 * spam checks (Turnstile, honeypot, fill time) only run on the final submit.
 */
class StoreQuoteRequest extends FormRequest
{
    public const int MAX_FILES = 5;

    public const int MAX_FILE_KB = 10 * 1024;

    public const int MAX_TOTAL_KB = 30 * 1024;

    /** Checked against the file contents, not the name or the browser's claim. */
    public const array FILE_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif', 'application/pdf'];

    public const array CONTACT_METHODS = ['phone', 'email', 'whatsapp'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Step 1
            'postcode' => ['required', 'string', new UkPostcode],

            // Step 2
            'service_id' => ['nullable', 'integer', Rule::exists(Service::class, 'id')->where('is_published', true)],
            // The project page the visitor came from; an unknown one is dropped, not an error.
            'similar_project' => ['nullable', 'string', 'max:160'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'timeframe' => ['nullable', Rule::enum(LeadTimeframe::class)],
            'budget_band' => ['nullable', Rule::enum(BudgetBand::class)],
            'attachments' => ['nullable', 'array', 'max:'.self::MAX_FILES, new TotalUploadSize(self::MAX_TOTAL_KB)],
            'attachments.*' => ['file', 'max:'.self::MAX_FILE_KB, 'mimetypes:'.implode(',', self::FILE_TYPES)],

            // Step 3
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'phone' => [
                Rule::requiredIf(fn (): bool => in_array($this->input('preferred_contact_method'), ['phone', 'whatsapp'], true)),
                'nullable', 'string', 'max:30',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (filled($value) && PhoneNumber::toE164((string) $value) === null) {
                        $fail(__('site.validation.phone'));
                    }
                },
            ],
            'preferred_contact_method' => ['required', Rule::in(self::CONTACT_METHODS)],
            'customer_type' => ['required', Rule::enum(CustomerType::class)],

            // Step 4
            'contact_consent' => ['accepted'],
            'marketing_consent' => ['boolean'],
            'turnstile_token' => [new Turnstile($this->ip())],
            'website' => ['prohibited'], // honeypot: hidden from people
            'form_token' => ['required', new MinimumFillTime],

            // The estimate shown on /estimate (encrypted; invalid or old tokens are ignored).
            'estimate_token' => ['nullable', 'string', 'max:4000'],

            // Attribution: UTM parameters from the quote URL, or (with consent) the landing page.
            'landing_page' => ['nullable', 'string', 'max:500'],
            'referrer' => ['nullable', 'string', 'max:500'],
            'utm_source' => ['nullable', 'string', 'max:255'],
            'utm_medium' => ['nullable', 'string', 'max:255'],
            'utm_campaign' => ['nullable', 'string', 'max:255'],
            'utm_term' => ['nullable', 'string', 'max:255'],
            'utm_content' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return trans('site.quote.attributes');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attachments.*.mimetypes' => __('site.validation.file_type'),
            'attachments.*.max' => __('site.validation.file_size', ['max' => self::MAX_FILE_KB / 1024]),
            'attachments.max' => __('site.validation.file_count', ['max' => self::MAX_FILES]),
            'contact_consent.accepted' => __('site.validation.contact_consent'),
            'website.prohibited' => __('site.validation.spam'),
            'phone.required' => __('site.validation.phone_required'),
        ];
    }
}
