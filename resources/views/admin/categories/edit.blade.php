@extends('layouts.admin')

@section('title', 'Edit Kategori - ' . config('app.name', 'CMS Laravel'))

@section('content')
    <div class="admin-toolbar">
        <div>
            <h1 class="admin-page-title">Edit Kategori</h1>
            <p class="admin-page-subtitle">Perbarui nama atau slug kategori.</p>
        </div>

        <div class="admin-table-actions">
            @can('delete', $category)
                <details class="inline-confirm">
                    <summary class="btn btn-danger-outline">Hapus ke Trash</summary>
                    <div class="inline-confirm-box">
                        <span>Pindahkan ke trash? ("{{ $category->name }}")</span>
                        <form
                            method="POST"
                            action="{{ route('admin.categories.destroy', ['id' => $category->id]) }}"
                            data-confirm-delete
                            data-item-name="{{ $category->name }}"
                            data-item-type="kategori"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger-outline btn-sm">Ya, Hapus ke Trash</button>
                        </form>
                    </div>
                </details>
            @endcan

            <a href="{{ route('admin.categories.index') }}" class="btn btn-outline">Kembali ke Daftar</a>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    <div class="admin-panel">
        <form method="POST" action="{{ route('admin.categories.update', ['id' => $category->id]) }}">
            @csrf
            @method('PUT')

            @include('admin.taxonomies._form', [
                'item' => $category,
                'slugPlaceholder' => 'contoh-kategori',
            ])

            <div class="admin-table-actions">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
@endsection
