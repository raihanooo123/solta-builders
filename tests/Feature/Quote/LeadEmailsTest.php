<?php

use App\Enums\CoverageOutcome;
use App\Mail\LeadConfirmation;
use App\Mail\LeadReceived;
use App\Models\Lead;
use App\Settings\SiteSettings;
use Illuminate\Support\Facades\Storage;

test('the company email includes every lead detail and links files instead of attaching them', function () {
    Storage::fake('local');
    $lead = Lead::factory()->create([
        'name' => 'Sam Example', 'email' => 'sam@example.org', 'phone' => '07700 900123', 'postcode' => 'LU1 1AA',
        'preferred_contact_method' => 'whatsapp', 'coverage_outcome' => CoverageOutcome::OnRequest,
        'description' => 'Rear extension with roof lights.', 'utm_source' => 'google', 'utm_campaign' => 'lofts',
        'contact_consent_at' => now(), 'privacy_notice_version' => '2026-11-01', 'ip_address' => '203.0.113.9',
    ]);
    $lead->addMedia(fakeUpload('kitchen.jpg', 'jpeg'))->withCustomProperties(['original_name' => 'kitchen.jpg'])->toMediaCollection('attachments');

    $mail = new LeadReceived($lead);
    $html = $mail->render();

    expect($mail->attachments)->toBe([])
        ->and($mail->rawAttachments)->toBe([])
        ->and($html)->toContain($lead->reference)
        ->toContain('Sam Example')->toContain('sam@example.org')->toContain('07700 900123')->toContain('WhatsApp')
        ->toContain('LU1 1AA')->toContain('By request')->toContain('Rear extension with roof lights.')
        ->toContain('source: google')->toContain('campaign: lofts')->toContain('2026-11-01')->toContain('203.0.113.9')
        ->toContain('kitchen.jpg')->toContain('/admin/lead-attachments/')->toContain('signature=')->toContain('expires=');

    $mail->assertHasReplyTo('sam@example.org');
    $mail->assertHasSubject("New quote request {$lead->reference} (LU1 1AA)");
});

test('the customer confirmation uses the subject and body from settings', function () {
    app(SiteSettings::class)->fill([
        'confirmation_email_subject' => 'Thanks for your enquiry',
        'confirmation_email_body' => "Hi :name,\n\nYour reference is **:reference**.",
    ])->save();
    $lead = Lead::factory()->create(['name' => 'Sam <b>Example</b>']);

    $mail = new LeadConfirmation($lead);

    $mail->assertHasSubject('Thanks for your enquiry');
    expect($mail->render())->toMatch('#<strong[^>]*>'.preg_quote($lead->reference, '#').'</strong>#')
        ->toContain('Hi Sam &lt;b&gt;Example&lt;/b&gt;')->not->toContain('<b>Example</b>');
});
