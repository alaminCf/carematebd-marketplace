<x-layouts.guest
    :title="$post->meta_title ?: ($post->title.' | CareMate BD Blog')"
    :description="$post->meta_description ?: $post->excerpt"
>
    @push('styles')
    <style>
        .article-shell {
            max-width: 820px;
            margin: 0 auto;
        }
        .article-cover {
            width: 100%;
            max-height: 440px;
            object-fit: cover;
            border-radius: 22px;
            box-shadow: 0 18px 40px rgba(10, 57, 74, 0.1);
            margin-bottom: 2rem;
            display: block;
        }
        .article-prose {
            font-size: 1.04rem;
            line-height: 1.85;
            color: #1e293b;
        }
        .article-prose h2 {
            font-size: 1.45rem;
            font-weight: 800;
            color: #0a394a;
            margin: 2.1rem 0 0.85rem;
            line-height: 1.3;
        }
        .article-prose h3 {
            font-size: 1.18rem;
            font-weight: 700;
            color: #0f172a;
            margin: 1.6rem 0 0.65rem;
        }
        .article-prose p {
            margin: 0 0 1.2rem;
        }
        .article-prose ul {
            margin: 0.75rem 0 1.45rem;
            padding-left: 1.35rem;
        }
        .article-prose li {
            margin-bottom: 0.65rem;
            padding-left: 0.25rem;
        }
        .article-prose strong {
            color: #0f172a;
            font-weight: 700;
        }
        .article-prose a {
            color: #0d9488;
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 3px;
            text-decoration-thickness: 1.5px;
            transition: color 0.16s ease;
        }
        .article-prose a:hover {
            color: #0a394a;
        }
        .related-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
        }
        @media (max-width: 860px) {
            .related-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    @endpush

    @php
        $articleUrl = route('blog.show', $post->slug);
        $articleSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $post->title,
            'description' => $post->meta_description ?: $post->excerpt,
            'image' => [$post->coverImageUrl()],
            'datePublished' => ($post->published_at ?? $post->created_at)?->toAtomString(),
            'dateModified' => $post->updated_at?->toAtomString(),
            'author' => [
                '@type' => 'Organization',
                'name' => $post->author_name,
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $siteSettings['platform_name'] ?? 'CareMate BD',
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => asset('images/logo.png'),
                ],
            ],
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $articleUrl,
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($articleSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

    <article style="padding: 2.25rem 0 4.5rem;">
        <div class="container">
            <div class="article-shell">
                <!-- Breadcrumb -->
                <nav style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap; font-size: 0.84rem; color: #64748b; margin-bottom: 1.35rem;">
                    <a href="{{ route('home') }}" style="color: #64748b; text-decoration: none;">{{ __('Home') }}</a>
                    <span>/</span>
                    <a href="{{ route('blog.index') }}" style="color: #64748b; text-decoration: none;">{{ __('Blog') }}</a>
                    <span>/</span>
                    <a href="{{ route('blog.index', ['category' => $post->category]) }}" style="color: #0a394a; font-weight: 700; text-decoration: none;">{{ $post->category }}</a>
                </nav>

                @if (! $post->isPublished())
                    <div style="background: #fef3c7; border: 1px solid #f59e0b; color: #92400e; padding: 0.85rem 1.15rem; border-radius: 12px; font-size: 0.88rem; font-weight: 700; margin-bottom: 1.25rem;">
                        ⚠️ Draft Preview — Only visible to Admins until published.
                    </div>
                @endif

                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap; margin-bottom: 0.9rem;">
                    <span style="background: rgba(10, 57, 74, 0.09); color: #0a394a; padding: 0.3rem 0.8rem; border-radius: 999px; font-size: 0.78rem; font-weight: 800;">
                        {{ $post->category }}
                    </span>
                    <span style="font-size: 0.84rem; color: #64748b; font-weight: 600;">
                        {{ ($post->published_at ?? $post->created_at)?->format('d M Y') }}
                    </span>
                    <span style="color: #cbd5e1;">•</span>
                    <span style="font-size: 0.84rem; color: #64748b; font-weight: 600;">
                        {{ $post->reading_time_minutes }} min read
                    </span>
                    <span style="color: #cbd5e1;">•</span>
                    <span style="font-size: 0.84rem; color: #64748b; font-weight: 600;">
                        {{ number_format($post->views_count) }} reads
                    </span>
                </div>

                <h1 style="font-size: clamp(1.75rem, 3.4vw, 2.5rem); font-weight: 800; color: #0f172a; line-height: 1.22; margin: 0 0 1rem 0;">
                    {{ $post->title }}
                </h1>

                <p style="font-size: 1.08rem; color: #475569; line-height: 1.65; margin: 0 0 1.65rem 0;">
                    {{ $post->excerpt }}
                </p>

                <!-- Author & Quick Share Bar -->
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; padding: 0.95rem 0; margin-bottom: 1.65rem; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;">
                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                        <div style="width: 40px; height: 40px; border-radius: 50%; background: #0a394a; color: #ffffff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.92rem;">
                            {{ strtoupper(substr($post->author_name, 0, 2)) }}
                        </div>
                        <div>
                            <div style="font-weight: 700; color: #0f172a; font-size: 0.9rem;">{{ $post->author_name }}</div>
                            <div style="font-size: 0.76rem; color: #64748b;">CareMate BD Verified Care Editorial</div>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <a href="https://wa.me/?text={{ urlencode($post->title.' — '.$articleUrl) }}" target="_blank" rel="noopener noreferrer" style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.42rem 0.85rem; border-radius: 999px; background: rgba(34, 197, 94, 0.12); color: #15803d; font-size: 0.78rem; font-weight: 700; text-decoration: none;">
                            WhatsApp Share
                        </a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($articleUrl) }}" target="_blank" rel="noopener noreferrer" style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.42rem 0.85rem; border-radius: 999px; background: rgba(37, 99, 235, 0.1); color: #1d4ed8; font-size: 0.78rem; font-weight: 700; text-decoration: none;">
                            Facebook
                        </a>
                        <button type="button" onclick="navigator.clipboard.writeText('{{ $articleUrl }}'); this.textContent='Copied ✓'; setTimeout(() => this.textContent='Copy Link', 2000);" style="border: 1px solid #cbd5e1; background: #ffffff; color: #334155; padding: 0.4rem 0.85rem; border-radius: 999px; font-size: 0.78rem; font-weight: 700; cursor: pointer;">
                            Copy Link
                        </button>
                    </div>
                </div>

                <img src="{{ $post->coverImageUrl() }}" alt="{{ $post->title }}" class="article-cover">

                <!-- Editorial Body -->
                <div class="glass-card" style="padding: 2.25rem; border-radius: 22px; margin-bottom: 2.25rem;">
                    <div class="article-prose">
                        {!! $post->renderedContent() !!}
                    </div>
                </div>

                <!-- CareMate Care Booking CTA -->
                <div style="background: linear-gradient(135deg, #0a394a 0%, #0f5268 100%); color: #ffffff; border-radius: 22px; padding: 2rem; display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; flex-wrap: wrap; margin-bottom: 3rem;">
                    <div style="max-width: 480px;">
                        <div style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #6ee7b7;">CareMate BD Care Coordination</div>
                        <h3 style="font-size: 1.35rem; font-weight: 800; color: #ffffff; margin: 0.35rem 0 0.45rem;">
                            {{ __('Looking for a Verified Caregiver in Your Area?') }}
                        </h3>
                        <p style="font-size: 0.9rem; color: rgba(255, 255, 255, 0.85); margin: 0; line-height: 1.55;">
                            {{ __('Every caregiver is NID-checked and backed by our Care Coordinator desk & free replacement guarantee.') }}
                        </p>
                    </div>
                    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                        <a href="{{ route('marketplace.index') }}" class="btn" style="background: #ffffff; color: #0a394a; font-weight: 800; border-radius: 999px; padding: 0.75rem 1.35rem; text-decoration: none;">
                            {{ __('Find Caregivers') }} →
                        </a>
                        <a href="https://wa.me/{{ $siteSettings['contact_phone_wa'] }}?text={{ urlencode('Hello CareMate BD, I just read "'.$post->title.'" and would like to inquire about home care.') }}" target="_blank" rel="noopener noreferrer" class="btn" style="background: #22c55e; color: #ffffff; font-weight: 800; border-radius: 999px; padding: 0.75rem 1.35rem; text-decoration: none;">
                            WhatsApp
                        </a>
                    </div>
                </div>
            </div>

            <!-- Related Articles -->
            @if ($relatedPosts->isNotEmpty())
                <div style="margin-top: 2rem;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.35rem; flex-wrap: wrap; gap: 0.75rem;">
                        <h2 style="font-size: 1.45rem; font-weight: 800; color: #0f172a; margin: 0;">{{ __('Related CareMate Articles') }}</h2>
                        <a href="{{ route('blog.index') }}" style="font-size: 0.88rem; font-weight: 700; color: #0a394a; text-decoration: none;">{{ __('View All Articles') }} →</a>
                    </div>

                    <div class="related-grid">
                        @foreach ($relatedPosts as $rel)
                            <a href="{{ route('blog.show', $rel->slug) }}" class="glass-card glass-card-hover" style="padding: 0; overflow: hidden; display: flex; flex-direction: column; text-decoration: none; color: inherit; border-radius: 18px;">
                                <img src="{{ $rel->coverImageUrl() }}" alt="{{ $rel->title }}" style="width: 100%; height: 175px; object-fit: cover; display: block;" loading="lazy">
                                <div style="padding: 1.2rem; display: flex; flex-direction: column; flex: 1;">
                                    <div style="font-size: 0.74rem; font-weight: 700; color: #0a394a; margin-bottom: 0.45rem;">{{ $rel->category }} • {{ $rel->reading_time_minutes }} min read</div>
                                    <h3 style="font-size: 1rem; font-weight: 800; color: #0f172a; line-height: 1.38; margin: 0 0 0.6rem 0;">{{ $rel->title }}</h3>
                                    <p style="font-size: 0.84rem; color: #64748b; line-height: 1.55; margin: 0; flex: 1;">{{ Str::limit($rel->excerpt, 100) }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </article>
</x-layouts.guest>
