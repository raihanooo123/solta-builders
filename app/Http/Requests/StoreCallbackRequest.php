<?php

namespace App\Http\Requests;

use App\Models\Service;
use App\Rules\MinimumFillTime;
use App\Rules\Turnstile;
use App\Rules\UkPostcode;
use App\Settings\SiteSettings;
use App\Support\PhoneNumber;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * "Request a callback" on /contact: a name, a UK phone number and one of the
 * callback times from Site settings; the rest is optional.
 */
class StoreCallbackRequest extends FormRequest
{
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
            'name' => ['required', 'string', 'max:120'],
            'phone' => [
                'required', 'string', 'max:30',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (PhoneNumber::toE164((string) $value) === null) {
                        $fail(__('site.validation.phone'));
                    }
                },
            ],
            'slot' => ['required', 'string', Rule::in(app(SiteSettings::class)->callback_slots)],
            'service_id' => ['nullable', 'integer', Rule::exists(Service::class, 'id')->where('is_published', true)],
            'postcode' => ['nullable', 'string', new UkPostcode],
            'note' => ['nullable', 'string', 'max:1000'],
            'contact_consent' => ['accepted'],
            'turnstile_token' => [new Turnstile($this->ip())],
            'website' => ['prohibited'], // honeypot: hidden from people
            'form_token' => ['required', new MinimumFillTime],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return trans('site.callback.attributes');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slot.required' => __('site.callback.slot_required'),
            'slot.in' => __('site.callback.slot_required'),
            'contact_consent.accepted' => __('site.validation.contact_consent'),
            'website.prohibited' => __('site.validation.spam'),
        ];
    }
}
