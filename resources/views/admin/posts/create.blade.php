@extends('layouts.admin')

@section('title', 'Tambah Artikel - ' . config('app.name', 'CMS Laravel'))

@section('content')
    <div class="admin-toolbar">
        <div>
            <h1 class="admin-page-title">Tambah Artikel</h1>
            <p class="admin-page-subtitle">Artikel baru disimpan sebagai draft terlebih dahulu.</p>
        </div>

        <a href="{{ route('admin.posts.index') }}" class="btn btn-outline">Kembali ke Daftar</a>
    </div>

    <div class="admin-panel">
        <form method="POST" action="{{ route('admin.posts.store') }}">
            @csrf

            @include('admin.posts._form')

            <div class="admin-table-actions">
                <button type="submit" class="btn btn-primary">Simpan Draft</button>
                <a href="{{ route('admin.posts.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
@endsection
