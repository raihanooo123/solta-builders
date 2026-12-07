<?php

use App\Enums\LeadStatus;
use App\Enums\ReviewRejectionReason;
use App\Enums\ReviewStatus;
use App\Filament\Resources\Leads\Pages\ViewLead;
use App\Filament\Resources\Testimonials\Pages\EditTestimonial;
use App\Filament\Resources\Testimonials\Pages\ListTestimonials;
use App\Mail\ReviewInvitation;
use App\Models\Lead;
use App\Models\ReviewInvite;
use App\Models\Testimonial;
use App\Models\User;
use App\Settings\SiteSettings;
use App\Support\Launch\LaunchCheck;
use App\Support\Reviews\ReviewModeration;
use App\Support\Reviews\ReviewPhotos;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    Mail::fake();
    Storage::fake('local');
    Storage::fake('public');
    $this->owner = User::factory()->owner()->withTwoFactor()->create();
});

function reviewWithPhotos(int $count = 2): Testimonial
{
    $review = Testimonial::factory()->customerSubmitted()->create(['photo_consent_at' => now()]);

    for ($i = 0; $i < $count; $i++) {
        ReviewPhotos::storeSubmitted($review, new UploadedFile(base_path('tests/Support/fixtures/exif-gps.jpg'), "photo-{$i}.jpg", 'image/jpeg', null, true));
    }

    return $review->fresh();
}

test('sending an invite from a won lead emails a personal link that works for the configured days', function () {
    $this->travelTo('2026-12-07 10:00');
    app(SiteSettings::class)->fill(['review_invite_days' => 14])->save();
    $lead = Lead::factory()->won()->create(['email' => 'sam@example.org']);
    $this->actingAs($this->owner);

    Livewire::test(ViewLead::class, ['record' => $lead->id])->callAction('sendReviewInvite');

    $invite = ReviewInvite::query()->sole();
    expect($invite->lead_id)->toBe($lead->id)
        ->and($invite->sent_by)->toBe($this->owner->id)
        ->and($invite->expires_at->toDateString())->toBe('2026-12-21');

    Mail::assertQueued(ReviewInvitation::class, function (ReviewInvitation $mail) use ($invite): bool {
        return $mail->hasTo('sam@example.org')
            && ReviewInvite::findByToken($mail->token)?->is($invite) === true
            && str_contains($mail->render(), '/review/'.$mail->token);
    });
});

test('sending again cancels the earlier link', function () {
    $lead = Lead::factory()->won()->create();
    $first = ReviewInvite::factory()->for($lead)->create();
    $this->actingAs($this->owner);

    Livewire::test(ViewLead::class, ['record' => $lead->id])->callAction('sendReviewInvite');

    expect($first->fresh()->cancelled_at)->not->toBeNull()
        ->and($lead->reviewInvites()->open()->count())->toBe(1);
});

test('the invite is offered only for won leads with an email that have not reviewed yet', function (Closure $lead) {
    $this->actingAs($this->owner);

    Livewire::test(ViewLead::class, ['record' => $lead()->id])->assertActionHidden('sendReviewInvite');
})->with([
    'not won' => [fn () => Lead::factory()->create(['status' => LeadStatus::Quoted])],
    'anonymised' => [fn () => Lead::factory()->won()->create(['anonymised_at' => now()])],
    'already reviewed' => [fn () => Testimonial::factory()->customerSubmitted()->for(Lead::factory()->won(), 'lead')->create()->lead],
]);

test('cancelling stops the link working', function () {
    $lead = Lead::factory()->won()->create();
    $invite = ReviewInvite::factory()->for($lead)->create();
    $this->actingAs($this->owner);

    Livewire::test(ViewLead::class, ['record' => $lead->id])->callAction('cancelReviewInvite');

    expect($invite->fresh()->isOpen())->toBeFalse();
});

