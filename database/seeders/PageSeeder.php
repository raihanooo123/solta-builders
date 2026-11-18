<?php

namespace Database\Seeders;

use App\Enums\PageType;
use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Creates the legal page records the footer needs, and the About page the header
 * links to. They are seeded unpublished with no body: the wording must be written
 * and reviewed before publishing (menus hide links to unpublished pages).
 */
class PageSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            ['slug' => 'privacy-notice', 'title' => 'Privacy Notice',
                'summary' => 'How we collect, use and protect your personal data under UK GDPR.'],
            ['slug' => 'cookie-policy', 'title' => 'Cookie Policy',
                'summary' => 'The cookies this website uses and how to manage your consent.'],
            ['slug' => 'terms-and-conditions', 'title' => 'Terms and Conditions',
                'summary' => 'Our terms of business, including your cancellation rights as a consumer.'],
            ['slug' => 'complaints-procedure', 'title' => 'Complaints Procedure',
                'summary' => 'How to raise a complaint and how we will handle it.'],
            ['slug' => 'accessibility-statement', 'title' => 'Accessibility Statement',
                'summary' => 'Our commitment to making this website accessible, and how to report a problem.'],
        ];

        foreach ($pages as $order => $page) {
            Page::query()->firstOrCreate(
                ['slug' => $page['slug']],
                [
                    'type' => PageType::Legal,
                    'title' => $page['title'],
                    'summary' => $page['summary'],
                    'body' => null,
                    'show_in_footer' => true,
                    'is_published' => false,
                    'sort_order' => $order,
                    'is_demo' => false,
                ],
            );
        }

        Page::query()->firstOrCreate(
            ['slug' => 'about-us'],
            [
                'type' => PageType::Content,
                'title' => 'About Us',
                'summary' => 'Who we are and how we work.',
                'body' => null,
                'show_in_footer' => false,
                'is_published' => false,
                'sort_order' => 0,
                'is_demo' => false,
            ],
        );
    }
}
