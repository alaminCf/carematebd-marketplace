<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(Request $request): View
    {
        BlogPost::ensureTableExistsAndSeeded();

        $search = trim((string) $request->string('search'));
        $category = trim((string) $request->string('category'));

        $baseQuery = BlogPost::published()
            ->when($category !== '', fn (Builder $q) => $q->where('category', $category))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('excerpt', 'like', "%{$search}%")
                        ->orWhere('content', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            });

        $featuredPost = null;
        if ($search === '' && $category === '' && (int) $request->query('page', 1) === 1) {
            $featuredPost = BlogPost::published()
                ->orderByDesc('is_featured')
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->first();
        }

        $posts = $baseQuery
            ->when($featuredPost, fn (Builder $q) => $q->where('id', '!=', $featuredPost->id))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();

        $categoryCounts = BlogPost::published()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->all();

        $categories = BlogPost::categories();
        $totalPublished = array_sum($categoryCounts);

        return view('pages.blog.index', compact(
            'posts',
            'featuredPost',
            'categories',
            'categoryCounts',
            'totalPublished',
            'search',
            'category'
        ));
    }

    public function show(string $slug): View
    {
        BlogPost::ensureTableExistsAndSeeded();

        $query = BlogPost::where('slug', $slug);

        if (! (auth()->check() && auth()->user()->isAdmin())) {
            $query->published();
        }

        $post = $query->firstOrFail();

        if ($post->isPublished()) {
            $post->increment('views_count');
        }

        $relatedPosts = BlogPost::published()
            ->where('id', '!=', $post->id)
            ->orderByRaw('CASE WHEN category = ? THEN 0 ELSE 1 END', [$post->category])
            ->orderByDesc('published_at')
            ->take(3)
            ->get();

        return view('pages.blog.show', compact('post', 'relatedPosts'));
    }
}
