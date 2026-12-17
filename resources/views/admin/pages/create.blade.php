@extends('layouts.admin')

@section('title', 'Tambah Halaman - ' . config('app.name', 'CMS Laravel'))

@section('content')
    <div class="admin-toolbar">
        <div>
            <h1 class="admin-page-title">Tambah Halaman</h1>
            <p class="admin-page-subtitle">Halaman baru disimpan sebagai draft terlebih dahulu.</p>
        </div>

        <a href="{{ route('admin.pages.index') }}" class="btn btn-outline">Kembali ke Daftar</a>
    </div>

    <div class="admin-panel">
        <form method="POST" action="{{ route('admin.pages.store') }}">
            @csrf

            @include('admin.pages._form')

            <div class="admin-table-actions">
                <button type="submit" class="btn btn-primary">Simpan Draft</button>
                <a href="{{ route('admin.pages.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
@endsection
