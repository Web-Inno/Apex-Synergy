<?php

namespace App\Http\Controllers;

use App\Models\PublicPage;
use App\Services\SiteSettingsService;
use Illuminate\Http\JsonResponse;

class PublicPageController extends Controller
{
    public function index(): JsonResponse
    {
        $pages = PublicPage::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->orderBy('title')
            ->select(['id', 'slug', 'title', 'meta_description', 'sort_order'])
            ->get();

        return response()->json(['data' => $pages]);
    }

    public function show(string $slug): JsonResponse
    {
        $page = PublicPage::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->with('publishedFaqs:id,public_page_id,question,answer,sort_order')
            ->firstOrFail();

        return response()->json([
            'data' => [
                'id' => $page->id,
                'slug' => $page->slug,
                'title' => $page->title,
                'content' => $page->content,
                'meta_description' => $page->meta_description,
                'faqs' => $page->publishedFaqs,
            ],
        ]);
    }

    public function about(SiteSettingsService $settingsService): JsonResponse
    {
        $settings = $settingsService->publicSettings();
        $page = PublicPage::query()
            ->where('slug', 'about-us')
            ->where('is_published', true)
            ->with('publishedFaqs:id,public_page_id,question,answer,sort_order')
            ->first();

        return response()->json([
            'page' => 'about',
            'data' => $page ? [
                'slug' => $page->slug,
                'title' => $page->title,
                'content' => $page->content,
                'meta_description' => $page->meta_description,
                'faqs' => $page->publishedFaqs,
            ] : [
                'slug' => 'about-us',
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
        ]);
    }

    public function contact(SiteSettingsService $settingsService): JsonResponse
    {
        $settings = $settingsService->publicSettings();
        $page = PublicPage::query()
            ->where('slug', 'contact-us')
            ->where('is_published', true)
            ->with('publishedFaqs:id,public_page_id,question,answer,sort_order')
            ->first();

        return response()->json([
            'page' => 'contact',
            'data' => $page ? [
                'slug' => $page->slug,
                'title' => $page->title,
                'content' => $page->content,
                'meta_description' => $page->meta_description,
                'faqs' => $page->publishedFaqs,
            ] : [
                'slug' => 'contact-us',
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
        ]);
    }
}
