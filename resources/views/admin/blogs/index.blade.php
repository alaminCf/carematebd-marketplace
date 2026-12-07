<x-layouts.dashboard
    header="Blog & Editorial Manager"
    subheading="Write and publish SEO-friendly articles live on CareMate BD in one click."
>
    @push('styles')
    <style>
        .preset-cover-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 0.65rem;
        }
        .preset-cover-option {
            position: relative;
            cursor: pointer;
            border-radius: 10px;
            overflow: hidden;
            border: 2px solid transparent;
            transition: all 0.16s ease;
            display: block;
        }
        .preset-cover-option input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }
        .preset-cover-option img {
            width: 100%;
            height: 62px;
            object-fit: cover;
            display: block;
        }
        .preset-cover-label {
            font-size: 0.68rem;
            font-weight: 700;
            text-align: center;
            padding: 0.22rem 0.25rem;
            background: #f8fafc;
            color: #334155;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .preset-cover-option:has(input:checked) {
            border-color: #0a394a;
            box-shadow: 0 0 0 3px rgba(10, 57, 74, 0.16);
        }
        .preset-cover-option:has(input:checked) .preset-cover-label {
            background: #0a394a;
            color: #ffffff;
        }
        .editor-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.5rem;
            padding: 0.5rem 0.75rem;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-bottom: none;
            border-radius: 12px 12px 0 0;
        }
        .editor-toolbar-btn {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            padding: 0.28rem 0.6rem;
            font-size: 0.76rem;
            font-weight: 700;
            color: #0f172a;
            cursor: pointer;
        }
        .editor-toolbar-btn:hover {
            border-color: #0a394a;
            color: #0a394a;
        }
        @media (max-width: 900px) {
            .preset-cover-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
    </style>
    @endpush

    <!-- Top KPI Strip -->
    <div class="stats-grid" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-bottom: 1.5rem;">
        <div class="glass-card stat-card" style="padding: 1.15rem 1.35rem;">
            <div class="stat-label" style="font-size: 0.74rem; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Total Articles</div>
            <div class="stat-value" style="font-size: 1.75rem; font-weight: 800; color: #0f172a;">{{ $stats['total'] }}</div>
            <div class="stat-hint" style="font-size: 0.76rem; color: #64748b;">All blog posts</div>
        </div>
        <div class="glass-card stat-card" style="padding: 1.15rem 1.35rem;">
            <div class="stat-label" style="font-size: 0.74rem; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Published Live</div>
            <div class="stat-value" style="font-size: 1.75rem; font-weight: 800; color: #059669;">{{ $stats['published'] }}</div>
            <div class="stat-hint" style="font-size: 0.76rem; color: #64748b;">Visible on /blog</div>
        </div>
        <div class="glass-card stat-card" style="padding: 1.15rem 1.35rem;">
            <div class="stat-label" style="font-size: 0.74rem; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Drafts</div>
            <div class="stat-value" style="font-size: 1.75rem; font-weight: 800; color: #d97706;">{{ $stats['drafts'] }}</div>
            <div class="stat-hint" style="font-size: 0.76rem; color: #64748b;">Unpublished</div>
        </div>
        <div class="glass-card stat-card" style="padding: 1.15rem 1.35rem;">
            <div class="stat-label" style="font-size: 0.74rem; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Total Reads</div>
            <div class="stat-value" style="font-size: 1.75rem; font-weight: 800; color: #0a394a;">{{ number_format($stats['views']) }}</div>
            <div class="stat-hint" style="font-size: 0.76rem; color: #64748b;">
                <a href="{{ route('blog.index') }}" target="_blank" style="color: #0a394a; font-weight: 700; text-decoration: none;">Open Live Blog ↗</a>
            </div>
        </div>
    </div>

    <!-- One-Click Quick Blog Publisher -->
    <div class="glass-card" style="padding: 1.65rem; margin-bottom: 1.75rem; border: 1px solid rgba(10, 57, 74, 0.14);">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1.25rem;">
            <div>
                <h2 style="font-size: 1.2rem; font-weight: 800; color: #0f172a; margin: 0;">✍️ Quick Publish New Blog Post</h2>
                <p style="font-size: 0.84rem; color: #64748b; margin: 0.2rem 0 0;">Just enter a title, pick a category, write your article, and click <strong>Publish Blog Now</strong> — slug, summary, reading time & SEO tags are generated automatically.</p>
            </div>
            <a href="{{ route('blog.index') }}" target="_blank" class="btn btn-secondary btn-sm">View Public Blog ↗</a>
        </div>

        <form action="{{ route('admin.blogs.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="form-row-2col" style="display: grid; grid-template-columns: 2fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                <div>
                    <label style="display: block; font-size: 0.82rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">Blog Title *</label>
                    <input type="text" name="title" value="{{ old('title') }}" required placeholder="e.g. How to Prepare Your Home for an Elderly Caregiver in Dhaka" class="glass-input" style="width: 100%; font-size: 0.95rem; font-weight: 600;">
                </div>
                <div>
                    <label style="display: block; font-size: 0.82rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">Category *</label>
                    <select name="category" class="glass-input" style="width: 100%;" required>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" {{ old('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Cover Image Picker (Preset or Upload) -->
            <div style="margin-bottom: 1rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.45rem;">
                    <label style="font-size: 0.82rem; font-weight: 700; color: #334155;">Cover Image (Pick a ready-made cover OR upload your own)</label>
                    <input type="file" name="cover_image_file" accept="image/jpeg,image/png,image/webp" style="font-size: 0.78rem;">
                </div>
                <div class="preset-cover-grid">
                    @foreach ($presetCovers as $path => $label)
                        <label class="preset-cover-option">
                            <input type="radio" name="preset_cover" value="{{ $path }}" {{ old('preset_cover', '/images/services/elderly.jpg') === $path ? 'checked' : '' }}>
                            <img src="{{ asset(ltrim($path, '/')) }}" alt="{{ $label }}">
                            <div class="preset-cover-label">{{ $label }}</div>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- Content Editor with 1-click formatting buttons -->
            <div style="margin-bottom: 1rem;">
                <div class="editor-toolbar">
                    <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                        <span style="font-size: 0.76rem; font-weight: 700; color: #475569; margin-right: 0.25rem;">Article Body *</span>
                        <button type="button" class="editor-toolbar-btn" onclick="insertBlogSnippet('quickBlogContent', '\n## Section Heading\n')">+ Heading</button>
                        <button type="button" class="editor-toolbar-btn" onclick="insertBlogSnippet('quickBlogContent', '\n### Subheading\n')">+ Subheading</button>
                        <button type="button" class="editor-toolbar-btn" onclick="insertBlogSnippet('quickBlogContent', '\n- Point 1\n- Point 2\n')">+ Bullet List</button>
                        <button type="button" class="editor-toolbar-btn" onclick="insertBlogSnippet('quickBlogContent', '**important text**')">Bold</button>
                        <button type="button" class="editor-toolbar-btn" onclick="insertBlogSnippet('quickBlogContent', '[CareMate BD](https://carematebd.com)')">+ Link</button>
                    </div>
                    <span id="quickWordCounter" style="font-size: 0.74rem; color: #64748b; font-weight: 600;">0 words • ~1 min read</span>
                </div>
                <textarea id="quickBlogContent" name="content" rows="7" required placeholder="Write your helpful CareMate BD article here... Use ## for headings and - for bullet points." class="glass-input" style="width: 100%; border-radius: 0 0 12px 12px; font-size: 0.92rem; line-height: 1.65;">{{ old('content') }}</textarea>
            </div>

            <!-- Optional SEO & Summary Drawer -->
            <details style="margin-bottom: 1.15rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 0.75rem 1rem;">
                <summary style="cursor: pointer; font-size: 0.82rem; font-weight: 700; color: #334155;">Optional: Custom Excerpt, Author Name & SEO Meta Tags (Auto-generated if blank)</summary>
                <div style="margin-top: 0.9rem; display: grid; gap: 0.85rem;">
                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 700; color: #475569; margin-bottom: 0.3rem;">Short Excerpt / Summary</label>
                        <textarea name="excerpt" rows="2" placeholder="Leave blank to auto-generate from the first paragraph..." class="glass-input" style="width: 100%; font-size: 0.86rem;">{{ old('excerpt') }}</textarea>
                    </div>
                    <div class="form-row-3col" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.85rem;">
                        <div>
                            <label style="display: block; font-size: 0.78rem; font-weight: 700; color: #475569; margin-bottom: 0.3rem;">Author Display Name</label>
                            <input type="text" name="author_name" value="{{ old('author_name', 'CareMate Editorial Team') }}" class="glass-input" style="width: 100%; font-size: 0.85rem;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.78rem; font-weight: 700; color: #475569; margin-bottom: 0.3rem;">SEO Meta Title</label>
                            <input type="text" name="meta_title" value="{{ old('meta_title') }}" placeholder="Auto-filled from title" class="glass-input" style="width: 100%; font-size: 0.85rem;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.78rem; font-weight: 700; color: #475569; margin-bottom: 0.3rem;">SEO Meta Description</label>
                            <input type="text" name="meta_description" value="{{ old('meta_description') }}" placeholder="Auto-filled from summary" class="glass-input" style="width: 100%; font-size: 0.85rem;">
                        </div>
                    </div>
                </div>
            </details>

            <!-- Publish Footer -->
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; font-weight: 700; color: #0f172a; cursor: pointer;">
                    <input type="checkbox" name="is_featured" value="1" {{ old('is_featured') ? 'checked' : '' }} style="width: 16px; height: 16px;">
                    <span>★ Feature this post at the top of the Blog page</span>
                </label>

                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                    <button type="submit" name="submit_action" value="draft" class="btn btn-secondary">
                        Save as Draft
                    </button>
                    <button type="submit" name="submit_action" value="publish" class="btn btn-primary" style="padding: 0.72rem 1.5rem; font-weight: 800;">
                        🚀 Publish Blog Now
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- All Blog Posts List -->
    <div class="glass-card" style="padding: 1.5rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.25rem;">
            <h3 style="font-size: 1.1rem; font-weight: 800; color: #0f172a; margin: 0;">All Blog Articles ({{ $posts->total() }})</h3>

            <form method="GET" action="{{ route('admin.blogs.index') }}" style="display: flex; align-items: center; gap: 0.55rem; flex-wrap: wrap;">
                <input type="text" name="search" value="{{ $search }}" placeholder="Search title..." class="glass-input" style="padding: 0.48rem 0.85rem; font-size: 0.84rem; min-width: 190px;">
                <select name="status" class="glass-input" style="padding: 0.48rem 0.75rem; font-size: 0.84rem;">
                    <option value="">All Status</option>
                    <option value="published" {{ $status === 'published' ? 'selected' : '' }}>Published</option>
                    <option value="draft" {{ $status === 'draft' ? 'selected' : '' }}>Draft</option>
                </select>
                <select name="category" class="glass-input" style="padding: 0.48rem 0.75rem; font-size: 0.84rem;">
                    <option value="">All Categories</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}" {{ $category === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
                @if ($search !== '' || $status !== '' || $category !== '')
                    <a href="{{ route('admin.blogs.index') }}" class="btn btn-secondary btn-sm">Reset</a>
                @endif
            </form>
        </div>

        <div style="overflow-x: auto;">
            <table class="data-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="text-align: left; padding: 0.75rem;">Article</th>
                        <th style="text-align: left; padding: 0.75rem;">Category</th>
                        <th style="text-align: left; padding: 0.75rem;">Status</th>
                        <th style="text-align: left; padding: 0.75rem;">Reads</th>
                        <th style="text-align: left; padding: 0.75rem;">Published</th>
                        <th style="text-align: right; padding: 0.75rem;">Quick Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($posts as $post)
                        <tr style="border-top: 1px solid #e2e8f0;">
                            <td style="padding: 0.85rem 0.75rem; min-width: 280px;">
                                <div style="display: flex; align-items: center; gap: 0.85rem;">
                                    <img src="{{ $post->coverImageUrl() }}" alt="{{ $post->title }}" style="width: 58px; height: 42px; border-radius: 8px; object-fit: cover; flex-shrink: 0;">
                                    <div>
                                        <div style="font-weight: 700; color: #0f172a; font-size: 0.9rem; line-height: 1.3;">
                                            @if ($post->is_featured)
                                                <span style="color: #d97706;" title="Featured Article">★</span>
                                            @endif
                                            {{ $post->title }}
                                        </div>
                                        <div style="font-size: 0.75rem; color: #64748b; margin-top: 0.15rem;">
                                            By {{ $post->author_name }} • {{ $post->reading_time_minutes }} min read
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td style="padding: 0.85rem 0.75rem; white-space: nowrap;">
                                <span style="font-size: 0.76rem; font-weight: 700; background: rgba(10, 57, 74, 0.08); color: #0a394a; padding: 0.25rem 0.6rem; border-radius: 999px;">
                                    {{ $post->category }}
                                </span>
                            </td>
                            <td style="padding: 0.85rem 0.75rem; white-space: nowrap;">
                                @if ($post->isPublished())
                                    <x-badge tone="success">Published</x-badge>
                                @else
                                    <x-badge tone="warning">Draft</x-badge>
                                @endif
                            </td>
                            <td style="padding: 0.85rem 0.75rem; font-weight: 700; color: #334155; white-space: nowrap;">
                                {{ number_format($post->views_count) }}
                            </td>
                            <td style="padding: 0.85rem 0.75rem; font-size: 0.8rem; color: #64748b; white-space: nowrap;">
                                {{ ($post->published_at ?? $post->created_at)?->format('d M Y, h:i A') }}
                            </td>
                            <td style="padding: 0.85rem 0.75rem; text-align: right; white-space: nowrap;">
                                <div style="display: inline-flex; align-items: center; gap: 0.35rem;">
                                    <form action="{{ route('admin.blogs.toggle-publish', $post) }}" method="POST" style="display: inline;">
                                        @csrf
                                        <button type="submit" class="btn btn-secondary btn-sm" style="font-size: 0.74rem; padding: 0.32rem 0.6rem;">
                                            {{ $post->isPublished() ? 'Unpublish' : 'Publish' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.blogs.toggle-featured', $post) }}" method="POST" style="display: inline;">
                                        @csrf
                                        <button type="submit" class="btn btn-secondary btn-sm" title="Toggle Featured" style="font-size: 0.74rem; padding: 0.32rem 0.55rem; {{ $post->is_featured ? 'color: #b45309; border-color: #f59e0b;' : '' }}">
                                            ★
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.blogs.edit', $post) }}" class="btn btn-secondary btn-sm" style="font-size: 0.74rem; padding: 0.32rem 0.6rem;">Edit</a>
                                    <a href="{{ route('blog.show', $post->slug) }}" target="_blank" class="btn btn-secondary btn-sm" style="font-size: 0.74rem; padding: 0.32rem 0.6rem;">View ↗</a>
                                    <form action="{{ route('admin.blogs.destroy', $post) }}" method="POST" style="display: inline;" onsubmit="return confirm('Delete this blog post permanently?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-secondary btn-sm" style="font-size: 0.74rem; padding: 0.32rem 0.55rem; color: #dc2626; border-color: rgba(220, 38, 38, 0.3);">✕</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 2.5rem; color: #64748b;">
                                No blog posts found. Use the Quick Publisher above to publish your first article in one click!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top: 1.25rem;">
            {{ $posts->links() }}
        </div>
    </div>

    @push('scripts')
    <script>
        function insertBlogSnippet(textareaId, snippet) {
            const el = document.getElementById(textareaId);
            if (!el) return;
            const start = el.selectionStart || 0;
            const end = el.selectionEnd || 0;
            el.value = el.value.substring(0, start) + snippet + el.value.substring(end);
            el.focus();
            el.selectionStart = el.selectionEnd = start + snippet.length;
            el.dispatchEvent(new Event('input'));
        }

        document.addEventListener('DOMContentLoaded', function () {
            const ta = document.getElementById('quickBlogContent');
            const counter = document.getElementById('quickWordCounter');
            if (ta && counter) {
                const update = () => {
                    const words = ta.value.trim() ? ta.value.trim().split(/\s+/).length : 0;
                    const mins = Math.max(1, Math.ceil(words / 180));
                    counter.textContent = `${words} words • ~${mins} min read`;
                };
                ta.addEventListener('input', update);
                update();
            }
        });
    </script>
    @endpush
</x-layouts.dashboard>
