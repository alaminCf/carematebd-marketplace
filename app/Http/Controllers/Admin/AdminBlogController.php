<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminBlogController extends Controller
{
    public function __construct(public AuditLogService $auditLogService) {}

    public function index(Request $request): View
    {
        BlogPost::ensureTableExistsAndSeeded();

        $search = trim((string) $request->string('search'));
        $status = trim((string) $request->string('status'));
        $category = trim((string) $request->string('category'));

        $posts = BlogPost::query()
            ->with('author')
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('excerpt', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['published', 'draft'], true), fn (Builder $q) => $q->where('status', $status))
            ->when($category !== '', fn (Builder $q) => $q->where('category', $category))
            ->orderByDesc('is_featured')
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'total' => BlogPost::count(),
            'published' => BlogPost::where('status', 'published')->count(),
            'drafts' => BlogPost::where('status', 'draft')->count(),
            'views' => (int) BlogPost::sum('views_count'),
        ];

        $categories = BlogPost::categories();
        $presetCovers = BlogPost::presetCovers();

        return view('admin.blogs.index', compact(
            'posts',
            'stats',
            'categories',
            'presetCovers',
            'search',
            'status',
            'category'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        BlogPost::ensureTableExistsAndSeeded(false);

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:5', 'max:200'],
            'category' => ['required', 'string', 'max:80'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string', 'min:30'],
            'cover_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'preset_cover' => ['nullable', 'string', 'max:500'],
            'author_name' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:published,draft'],
            'is_featured' => ['nullable', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:200'],
            'meta_description' => ['nullable', 'string', 'max:320'],
        ]);

        $coverPath = trim((string) ($validated['preset_cover'] ?? '/images/services/elderly.jpg'));
        if ($request->hasFile('cover_image_file')) {
            $coverPath = $request->file('cover_image_file')->store('blog-covers', 'public');
        }

        $plainExcerpt = trim((string) ($validated['excerpt'] ?? ''));
        if ($plainExcerpt === '') {
            $cleanBody = preg_replace('/^#+\s+/m', '', (string) $validated['content']) ?? (string) $validated['content'];
            $cleanBody = str_replace(['**', '* ', '- '], '', $cleanBody);
            $plainExcerpt = Str::limit(trim(preg_replace('/\s+/', ' ', $cleanBody) ?? $cleanBody), 210);
        }

        $status = $request->input('submit_action') === 'draft'
            ? 'draft'
            : ($validated['status'] ?? 'published');

        $isFeatured = $request->boolean('is_featured');
        if ($isFeatured) {
            BlogPost::where('is_featured', true)->update(['is_featured' => false]);
        }

        $post = BlogPost::create([
            'author_id' => Auth::id(),
            'author_name' => trim((string) ($validated['author_name'] ?? '')) ?: (Auth::user()?->name ?: 'CareMate Editorial Team'),
            'title' => trim($validated['title']),
            'slug' => BlogPost::generateUniqueSlug($validated['title']),
            'category' => trim($validated['category']),
            'excerpt' => $plainExcerpt,
            'content' => trim($validated['content']),
            'cover_image' => $coverPath,
            'status' => $status,
            'is_featured' => $isFeatured,
            'reading_time_minutes' => BlogPost::estimateReadingTime($validated['content']),
            'meta_title' => trim((string) ($validated['meta_title'] ?? '')) ?: trim($validated['title']).' | CareMate BD',
            'meta_description' => trim((string) ($validated['meta_description'] ?? '')) ?: Str::limit($plainExcerpt, 160),
            'published_at' => $status === 'published' ? now() : null,
        ]);

        $this->auditLogService->log(
            Auth::user(),
            'blog.created',
            $post,
            null,
            ['title' => $post->title, 'category' => $post->category, 'status' => $post->status],
            ($status === 'published' ? 'Published' : 'Saved draft')." blog post: {$post->title}"
        );

        $msg = $status === 'published'
            ? "Blog post \"{$post->title}\" is now LIVE on CareMate BD!"
            : "Blog post \"{$post->title}\" saved as Draft.";

        return redirect()->route('admin.blogs.index')->with('success', $msg);
    }

    public function edit(BlogPost $blogPost): View
    {
        $categories = BlogPost::categories();
        $presetCovers = BlogPost::presetCovers();

        return view('admin.blogs.edit', compact('blogPost', 'categories', 'presetCovers'));
    }

    public function update(Request $request, BlogPost $blogPost): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:5', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220'],
            'category' => ['required', 'string', 'max:80'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string', 'min:30'],
            'cover_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'preset_cover' => ['nullable', 'string', 'max:500'],
            'author_name' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'in:published,draft'],
            'is_featured' => ['nullable', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:200'],
            'meta_description' => ['nullable', 'string', 'max:320'],
        ]);

        $before = $blogPost->only(['title', 'category', 'status', 'is_featured']);

        $coverPath = $blogPost->cover_image;
        if ($request->hasFile('cover_image_file')) {
            $coverPath = $request->file('cover_image_file')->store('blog-covers', 'public');
        } elseif (! empty($validated['preset_cover'])) {
            $coverPath = trim($validated['preset_cover']);
        }

        $plainExcerpt = trim((string) ($validated['excerpt'] ?? ''));
        if ($plainExcerpt === '') {
            $cleanBody = preg_replace('/^#+\s+/m', '', (string) $validated['content']) ?? (string) $validated['content'];
            $cleanBody = str_replace(['**', '* ', '- '], '', $cleanBody);
            $plainExcerpt = Str::limit(trim(preg_replace('/\s+/', ' ', $cleanBody) ?? $cleanBody), 210);
        }

        $requestedSlug = trim((string) ($validated['slug'] ?? ''));
        $slug = $requestedSlug !== ''
            ? BlogPost::generateUniqueSlug($requestedSlug, $blogPost->id)
            : $blogPost->slug;

        $isFeatured = $request->boolean('is_featured');
        if ($isFeatured) {
            BlogPost::where('id', '!=', $blogPost->id)->where('is_featured', true)->update(['is_featured' => false]);
        }

        $publishedAt = $blogPost->published_at;
        if ($validated['status'] === 'published' && ! $publishedAt) {
            $publishedAt = now();
        }

        $blogPost->update([
            'author_name' => trim((string) ($validated['author_name'] ?? '')) ?: $blogPost->author_name,
            'title' => trim($validated['title']),
            'slug' => $slug,
            'category' => trim($validated['category']),
            'excerpt' => $plainExcerpt,
            'content' => trim($validated['content']),
            'cover_image' => $coverPath,
            'status' => $validated['status'],
            'is_featured' => $isFeatured,
            'reading_time_minutes' => BlogPost::estimateReadingTime($validated['content']),
            'meta_title' => trim((string) ($validated['meta_title'] ?? '')) ?: trim($validated['title']).' | CareMate BD',
            'meta_description' => trim((string) ($validated['meta_description'] ?? '')) ?: Str::limit($plainExcerpt, 160),
            'published_at' => $publishedAt,
        ]);

        $this->auditLogService->log(
            Auth::user(),
            'blog.updated',
            $blogPost,
            $before,
            $blogPost->only(['title', 'category', 'status', 'is_featured']),
            "Updated blog post: {$blogPost->title}"
        );

        return redirect()->route('admin.blogs.index')->with('success', "Blog post \"{$blogPost->title}\" updated successfully.");
    }

    public function togglePublish(BlogPost $blogPost): RedirectResponse
    {
        $oldStatus = $blogPost->status;
        $newStatus = $blogPost->isPublished() ? 'draft' : 'published';

        $blogPost->update([
            'status' => $newStatus,
            'published_at' => $newStatus === 'published' ? ($blogPost->published_at ?? now()) : $blogPost->published_at,
        ]);

        $this->auditLogService->log(
            Auth::user(),
            'blog.status_toggled',
            $blogPost,
            ['status' => $oldStatus],
            ['status' => $newStatus],
            ($newStatus === 'published' ? 'Published' : 'Unpublished')." blog post: {$blogPost->title}"
        );

        return back()->with('success', $newStatus === 'published'
            ? "Blog post \"{$blogPost->title}\" is now Published."
            : "Blog post \"{$blogPost->title}\" moved to Draft.");
    }

    public function toggleFeatured(BlogPost $blogPost): RedirectResponse
    {
        $newFeatured = ! $blogPost->is_featured;

        if ($newFeatured) {
            BlogPost::where('id', '!=', $blogPost->id)->where('is_featured', true)->update(['is_featured' => false]);
        }

        $blogPost->update(['is_featured' => $newFeatured]);

        $this->auditLogService->log(
            Auth::user(),
            'blog.featured_toggled',
            $blogPost,
            ['is_featured' => ! $newFeatured],
            ['is_featured' => $newFeatured],
            ($newFeatured ? 'Featured' : 'Unfeatured')." blog post: {$blogPost->title}"
        );

        return back()->with('success', $newFeatured
            ? "Blog post \"{$blogPost->title}\" is now Featured at the top of the Blog page."
            : "Removed featured highlight from \"{$blogPost->title}\".");
    }

    public function destroy(BlogPost $blogPost): RedirectResponse
    {
        $title = $blogPost->title;

        $this->auditLogService->log(
            Auth::user(),
            'blog.deleted',
            $blogPost,
            ['title' => $title, 'category' => $blogPost->category, 'status' => $blogPost->status],
            null,
            "Deleted blog post: {$title}"
        );

        $blogPost->delete();

        return redirect()->route('admin.blogs.index')->with('success', "Blog post \"{$title}\" has been deleted.");
    }
}
