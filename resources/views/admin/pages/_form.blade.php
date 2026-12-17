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
                value="{{ old('title', $page->title) }}"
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
                value="{{ old('slug', $page->slug) }}"
                class="form-control"
                placeholder="contoh-slug-halaman"
                required
            >
            @error('slug')
                <div class="form-error">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="form-group">
        <label for="body" class="form-label">Isi Halaman</label>
        <textarea
            id="body"
            name="body"
            rows="10"
            class="form-control"
        >{{ old('body', $page->body) }}</textarea>
        @error('body')
            <div class="form-error">{{ $message }}</div>
        @enderror
    </div>
</div>
