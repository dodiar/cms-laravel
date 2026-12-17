@extends('layouts.admin')

@section('title', 'Tambah Tag - ' . config('app.name', 'CMS Laravel'))

@section('content')
    <div class="admin-toolbar">
        <div>
            <h1 class="admin-page-title">Tambah Tag</h1>
            <p class="admin-page-subtitle">Tambahkan tag baru untuk menandai topik artikel.</p>
        </div>

        <a href="{{ route('admin.tags.index') }}" class="btn btn-outline">Kembali ke Daftar</a>
    </div>

    <div class="admin-panel">
        <form method="POST" action="{{ route('admin.tags.store') }}">
            @csrf

            @include('admin.taxonomies._form', [
                'item' => $tag,
                'slugPlaceholder' => 'contoh-tag',
            ])

            <div class="admin-table-actions">
                <button type="submit" class="btn btn-primary">Simpan Tag</button>
                <a href="{{ route('admin.tags.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
@endsection
