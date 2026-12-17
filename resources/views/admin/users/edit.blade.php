@extends('layouts.admin')

@section('title', 'Edit Pengguna - ' . config('app.name', 'CMS Laravel'))

@section('content')
    <div class="admin-toolbar">
        <div>
            <h1 class="admin-page-title">Edit Pengguna</h1>
            <p class="admin-page-subtitle">
                Perbarui profil, role, status aktif, atau reset password pengguna.
            </p>
        </div>

        <a href="{{ route('admin.users.index') }}" class="btn btn-outline">Kembali ke Daftar</a>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    <div class="admin-panel">
        <form method="POST" action="{{ route('admin.users.update', ['id' => $managedUser->id]) }}">
            @csrf
            @method('PUT')

            @include('admin.users._form')

            <div class="admin-table-actions">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
@endsection
