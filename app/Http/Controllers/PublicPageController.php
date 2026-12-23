<?php

namespace App\Http\Controllers;

use App\Models\PublicPage;
use App\Services\SiteSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicPageController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $pages = PublicPage::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->orderBy('title')
            ->select(['id', 'slug', 'title', 'meta_description', 'sort_order'])
            ->get();

        if (! $request->expectsJson()) {
            return view('pages.public.pages.index', ['pages' => $pages]);
        }

        return response()->json(['data' => $pages]);
    }

    public function show(Request $request, string $slug): JsonResponse|View
    {
        $page = PublicPage::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->with('publishedFaqs:id,public_page_id,question,answer,sort_order')
            ->firstOrFail();

        $data = [
            'id' => $page->id,
            'slug' => $page->slug,
            'version' => $page->version,
            'title' => $page->title,
            'content' => $page->content,
            'meta_description' => $page->meta_description,
            'faqs' => $page->publishedFaqs,
        ];

        if (! $request->expectsJson()) {
            return view('pages.public.pages.show', compact('data'));
        }

        return response()->json([
            'data' => [
                ...$data,
            ],
        ]);
    }

    public function aboutData(SiteSettingsService $settingsService): array
    {
        $settings = $settingsService->publicSettings();
        $page = PublicPage::query()
            ->where('slug', 'about-us')
            ->where('is_published', true)
            ->with('publishedFaqs:id,public_page_id,question,answer,sort_order')
            ->first();

        return [
            'page' => 'about',
            'data' => $page ? [
                'slug' => $page->slug,
                'version' => $page->version,
                'title' => $page->title,
                'content' => $page->content,
                'meta_description' => $page->meta_description,
                'faqs' => $page->publishedFaqs->toArray(),
            ] : [
                'slug' => 'about-us',
                'version' => $settings['policy_version'] ?? '1.0.0',
                'title' => 'About '.$settings['site_name'],
                'content' => $settings['site_tagline'],
                'meta_description' => null,
                'faqs' => [],
            ],
            'site' => [
                'site_name' => $settings['site_name'],
                'site_tagline' => $settings['site_tagline'],
                'site_logo_url' => $settings['site_logo_url'],
            ],
        ];
    }

    public function about(SiteSettingsService $settingsService): JsonResponse
    {
        return response()->json($this->aboutData($settingsService));
    }

    public function contactData(SiteSettingsService $settingsService): array
    {
        $settings = $settingsService->publicSettings();
        $page = PublicPage::query()
            ->where('slug', 'contact-us')
            ->where('is_published', true)
            ->with('publishedFaqs:id,public_page_id,question,answer,sort_order')
            ->first();

        return [
            'page' => 'contact',
            'data' => $page ? [
                'slug' => $page->slug,
                'version' => $page->version,
                'title' => $page->title,
                'content' => $page->content,
                'meta_description' => $page->meta_description,
                'faqs' => $page->publishedFaqs->toArray(),
            ] : [
                'slug' => 'contact-us',
                'version' => $settings['policy_version'] ?? '1.0.0',
                'title' => 'Contact '.$settings['site_name'],
                'content' => 'Reach out to our support team using the contact details below.',
                'meta_description' => null,
                'faqs' => [],
            ],
            'contact' => [
                'site_name' => $settings['site_name'],
                'contact_email' => $settings['contact_email'],
                'contact_phone' => $settings['contact_phone'],
                'contact_address' => $settings['contact_address'],
                'social_links' => $settings['social_links'],
            ],
        ];
    }

    public function contact(SiteSettingsService $settingsService): JsonResponse
    {
        return response()->json($this->contactData($settingsService));
    }

    public function privacy(SiteSettingsService $settingsService): JsonResponse
    {
        return response()->json($this->policyData(
            'privacy',
            'privacy-policy',
            'Privacy Policy',
            'Privacy policy details will be published here soon.',
            $settingsService
        ));
    }

    public function terms(SiteSettingsService $settingsService): JsonResponse
    {
        return response()->json($this->policyData(
            'terms',
            'terms-and-conditions',
            'Terms and Conditions',
            'Terms and conditions will be published here soon.',
            $settingsService
        ));
    }

    public function policyData(
        string $pageKey,
        string $slug,
        string $defaultTitle,
        string $defaultContent,
        SiteSettingsService $settingsService
    ): array {
        $settings = $settingsService->publicSettings();
        $page = PublicPage::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->with('publishedFaqs:id,public_page_id,question,answer,sort_order')
            ->first();

        return [
            'page' => $pageKey,
            'data' => $page ? [
                'slug' => $page->slug,
                'version' => $page->version,
                'title' => $page->title,
                'content' => $page->content,
                'meta_description' => $page->meta_description,
                'faqs' => $page->publishedFaqs->toArray(),
            ] : [
                'slug' => $slug,
                'version' => $settings['policy_version'] ?? '1.0.0',
                'title' => $defaultTitle.' — '.$settings['site_name'],
                'content' => $defaultContent,
                'meta_description' => null,
                'faqs' => [],
            ],
            'site' => [
                'site_name' => $settings['site_name'],
                'policy_version' => $settings['policy_version'] ?? '1.0.0',
            ],
        ];
    }
}