test('publishing a review shows it, with only the photos chosen; the others are deleted', function () {
    $review = reviewWithPhotos();
    [$keep, $drop] = $review->getMedia(Testimonial::SUBMITTED_PHOTOS)->all();
    $editor = User::factory()->editor()->withTwoFactor()->create();
    $this->actingAs($editor);

    Livewire::test(ListTestimonials::class)
        ->set('activeTab', 'pending')
        ->callAction(TestAction::make('approve')->table($review), data: ['photos' => [(string) $keep->id]]);

    $review->refresh();
    expect($review->status)->toBe(ReviewStatus::Published)
        ->and($review->moderated_by)->toBe($editor->id)
        ->and($review->getMedia(Testimonial::SUBMITTED_PHOTOS))->toHaveCount(0)
        ->and($review->getMedia(Testimonial::PHOTOS))->toHaveCount(1)
        ->and($review->getMedia(Testimonial::PHOTOS)->sole()->getCustomProperty('source'))->toBe(ReviewPhotos::SOURCE);
});

test('photos are never published without the customer’s photo consent', function () {
    $review = reviewWithPhotos(1);
    $review->forceFill(['photo_consent_at' => null])->save();

    ReviewModeration::approve($review, $this->owner, [$review->getMedia(Testimonial::SUBMITTED_PHOTOS)->sole()->id]);

    expect($review->fresh()->getMedia(Testimonial::PHOTOS))->toHaveCount(0);
});

test('not publishing needs one of the listed reasons, which is recorded, and deletes the photos', function () {
    $review = reviewWithPhotos(1);
    $this->actingAs($this->owner);

    Livewire::test(EditTestimonial::class, ['record' => $review->id])
        ->callAction('reject', data: ['reason' => null])
        ->assertHasActionErrors(['reason' => 'required']);

    Livewire::test(EditTestimonial::class, ['record' => $review->id])
        ->callAction('reject', data: ['reason' => ReviewRejectionReason::PersonalData->value])
        ->assertHasNoActionErrors();

    $review->refresh();
    expect($review->status)->toBe(ReviewStatus::Rejected)
        ->and($review->rejection_reason)->toBe(ReviewRejectionReason::PersonalData)
        ->and($review->getMedia(Testimonial::SUBMITTED_PHOTOS))->toHaveCount(0);
});

test('a customer’s own words cannot be changed in the admin', function () {
    $review = Testimonial::factory()->customerSubmitted()->create(['body' => 'Original words from the customer.', 'rating' => 2]);
    $this->actingAs($this->owner);

    Livewire::test(EditTestimonial::class, ['record' => $review->id])
        ->assertSchemaComponentExists('body')
        ->fillForm(['body' => 'Changed by us.', 'rating' => 5, 'owner_response' => 'Thank you for the feedback.'])
        ->call('save')
        ->assertHasNoFormErrors();

    $review->refresh();
    expect($review->body)->toBe('Original words from the customer.')
        ->and($review->rating)->toBe(2)
        ->and($review->owner_response)->toBe('Thank you for the feedback.');
});

test('the Awaiting review tab lists only pending reviews', function () {
    $pending = Testimonial::factory()->customerSubmitted()->create();
    $published = Testimonial::factory()->create();
    $this->actingAs($this->owner);

    Livewire::test(ListTestimonials::class)
        ->set('activeTab', 'pending')
        ->assertCanSeeTableRecords([$pending])
        ->assertCanNotSeeTableRecords([$published]);
});

test('private review photos are shown only to signed-in admins through a signed link', function () {
    $media = reviewWithPhotos(1)->getMedia(Testimonial::SUBMITTED_PHOTOS)->sole();
    $signed = URL::temporarySignedRoute('admin.review-photos.show', now()->addMinutes(5), ['media' => $media->id]);

    $this->get(route('admin.review-photos.show', $media->id))->assertForbidden();
    $this->get($signed)->assertRedirect();

    $this->actingAs($this->owner)->get($signed)->assertOk()->assertHeader('Cache-Control');
});

test('the launch check blocks draft review wording and warns about reviews waiting over 14 days', function () {
    Testimonial::factory()->customerSubmitted()->create(['created_at' => now()->subDays(15)]);

    $issues = collect(app(LaunchCheck::class)->run());

    expect($issues->contains(fn ($issue) => $issue->message === 'Site setting "review_policy" is still the draft text.' && $issue->blocking))->toBeTrue()
        ->and($issues->contains(fn ($issue) => str_contains($issue->message, '1 customer review has been waiting more than 14 days') && ! $issue->blocking))->toBeTrue();
});
