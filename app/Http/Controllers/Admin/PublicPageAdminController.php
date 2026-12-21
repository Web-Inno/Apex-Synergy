<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\PublicPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PublicPageAdminController extends Controller
{
    public function index(): JsonResponse
    {
        $pages = PublicPage::query()
            ->with('faqs')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        return response()->json(['data' => $pages]);
    }

    public function show(PublicPage $publicPage): JsonResponse
    {
        return response()->json(['data' => $publicPage->load('faqs')]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', 'unique:public_pages,slug'],
            'version' => ['sometimes', 'string', 'max:30'],
            'title' => ['required', 'string', 'max:150'],
            'content' => ['nullable', 'string'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'is_published' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $page = PublicPage::create([
            ...$validated,
            'version' => $validated['version'] ?? '1.0.0',
            'is_demo' => false,
            'updated_by' => $request->user()->id,
        ]);

        return response()->json(['data' => $page], 201);
    }

    public function update(Request $request, PublicPage $publicPage): JsonResponse
    {
        $validated = $request->validate([
            'slug' => ['sometimes', 'required', 'string', 'max:120', 'alpha_dash', Rule::unique('public_pages', 'slug')->ignore($publicPage->id)],
            'version' => ['sometimes', 'required', 'string', 'max:30'],
            'title' => ['sometimes', 'required', 'string', 'max:150'],
            'content' => ['nullable', 'string'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'is_published' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $publicPage->update([
            ...$validated,
            'is_demo' => false,
            'updated_by' => $request->user()->id,
        ]);

        return response()->json(['data' => $publicPage->refresh()]);
    }

    public function destroy(PublicPage $publicPage): JsonResponse
    {
        $publicPage->delete();

        return response()->json(['message' => 'Public page deleted.']);
    }

    public function storeFaq(Request $request, PublicPage $publicPage): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $faq = $publicPage->faqs()->create($validated);

        return response()->json(['data' => $faq], 201);
    }

    public function updateFaq(Request $request, Faq $faq): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['sometimes', 'required', 'string', 'max:255'],
            'answer' => ['sometimes', 'required', 'string'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $faq->update($validated);

        return response()->json(['data' => $faq->refresh()]);
    }

    public function destroyFaq(Faq $faq): JsonResponse
    {
        $faq->delete();

        return response()->json(['message' => 'FAQ deleted.']);
    }
}
