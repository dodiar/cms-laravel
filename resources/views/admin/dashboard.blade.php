@extends('layouts.admin')

@section('title', 'Dashboard Admin - ' . config('app.name', 'CMS Laravel'))

@section('content')
    <h1 class="admin-page-title">Dashboard</h1>
    <p class="admin-page-subtitle">
        Selamat datang, {{ $user->name }}. Ringkasan data ditampilkan sesuai hak akses role Anda.
    </p>

    <div class="stats-grid">
        <div id="artikel" class="stat-card">
            <div class="stat-label">Artikel</div>
            <div class="stat-value">{{ $stats['posts'] }}</div>
        </div>

        <div id="halaman" class="stat-card">
            <div class="stat-label">Halaman</div>
            <div class="stat-value">{{ $stats['pages'] }}</div>
        </div>

        <div id="media" class="stat-card">
            <div class="stat-label">Media</div>
            <div class="stat-value">{{ $stats['media'] }}</div>
        </div>

        @isset($stats['categories'])
            <div id="kategori" class="stat-card">
                <div class="stat-label">Kategori</div>
                <div class="stat-value">{{ $stats['categories'] }}</div>
            </div>
        @endisset

        @isset($stats['tags'])
            <div id="tag" class="stat-card">
                <div class="stat-label">Tag</div>
                <div class="stat-value">{{ $stats['tags'] }}</div>
            </div>
        @endisset

        @isset($stats['users'])
            <div id="pengguna" class="stat-card">
                <div class="stat-label">Pengguna</div>
                <div class="stat-value">{{ $stats['users'] }}</div>
            </div>
        @endisset
    </div>
@endsection
