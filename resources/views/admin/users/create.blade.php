@extends('layouts.admin')

@section('title', 'Tambah Pengguna - ' . config('app.name', 'CMS Laravel'))

@section('content')
    <div class="admin-toolbar">
        <div>
            <h1 class="admin-page-title">Tambah Pengguna</h1>
            <p class="admin-page-subtitle">Buat akun baru dengan role dan password awal yang aman.</p>
        </div>

        <a href="{{ route('admin.users.index') }}" class="btn btn-outline">Kembali ke Daftar</a>
    </div>

    <div class="admin-panel">
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf

            @include('admin.users._form')

            <div class="admin-table-actions">
                <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
@endsection
