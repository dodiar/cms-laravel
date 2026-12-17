@extends('layouts.admin')

@section('title', 'Tambah Kategori - ' . config('app.name', 'CMS Laravel'))

@section('content')
    <div class="admin-toolbar">
        <div>
            <h1 class="admin-page-title">Tambah Kategori</h1>
            <p class="admin-page-subtitle">Tambahkan kategori baru untuk mengelompokkan artikel.</p>
        </div>

        <a href="{{ route('admin.categories.index') }}" class="btn btn-outline">Kembali ke Daftar</a>
    </div>

    <div class="admin-panel">
        <form method="POST" action="{{ route('admin.categories.store') }}">
            @csrf

            @include('admin.taxonomies._form', [
                'item' => $category,
                'slugPlaceholder' => 'contoh-kategori',
            ])

            <div class="admin-table-actions">
                <button type="submit" class="btn btn-primary">Simpan Kategori</button>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
@endsection
