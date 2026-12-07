<?php

namespace App\Http\Requests;

use App\Models\Service;
use App\Rules\MinimumFillTime;
use App\Rules\TotalUploadSize;
use App\Rules\Turnstile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The review form behind an invite link. Photos are JPEG, PNG or WebP (phones
 * convert HEIC when a page asks for these types) and are only kept with
 * photo consent. The same spam checks as the quote form apply.
 */
class StoreReviewRequest extends FormRequest
{
    public const int MAX_PHOTOS = 5;

    public const int MAX_PHOTO_KB = 10 * 1024;

    public const int MAX_TOTAL_KB = 30 * 1024;

    /** Checked against the file contents, not the name or the browser's claim. */
    public const array PHOTO_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /** "Sam E." or "Sam Example". */
    public const array NAME_FORMATS = ['short', 'full'];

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
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['required', 'string', 'min:10', 'max:3000'],
            'service_id' => ['nullable', 'integer', Rule::exists(Service::class, 'id')->where('is_published', true)],
            'name_format' => ['required', Rule::in(self::NAME_FORMATS)],
            'author_location' => ['nullable', 'string', 'max:80'],
            'photos' => ['nullable', 'array', 'max:'.self::MAX_PHOTOS, new TotalUploadSize(self::MAX_TOTAL_KB)],
            'photos.*' => ['file', 'max:'.self::MAX_PHOTO_KB, 'mimetypes:'.implode(',', self::PHOTO_TYPES)],
            'review_consent' => ['accepted'],
            'photo_consent' => ['boolean'],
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
        return trans('site.reviews.form.attributes');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => __('site.reviews.form.rating_required'),
            'photos.*.mimetypes' => __('site.reviews.form.photo_type'),
            'photos.*.max' => __('site.validation.file_size', ['max' => self::MAX_PHOTO_KB / 1024]),
            'photos.max' => __('site.validation.file_count', ['max' => self::MAX_PHOTOS]),
            'review_consent.accepted' => __('site.reviews.form.consent_required'),
            'website.prohibited' => __('site.validation.spam'),
        ];
    }
}
