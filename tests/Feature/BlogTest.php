<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_blog_index_and_article_render_with_seeded_posts(): void
    {
        $response = $this->get(route('blog.index'));

        $response->assertOk();
        $response->assertSee('CareMate BD Journal');
        $response->assertSee('Complete Guide to Hiring a Verified Elderly Caregiver in Dhaka (2026)');

        $post = BlogPost::where('slug', 'complete-guide-hiring-verified-elderly-caregiver-dhaka')->firstOrFail();
        $initialViews = $post->views_count;

        $articleResponse = $this->get(route('blog.show', $post->slug));
        $articleResponse->assertOk();
        $articleResponse->assertSee($post->title);
        $articleResponse->assertSee('<h2>', false);

        $this->assertSame($initialViews + 1, $post->fresh()->views_count);
    }

    public function test_draft_blog_post_is_hidden_from_guests_but_visible_to_admin(): void
    {
        $draft = BlogPost::factory()->draft()->create([
            'title' => 'Internal Draft Care Guide',
            'slug' => 'internal-draft-care-guide',
        ]);

        $this->get(route('blog.show', $draft->slug))->assertNotFound();

        $admin = User::where('role', UserRole::Admin)->firstOrFail();
        $this->actingAs($admin)
            ->get(route('blog.show', $draft->slug))
            ->assertOk()
            ->assertSee('Draft Preview');
    }

    public function test_admin_can_one_click_publish_toggle_and_delete_blog_post(): void
    {
        $admin = User::where('role', UserRole::Admin)->firstOrFail();

        $storeResponse = $this->actingAs($admin)->post(route('admin.blogs.store'), [
            'title' => 'Top 5 Elderly Nutrition Tips for Families in Dhaka',
            'category' => 'Elderly Care',
            'content' => "Balanced nutrition keeps senior parents energetic and resilient.\n\n## Daily Hydration\n\n- Offer warm water and light soups regularly.\n- Keep salt and sugar moderate for BP and diabetes.",
            'preset_cover' => '/images/services/elderly.jpg',
            'submit_action' => 'publish',
            'is_featured' => '1',
        ]);

        $storeResponse->assertRedirect(route('admin.blogs.index'));

        $post = BlogPost::where('title', 'Top 5 Elderly Nutrition Tips for Families in Dhaka')->first();
        $this->assertNotNull($post);
        $this->assertSame('published', $post->status);
        $this->assertTrue($post->is_featured);
        $this->assertNotEmpty($post->excerpt);

        // Immediately live on public /blog
        $this->get(route('blog.index'))
            ->assertOk()
            ->assertSee('Top 5 Elderly Nutrition Tips for Families in Dhaka');

        // 1-click Unpublish
        $this->actingAs($admin)
            ->post(route('admin.blogs.toggle-publish', $post))
            ->assertRedirect();
        $this->assertSame('draft', $post->fresh()->status);

        // Delete
        $this->actingAs($admin)
            ->delete(route('admin.blogs.destroy', $post))
            ->assertRedirect(route('admin.blogs.index'));
        $this->assertDatabaseMissing('blog_posts', ['id' => $post->id]);
    }

    public function test_non_admin_cannot_access_admin_blog_manager(): void
    {
        $client = User::where('role', UserRole::Client)->firstOrFail();

        $this->actingAs($client)
            ->get(route('admin.blogs.index'))
            ->assertRedirect();
    }

    public function test_sitemap_includes_blog_and_published_articles(): void
    {
        $response = $this->get(route('sitemap'));

        $response->assertOk();
        $response->assertSee(route('blog.index'));
        $response->assertSee('complete-guide-hiring-verified-elderly-caregiver-dhaka');
    }

    public function test_blog_links_render_clickably_and_navbar_highlights_active_page(): void
    {
        $post = BlogPost::factory()->create([
            'title' => 'Clickable Link Test Article',
            'slug' => 'clickable-link-test-article',
            'content' => 'Visit [CareMate BD](https://www.carematebd.com) or https://example.com/guide and ignore [Bad](javascript:alert(1)).',
        ]);

        $response = $this->get(route('blog.show', $post->slug));

        $response->assertOk();
        $response->assertSee('<a href="https://www.carematebd.com">CareMate BD</a>', false);
        $response->assertSee('<a href="https://example.com/guide" target="_blank" rel="noopener noreferrer">https://example.com/guide</a>', false);
        $response->assertDontSee('href="javascript:', false);
        $response->assertSee('desktop-nav-link nav-active', false);
    }
}
