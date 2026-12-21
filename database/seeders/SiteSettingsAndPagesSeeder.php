<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\PublicPage;
use App\Models\SystemSetting;
use App\Services\SiteSettingsService;
use Illuminate\Database\Seeder;

class SiteSettingsAndPagesSeeder extends Seeder
{
    /**
     * Seed safe default site settings everywhere, and demo unpublished pages in local/testing only.
     */
    public function run(): void
    {
        foreach (SystemSetting::ALLOWLIST as $key => $meta) {
            $value = $meta['type'] === 'json'
                ? json_encode($meta['default'])
                : $meta['default'];

            SystemSetting::firstOrCreate(
                ['key' => $key],
                [
                    'value' => $value,
                    'group' => $meta['group'],
                    'type' => $meta['type'],
                    'is_public' => $meta['is_public'],
                ]
            );
        }

        app(SiteSettingsService::class)->forgetCache();

        PublicPage::firstOrCreate(
            ['slug' => 'merchant-content-policy'],
            [
                'version' => '1.0.0',
                'title' => 'Merchant Content Policy',
                'content' => 'Apex Synergy is a food-only marketplace. Merchants may list only lawful prepared food, beverages, and meal-related items. Illegal drugs, controlled substances, weapons, ammunition, explosives, counterfeit goods, and other illegal or dangerous non-food goods are strictly prohibited and will result in item rejection or suspension.',
                'meta_description' => 'Food-only marketplace rules and prohibited items policy for merchants.',
                'is_published' => true,
                'is_demo' => false,
                'sort_order' => 0,
            ]
        );

        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $demoPages = [
            [
                'slug' => 'about-us',
                'title' => 'About Apex Synergy (Demo)',
                'content' => 'Demo placeholder content describing the online food ordering and delivery platform.',
                'meta_description' => 'Learn more about Apex Synergy.',
                'sort_order' => 1,
                'faqs' => [
                    ['question' => 'How does delivery work?', 'answer' => 'Choose a nearby online branch, place your order, and track your rider live.'],
                ],
            ],
            [
                'slug' => 'contact-us',
                'title' => 'Contact Us (Demo)',
                'content' => 'Demo placeholder content for customer and partner support inquiries.',
                'meta_description' => 'Contact Apex Synergy support.',
                'sort_order' => 2,
                'faqs' => [
                    ['question' => 'How can I reach support?', 'answer' => 'Use the contact details shown on this page or open a support ticket after signing in.'],
                ],
            ],
            [
                'slug' => 'privacy-policy',
                'title' => 'Privacy Policy (Demo)',
                'content' => 'Demo privacy policy placeholder. Replace with reviewed legal text before production launch.',
                'meta_description' => 'Privacy policy for Apex Synergy.',
                'sort_order' => 3,
                'faqs' => [],
            ],
            [
                'slug' => 'cookie-policy',
                'title' => 'Cookie Policy (Demo)',
                'content' => 'Demo cookie policy placeholder. Replace with reviewed legal text before production launch.',
                'meta_description' => 'Cookie policy for Apex Synergy.',
                'sort_order' => 4,
                'faqs' => [],
            ],
            [
                'slug' => 'terms-and-conditions',
                'title' => 'Terms and Conditions (Demo)',
                'content' => 'Demo terms and conditions placeholder. Replace with reviewed legal text before production launch.',
                'meta_description' => 'Terms and conditions for Apex Synergy.',
                'sort_order' => 5,
                'faqs' => [],
            ],
        ];

        foreach ($demoPages as $pageData) {
            $page = PublicPage::firstOrCreate(
                ['slug' => $pageData['slug']],
                [
                    'title' => $pageData['title'],
                    'content' => $pageData['content'],
                    'meta_description' => $pageData['meta_description'],
                    'is_published' => false,
                    'is_demo' => true,
                    'sort_order' => $pageData['sort_order'],
                ]
            );

            foreach ($pageData['faqs'] as $idx => $faqData) {
                Faq::firstOrCreate(
                    [
                        'public_page_id' => $page->id,
                        'question' => $faqData['question'],
                    ],
                    [
                        'answer' => $faqData['answer'],
                        'sort_order' => $idx + 1,
                        'is_published' => false,
                    ]
                );
            }
        }
    }
}
