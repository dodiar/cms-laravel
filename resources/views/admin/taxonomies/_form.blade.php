@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        Periksa kembali isian formulir di bawah ini.
    </div>
@endif

<div class="form-grid form-grid-2">
    <div class="form-group">
        <label for="name" class="form-label">Nama</label>
        <input
            id="name"
            type="text"
            name="name"
            value="{{ old('name', $item->name) }}"
            class="form-control"
            required
        >
        @error('name')
            <div class="form-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <label for="slug" class="form-label">Slug</label>
        <input
            id="slug"
            type="text"
            name="slug"
            value="{{ old('slug', $item->slug) }}"
            class="form-control"
            placeholder="{{ $slugPlaceholder ?? 'contoh-slug' }}"
            required
        >
        @error('slug')
            <div class="form-error">{{ $message }}</div>
        @enderror
    </div>
</div>
