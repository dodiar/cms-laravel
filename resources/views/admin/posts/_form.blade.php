@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        Periksa kembali isian formulir di bawah ini.
    </div>
@endif

<div class="form-grid">
    <div class="form-grid form-grid-2">
        <div class="form-group">
            <label for="title" class="form-label">Judul</label>
            <input
                id="title"
                type="text"
                name="title"
                value="{{ old('title', $post->title) }}"
                class="form-control"
                required
            >
            @error('title')
                <div class="form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="slug" class="form-label">Slug</label>
            <input
                id="slug"
                type="text"
                name="slug"
                value="{{ old('slug', $post->slug) }}"
                class="form-control"
                placeholder="contoh-slug-artikel"
                required
            >
            @error('slug')
                <div class="form-error">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="form-grid form-grid-2">
        <div class="form-group">
            <label for="category_id" class="form-label">Kategori</label>
            <select id="category_id" name="category_id" class="form-control">
                <option value="">Tanpa Kategori</option>
                @foreach ($categories as $category)
                    <option
                        value="{{ $category->id }}"
                        {{ (string) old('category_id', $post->category_id) === (string) $category->id ? 'selected' : '' }}
                    >
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            @error('category_id')
                <div class="form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="cover_media_id" class="form-label">Media Sampul</label>
            <select id="cover_media_id" name="cover_media_id" class="form-control">
                <option value="">Tanpa Media Sampul</option>
                @foreach ($mediaItems as $media)
                    <option
                        value="{{ $media->id }}"
                        {{ (string) old('cover_media_id', $post->cover_media_id) === (string) $media->id ? 'selected' : '' }}
                    >
                        {{ $media->original_name ?: $media->path }}
                    </option>
                @endforeach
            </select>
            @error('cover_media_id')
                <div class="form-error">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="form-group">
        <span class="form-label">Tag</span>
        @php
            $selectedTags = collect(old('tag_ids', $post->exists ? $post->tags->pluck('id')->all() : []))
                ->map(fn ($id) => (string) $id)
                ->all();
        @endphp
        @if ($tags->isEmpty())
            <p class="stat-empty-note">Belum ada tag aktif.</p>
        @else
            <div class="tag-checkbox-grid">
                @foreach ($tags as $tag)
                    <label class="tag-checkbox-item">
                        <input
                            type="checkbox"
                            name="tag_ids[]"
                            value="{{ $tag->id }}"
                            {{ in_array((string) $tag->id, $selectedTags, true) ? 'checked' : '' }}
                        >
                        <span>{{ $tag->name }}</span>
                    </label>
                @endforeach
            </div>
        @endif
        @error('tag_ids')
            <div class="form-error">{{ $message }}</div>
        @enderror
        @error('tag_ids.*')
            <div class="form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <label for="excerpt" class="form-label">Ringkasan (Excerpt)</label>
        <textarea
            id="excerpt"
            name="excerpt"
            rows="3"
            class="form-control"
        >{{ old('excerpt', $post->excerpt) }}</textarea>
        @error('excerpt')
            <div class="form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <label for="body" class="form-label">Isi Artikel</label>
        <textarea
            id="body"
            name="body"
            rows="10"
            class="form-control"
        >{{ old('body', $post->body) }}</textarea>
        @error('body')
            <div class="form-error">{{ $message }}</div>
        @enderror
    </div>
</div>
