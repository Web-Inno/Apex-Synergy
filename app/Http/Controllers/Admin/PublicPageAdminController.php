<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\PublicPage;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicPageAdminController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function index(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.public-pages.index');
        }

        $pages = PublicPage::query()
            ->with('faqs')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        return response()->json(['data' => $pages]);
    }

    public function show(Request $request, PublicPage $publicPage): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.public-pages.show', ['publicPageId' => $publicPage->id]);
        }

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

        $page = DB::transaction(function () use ($request, $validated) {
            $page = PublicPage::create([
                ...$validated,
                'version' => $validated['version'] ?? '1.0.0',
                'is_demo' => false,
                'updated_by' => $request->user()->id,
            ]);

            $this->audit->record(
                $request,
                'public_page.created',
                'public_pages',
                $page,
                null,
                $page->only(['slug', 'version', 'title', 'is_published', 'sort_order'])
            );

            return $page;
        });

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

        DB::transaction(function () use ($request, $publicPage, $validated): void {
            $page = PublicPage::query()->whereKey($publicPage->id)->lockForUpdate()->firstOrFail();
            $old = $page->only(['slug', 'version', 'title', 'content', 'meta_description', 'is_published', 'sort_order']);

            $page->update([
                ...$validated,
                'is_demo' => false,
                'updated_by' => $request->user()->id,
            ]);

            $this->audit->record(
                $request,
                'public_page.updated',
                'public_pages',
                $page,
                $old,
                $page->only(['slug', 'version', 'title', 'content', 'meta_description', 'is_published', 'sort_order'])
            );
        });

        return response()->json(['data' => $publicPage->refresh()]);
    }

    public function destroy(Request $request, PublicPage $publicPage): JsonResponse
    {
        DB::transaction(function () use ($request, $publicPage): void {
            $page = PublicPage::query()->whereKey($publicPage->id)->lockForUpdate()->firstOrFail();
            $old = $page->only(['slug', 'version', 'title', 'is_published']);
            $pageId = $page->id;
            $page->delete();

            $deleted = (new PublicPage)->setRawAttributes(['id' => $pageId], true);

            $this->audit->record(
                $request,
                'public_page.deleted',
                'public_pages',
                $deleted,
                $old,
                null
            );
        });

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

        $faq = DB::transaction(function () use ($request, $publicPage, $validated) {
            $faq = $publicPage->faqs()->create($validated);

            $this->audit->record(
                $request,
                'faq.created',
                'public_pages',
                $faq,
                null,
                $faq->only(['public_page_id', 'question', 'answer', 'sort_order', 'is_published'])
            );

            return $faq;
        });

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

        DB::transaction(function () use ($request, $faq, $validated): void {
            $lockedFaq = Faq::query()->whereKey($faq->id)->lockForUpdate()->firstOrFail();
            $old = $lockedFaq->only(['question', 'answer', 'sort_order', 'is_published']);

            $lockedFaq->update($validated);

            $this->audit->record(
                $request,
                'faq.updated',
                'public_pages',
                $lockedFaq,
                $old,
                $lockedFaq->only(['question', 'answer', 'sort_order', 'is_published'])
            );
        });

        return response()->json(['data' => $faq->refresh()]);
    }

    public function destroyFaq(Request $request, Faq $faq): JsonResponse
    {
        DB::transaction(function () use ($request, $faq): void {
            $lockedFaq = Faq::query()->whereKey($faq->id)->lockForUpdate()->firstOrFail();
            $old = $lockedFaq->only(['public_page_id', 'question', 'answer', 'sort_order', 'is_published']);
            $faqId = $lockedFaq->id;
            $lockedFaq->delete();

            $deleted = (new Faq)->setRawAttributes(['id' => $faqId], true);

            $this->audit->record(
                $request,
                'faq.deleted',
                'public_pages',
                $deleted,
                $old,
                null
            );
        });

        return response()->json(['message' => 'FAQ deleted.']);
    }
}
