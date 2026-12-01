<x-layouts.guest
    :title="__('CareMate BD Blog — Elderly Care, Home Nursing & Family Guides')"
    :description="__('Trusted home care guides, elderly caregiving tips, post-surgery nursing advice, and safety checklists for Bangladeshi families in Dhaka and nationwide.')"
>
    @push('styles')
    <style>
        .blog-hero {
            padding: 3.25rem 0 2.25rem;
            background: radial-gradient(circle at top right, rgba(16, 185, 129, 0.11), transparent 45%),
                        radial-gradient(circle at bottom left, rgba(10, 57, 74, 0.08), transparent 45%);
        }
        .blog-search-form {
            display: flex;
            gap: 0.65rem;
            max-width: 560px;
            margin: 1.5rem auto 0;
            background: #ffffff;
            padding: 0.4rem;
            border-radius: 999px;
            border: 1px solid rgba(203, 213, 225, 0.9);
            box-shadow: 0 8px 24px rgba(10, 57, 74, 0.06);
        }
        .blog-search-form input {
            flex: 1;
            border: none;
            outline: none;
            padding: 0.6rem 1.1rem;
            font-size: 0.92rem;
            background: transparent;
            color: #0f172a;
        }
        .blog-category-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            gap: 0.55rem;
            margin-top: 1.65rem;
        }
        .blog-cat-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.45rem 0.95rem;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 700;
            text-decoration: none;
            color: #334155;
            background: #ffffff;
            border: 1px solid rgba(203, 213, 225, 0.85);
            transition: all 0.18s ease;
        }
        .blog-cat-pill:hover {
            border-color: #0a394a;
            color: #0a394a;
            transform: translateY(-1px);
        }
        .blog-cat-pill.active {
            background: #0a394a;
            color: #ffffff;
            border-color: #0a394a;
            box-shadow: 0 6px 16px rgba(10, 57, 74, 0.18);
        }
        .blog-featured-card {
            display: grid;
            grid-template-columns: 1.15fr 1fr;
            gap: 0;
            overflow: hidden;
            padding: 0 !important;
            border-radius: 24px;
            margin-bottom: 2.75rem;
        }
        .blog-featured-media {
            position: relative;
            min-height: 340px;
            overflow: hidden;
        }
        .blog-featured-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.4s ease;
        }
        .blog-featured-card:hover .blog-featured-media img {
            transform: scale(1.03);
        }
        .blog-featured-body {
            padding: 2.25rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .blog-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.75rem;
        }
        .blog-card {
            padding: 0 !important;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            border-radius: 20px;
            text-decoration: none;
            color: inherit;
        }
        .blog-card-thumb {
            position: relative;
            height: 205px;
            overflow: hidden;
            background: #e2e8f0;
        }
        .blog-card-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.35s ease;
        }
        .blog-card:hover .blog-card-thumb img {
            transform: scale(1.04);
        }
        .blog-card-cat {
            position: absolute;
            top: 0.85rem;
            left: 0.85rem;
            background: rgba(10, 57, 74, 0.9);
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.28rem 0.7rem;
            border-radius: 999px;
            backdrop-filter: blur(8px);
        }
        .blog-card-content {
            padding: 1.35rem 1.4rem 1.45rem;
            display: flex;
            flex-direction: column;
            flex: 1;
        }
        .blog-meta-row {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            flex-wrap: wrap;
            font-size: 0.77rem;
            color: #64748b;
            font-weight: 600;
            margin-bottom: 0.65rem;
        }
        .blog-card-title {
            font-size: 1.12rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.38;
            margin: 0 0 0.65rem 0;
        }
        .blog-card-excerpt {
            font-size: 0.88rem;
            color: #475569;
            line-height: 1.6;
            margin: 0 0 1.25rem 0;
            flex: 1;
        }
        .blog-card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 0.9rem;
            border-top: 1px solid rgba(226, 232, 240, 0.85);
            font-size: 0.82rem;
        }
        @media (max-width: 980px) {
            .blog-featured-card {
                grid-template-columns: 1fr;
            }
            .blog-featured-media {
                min-height: 230px;
            }
            .blog-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 640px) {
            .blog-hero {
                padding: 2rem 0 1.5rem;
            }
            .blog-featured-body {
                padding: 1.45rem;
            }
            .blog-grid {
                grid-template-columns: 1fr;
            }
            .blog-search-form {
                border-radius: 16px;
                flex-direction: column;
            }
        }
    </style>
    @endpush

    <section class="blog-hero">
        <div class="container" style="text-align: center;">
            <span style="display: inline-flex; align-items: center; gap: 0.45rem; background: rgba(16, 185, 129, 0.12); color: #047857; border: 1px solid rgba(16, 185, 129, 0.28); padding: 0.35rem 0.9rem; border-radius: 999px; font-size: 0.78rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">
                {{ __('CareMate BD Journal') }}
            </span>
            <h1 style="font-size: clamp(1.9rem, 3.6vw, 2.85rem); font-weight: 800; color: #0f172a; margin: 0.9rem auto 0.65rem; max-width: 780px; line-height: 1.2;">
                {{ __('Trusted Home Care Guides & Health Tips for Bangladesh') }}
            </h1>
            <p style="font-size: 1.02rem; color: #475569; max-width: 650px; margin: 0 auto; line-height: 1.65;">
                {{ __('Practical advice on elderly caregiving, post-surgery home nursing, child care, family safety verification, and caregiver career growth.') }}
            </p>

            <form action="{{ route('blog.index') }}" method="GET" class="blog-search-form">
                @if ($category !== '')
                    <input type="hidden" name="category" value="{{ $category }}">
                @endif
                <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('Search articles (e.g. elderly care, nursing, Dhaka, NID)...') }}" aria-label="{{ __('Search blog articles') }}">
                <button type="submit" class="btn btn-primary" style="border-radius: 999px; padding: 0.62rem 1.35rem; white-space: nowrap;">
                    {{ __('Search') }}
                </button>
            </form>

            <div class="blog-category-bar">
                <a href="{{ route('blog.index', $search !== '' ? ['search' => $search] : []) }}" class="blog-cat-pill {{ $category === '' ? 'active' : '' }}">
                    <span>{{ __('All Articles') }}</span>
                    <span style="opacity: 0.75; font-size: 0.74rem;">({{ $totalPublished }})</span>
                </a>
                @foreach ($categories as $cat)
                    @php $count = (int) ($categoryCounts[$cat] ?? 0); @endphp
                    @if ($count > 0 || $category === $cat)
                        <a href="{{ route('blog.index', array_filter(['category' => $cat, 'search' => $search])) }}" class="blog-cat-pill {{ $category === $cat ? 'active' : '' }}">
                            <span>{{ __($cat) }}</span>
                            <span style="opacity: 0.75; font-size: 0.74rem;">({{ $count }})</span>
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
    </section>

    <section style="padding: 1.25rem 0 4.5rem;">
        <div class="container">
            @if ($search !== '' || $category !== '')
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1.75rem; padding: 0.9rem 1.2rem; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px;">
                    <div style="font-size: 0.9rem; color: #334155;">
                        Showing <strong>{{ $posts->total() }}</strong> {{ Str::plural('article', $posts->total()) }}
                        @if ($category !== '') in <strong>{{ $category }}</strong> @endif
                        @if ($search !== '') matching "<strong>{{ $search }}</strong>" @endif
                    </div>
                    <a href="{{ route('blog.index') }}" style="font-size: 0.84rem; font-weight: 700; color: #0a394a; text-decoration: none;">
                        ✕ {{ __('Reset Filters') }}
                    </a>
                </div>
            @endif

            @if ($featuredPost)
                <a href="{{ route('blog.show', $featuredPost->slug) }}" class="glass-card glass-card-hover blog-featured-card" style="text-decoration: none; color: inherit;">
                    <div class="blog-featured-media">
                        <img src="{{ $featuredPost->coverImageUrl() }}" alt="{{ $featuredPost->title }}">
                        <span class="blog-card-cat" style="background: #059669;">★ {{ __('Featured Guide') }}</span>
                    </div>
                    <div class="blog-featured-body">
                        <div class="blog-meta-row">
                            <span style="background: rgba(10, 57, 74, 0.08); color: #0a394a; padding: 0.22rem 0.65rem; border-radius: 999px; font-weight: 700;">{{ $featuredPost->category }}</span>
                            <span>•</span>
                            <span>{{ ($featuredPost->published_at ?? $featuredPost->created_at)?->format('d M Y') }}</span>
                            <span>•</span>
                            <span>{{ $featuredPost->reading_time_minutes }} min read</span>
                        </div>
                        <h2 style="font-size: clamp(1.35rem, 2.2vw, 1.85rem); font-weight: 800; color: #0f172a; line-height: 1.28; margin: 0 0 0.85rem 0;">
                            {{ $featuredPost->title }}
                        </h2>
                        <p style="font-size: 0.96rem; color: #475569; line-height: 1.65; margin: 0 0 1.45rem 0;">
                            {{ $featuredPost->excerpt }}
                        </p>
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
                            <span style="font-size: 0.84rem; font-weight: 700; color: #334155;">By {{ $featuredPost->author_name }}</span>
                            <span class="btn btn-primary btn-sm">{{ __('Read Full Article') }} →</span>
                        </div>
                    </div>
                </a>
            @endif

            @if ($posts->isNotEmpty())
                <div class="blog-grid">
                    @foreach ($posts as $post)
                        <a href="{{ route('blog.show', $post->slug) }}" class="glass-card glass-card-hover blog-card">
                            <div class="blog-card-thumb">
                                <img src="{{ $post->coverImageUrl() }}" alt="{{ $post->title }}" loading="lazy">
                                <span class="blog-card-cat">{{ $post->category }}</span>
                            </div>
                            <div class="blog-card-content">
                                <div class="blog-meta-row">
                                    <span>{{ ($post->published_at ?? $post->created_at)?->format('d M Y') }}</span>
                                    <span>•</span>
                                    <span>{{ $post->reading_time_minutes }} min read</span>
                                    @if ($post->views_count > 0)
                                        <span>•</span>
                                        <span>{{ number_format($post->views_count) }} reads</span>
                                    @endif
                                </div>
                                <h3 class="blog-card-title">{{ $post->title }}</h3>
                                <p class="blog-card-excerpt">{{ Str::limit($post->excerpt, 135) }}</p>
                                <div class="blog-card-footer">
                                    <span style="color: #64748b; font-weight: 600;">{{ $post->author_name }}</span>
                                    <span style="color: #0a394a; font-weight: 800;">{{ __('Read More') }} →</span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>

                <div style="margin-top: 2.5rem;">
                    {{ $posts->links() }}
                </div>
            @elseif (! $featuredPost)
                <div class="glass-card" style="text-align: center; padding: 4rem 1.5rem;">
                    <div style="font-size: 2.75rem; margin-bottom: 0.75rem;">📝</div>
                    <h3 style="font-size: 1.3rem; font-weight: 800; color: #0f172a; margin-bottom: 0.5rem;">{{ __('No Articles Found') }}</h3>
                    <p style="color: #64748b; max-width: 440px; margin: 0 auto 1.25rem;">
                        {{ __('Try clearing your search filter or browse all CareMate BD home care articles.') }}
                    </p>
                    <a href="{{ route('blog.index') }}" class="btn btn-secondary">{{ __('View All Articles') }}</a>
                </div>
            @endif

            <!-- Bottom Conversion Banner -->
            <div style="margin-top: 4rem; background: linear-gradient(135deg, #0a394a 0%, #0f5268 100%); border-radius: 24px; padding: 2.5rem 2.25rem; color: #ffffff; display: flex; align-items: center; justify-content: space-between; gap: 1.75rem; flex-wrap: wrap; box-shadow: 0 18px 40px rgba(10, 57, 74, 0.18);">
                <div style="max-width: 580px;">
                    <span style="font-size: 0.76rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #6ee7b7;">{{ __('Verified Home Care in Bangladesh') }}</span>
                    <h2 style="font-size: clamp(1.35rem, 2.3vw, 1.85rem); font-weight: 800; color: #ffffff; margin: 0.4rem 0 0.55rem;">
                        {{ __('Need a Trusted Caregiver or Home Nurse Today?') }}
                    </h2>
                    <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.94rem; margin: 0; line-height: 1.6;">
                        {{ __('Browse NID-verified elderly caregivers, home nurses, and baby caregivers across Dhaka and Bangladesh with zero-leak privacy protection.') }}
                    </p>
                </div>
                <div style="display: flex; gap: 0.85rem; flex-wrap: wrap;">
                    <a href="{{ route('marketplace.index') }}" class="btn" style="background: #ffffff; color: #0a394a; font-weight: 800; padding: 0.85rem 1.45rem; border-radius: 999px; text-decoration: none;">
                        {{ __('Browse Caregivers') }} →
                    </a>
                    <a href="https://wa.me/{{ $siteSettings['contact_phone_wa'] }}?text={{ urlencode('Hello CareMate BD, I read your blog and need caregiver assistance.') }}" target="_blank" rel="noopener noreferrer" class="btn" style="background: #22c55e; color: #ffffff; font-weight: 800; padding: 0.85rem 1.45rem; border-radius: 999px; text-decoration: none;">
                        {{ __('WhatsApp Care Desk') }}
                    </a>
                </div>
            </div>
        </div>
    </section>
</x-layouts.guest>
