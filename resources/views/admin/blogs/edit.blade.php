<x-layouts.dashboard
    header="Edit Blog Article"
    :subheading="'Updating: '.$blogPost->title"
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
        @media (max-width: 900px) {
            .preset-cover-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
    </style>
    @endpush

    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1.25rem;">
        <a href="{{ route('admin.blogs.index') }}" class="btn btn-secondary btn-sm">← Back to All Blogs</a>
        <a href="{{ route('blog.show', $blogPost->slug) }}" target="_blank" class="btn btn-secondary btn-sm">Preview Article ↗</a>
    </div>

    <div class="glass-card" style="padding: 1.75rem;">
        <form action="{{ route('admin.blogs.update', $blogPost) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-row-2col" style="display: grid; grid-template-columns: 2fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                <div>
                    <label style="display: block; font-size: 0.82rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">Blog Title *</label>
                    <input type="text" name="title" value="{{ old('title', $blogPost->title) }}" required class="glass-input" style="width: 100%; font-size: 0.96rem; font-weight: 600;">
                </div>
                <div>
                    <label style="display: block; font-size: 0.82rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">Category *</label>
                    <select name="category" class="glass-input" style="width: 100%;" required>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" {{ old('category', $blogPost->category) === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="form-row-3col" style="display: grid; grid-template-columns: 1.5fr 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                <div>
                    <label style="display: block; font-size: 0.82rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">URL Slug</label>
                    <input type="text" name="slug" value="{{ old('slug', $blogPost->slug) }}" class="glass-input" style="width: 100%; font-size: 0.86rem;">
                </div>
                <div>
                    <label style="display: block; font-size: 0.82rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">Author Name</label>
                    <input type="text" name="author_name" value="{{ old('author_name', $blogPost->author_name) }}" class="glass-input" style="width: 100%; font-size: 0.86rem;">
                </div>
                <div>
                    <label style="display: block; font-size: 0.82rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">Publish Status *</label>
                    <select name="status" class="glass-input" style="width: 100%;">
                        <option value="published" {{ old('status', $blogPost->status) === 'published' ? 'selected' : '' }}>Published (Live)</option>
                        <option value="draft" {{ old('status', $blogPost->status) === 'draft' ? 'selected' : '' }}>Draft (Hidden)</option>
                    </select>
                </div>
            </div>

            <!-- Current Cover + Upload / Preset Switcher -->
            <div style="margin-bottom: 1.15rem; padding: 1rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px;">
                <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; margin-bottom: 0.85rem;">
                    <img src="{{ $blogPost->coverImageUrl() }}" alt="{{ $blogPost->title }}" style="width: 120px; height: 76px; border-radius: 10px; object-fit: cover; border: 1px solid #cbd5e1;">
                    <div style="flex: 1;">
                        <div style="font-size: 0.84rem; font-weight: 700; color: #0f172a; margin-bottom: 0.25rem;">Current Cover Image</div>
                        <input type="file" name="cover_image_file" accept="image/jpeg,image/png,image/webp" style="font-size: 0.8rem;">
                        <div style="font-size: 0.74rem; color: #64748b; margin-top: 0.2rem;">Upload a new image (max 5MB) or choose one of the presets below.</div>
                    </div>
                </div>
                <div class="preset-cover-grid">
                    @foreach ($presetCovers as $path => $label)
                        <label class="preset-cover-option">
                            <input type="radio" name="preset_cover" value="{{ $path }}" {{ old('preset_cover', $blogPost->cover_image) === $path ? 'checked' : '' }}>
                            <img src="{{ asset(ltrim($path, '/')) }}" alt="{{ $label }}">
                            <div class="preset-cover-label">{{ $label }}</div>
                        </label>
                    @endforeach
                </div>
            </div>

            <div style="margin-bottom: 1rem;">
                <label style="display: block; font-size: 0.82rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">Short Excerpt / Summary</label>
                <textarea name="excerpt" rows="2" class="glass-input" style="width: 100%; font-size: 0.9rem;">{{ old('excerpt', $blogPost->excerpt) }}</textarea>
            </div>

            <div style="margin-bottom: 1.15rem;">
                <div class="editor-toolbar">
                    <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                        <span style="font-size: 0.76rem; font-weight: 700; color: #475569; margin-right: 0.25rem;">Article Content *</span>
                        <button type="button" class="editor-toolbar-btn" onclick="insertEditSnippet('\n## Section Heading\n')">+ Heading</button>
                        <button type="button" class="editor-toolbar-btn" onclick="insertEditSnippet('\n### Subheading\n')">+ Subheading</button>
                        <button type="button" class="editor-toolbar-btn" onclick="insertEditSnippet('\n- Point 1\n- Point 2\n')">+ Bullet List</button>
                        <button type="button" class="editor-toolbar-btn" onclick="insertEditSnippet('**important text**')">Bold</button>
                        <button type="button" class="editor-toolbar-btn" onclick="insertEditSnippet('[CareMate BD](https://carematebd.com)')">+ Link</button>
                    </div>
                    <span id="editWordCounter" style="font-size: 0.74rem; color: #64748b; font-weight: 600;"></span>
                </div>
                <textarea id="editBlogContent" name="content" rows="12" required class="glass-input" style="width: 100%; border-radius: 0 0 12px 12px; font-size: 0.92rem; line-height: 1.65;">{{ old('content', $blogPost->content) }}</textarea>
            </div>

            <div class="form-row-2col" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem;">
                <div>
                    <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #475569; margin-bottom: 0.3rem;">SEO Meta Title</label>
                    <input type="text" name="meta_title" value="{{ old('meta_title', $blogPost->meta_title) }}" class="glass-input" style="width: 100%; font-size: 0.86rem;">
                </div>
                <div>
                    <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #475569; margin-bottom: 0.3rem;">SEO Meta Description</label>
                    <input type="text" name="meta_description" value="{{ old('meta_description', $blogPost->meta_description) }}" class="glass-input" style="width: 100%; font-size: 0.86rem;">
                </div>
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.86rem; font-weight: 700; color: #0f172a; cursor: pointer;">
                    <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $blogPost->is_featured) ? 'checked' : '' }} style="width: 16px; height: 16px;">
                    <span>★ Feature this post at the top of the Blog page</span>
                </label>

                <div style="display: flex; gap: 0.65rem;">
                    <a href="{{ route('admin.blogs.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary" style="padding: 0.72rem 1.5rem; font-weight: 800;">Save Changes</button>
                </div>
            </div>
        </form>
    </div>

    @push('scripts')
    <script>
        function insertEditSnippet(snippet) {
            const el = document.getElementById('editBlogContent');
            if (!el) return;
            const start = el.selectionStart || 0;
            const end = el.selectionEnd || 0;
            el.value = el.value.substring(0, start) + snippet + el.value.substring(end);
            el.focus();
            el.selectionStart = el.selectionEnd = start + snippet.length;
            el.dispatchEvent(new Event('input'));
        }

        document.addEventListener('DOMContentLoaded', function () {
            const ta = document.getElementById('editBlogContent');
            const counter = document.getElementById('editWordCounter');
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
