@extends('layouts.admin')

@section('title', 'Dashboard Admin - ' . config('app.name', 'CMS Laravel'))

@section('content')
    <div class="dashboard-header">
        <div>
            <h1 class="admin-page-title">Dashboard</h1>
            <p class="admin-page-subtitle">
                Selamat datang, {{ $user->name }}. Ringkasan data ditampilkan sesuai hak akses role Anda.
            </p>
        </div>

        <nav class="dashboard-quick-nav" aria-label="Navigasi ringkasan">
            <a href="#artikel" class="btn btn-outline">Ringkasan Artikel</a>
            <a href="#halaman" class="btn btn-outline">Ringkasan Halaman</a>
            <a href="#media" class="btn btn-outline">Ringkasan Media</a>
            @isset($stats['categories'])
                <a href="#kategori" class="btn btn-outline">Ringkasan Kategori</a>
            @endisset
            @isset($stats['tags'])
                <a href="#tag" class="btn btn-outline">Ringkasan Tag</a>
            @endisset
            @isset($stats['users'])
                <a href="#pengguna" class="btn btn-outline">Ringkasan Pengguna</a>
            @endisset
            <a href="{{ route('public.home') }}" class="btn btn-primary">Lihat Situs Publik</a>
        </nav>
    </div>

    @if (! $hasAnyContent)
        <div class="empty-state-banner" role="status">
            <strong>Belum ada konten.</strong>
            <span>Ringkasan artikel, halaman, dan media akan muncul setelah konten dibuat atau diunggah.</span>
        </div>
    @endif

    <div class="stats-grid">
        <section id="artikel" class="stat-card" aria-labelledby="stat-heading-posts">
            <div class="stat-card-header">
                <h2 id="stat-heading-posts" class="stat-label">Artikel</h2>
                <a href="{{ route('admin.posts.index') }}" class="stat-action-link">Kelola Artikel</a>
            </div>
            <div class="stat-value">{{ $stats['posts']['active'] }}</div>
            <dl class="stat-breakdown">
                <div class="stat-breakdown-item">
                    <dt>Aktif</dt>
                    <dd>{{ $stats['posts']['active'] }}</dd>
                </div>
                <div class="stat-breakdown-item">
                    <dt>Draft</dt>
                    <dd>{{ $stats['posts']['draft'] }}</dd>
                </div>
                <div class="stat-breakdown-item">
                    <dt>Published</dt>
                    <dd>{{ $stats['posts']['published'] }}</dd>
                </div>
                <div class="stat-breakdown-item">
                    <dt>Trash</dt>
                    <dd>{{ $stats['posts']['trash'] }}</dd>
                </div>
            </dl>
            @if ($stats['posts']['active'] === 0 && $stats['posts']['trash'] === 0)
                <p class="stat-empty-note">Belum ada artikel.</p>
            @endif
        </section>

        <section id="halaman" class="stat-card" aria-labelledby="stat-heading-pages">
            <div class="stat-card-header">
                <h2 id="stat-heading-pages" class="stat-label">Halaman</h2>
                <a href="{{ route('admin.pages.index') }}" class="stat-action-link">Kelola Halaman</a>
            </div>
            <div class="stat-value">{{ $stats['pages']['active'] }}</div>
            <dl class="stat-breakdown">
                <div class="stat-breakdown-item">
                    <dt>Aktif</dt>
                    <dd>{{ $stats['pages']['active'] }}</dd>
                </div>
                <div class="stat-breakdown-item">
                    <dt>Draft</dt>
                    <dd>{{ $stats['pages']['draft'] }}</dd>
                </div>
                <div class="stat-breakdown-item">
                    <dt>Published</dt>
                    <dd>{{ $stats['pages']['published'] }}</dd>
                </div>
                <div class="stat-breakdown-item">
                    <dt>Trash</dt>
                    <dd>{{ $stats['pages']['trash'] }}</dd>
                </div>
            </dl>
            @if ($stats['pages']['active'] === 0 && $stats['pages']['trash'] === 0)
                <p class="stat-empty-note">Belum ada halaman.</p>
            @endif
        </section>

        <section id="media" class="stat-card" aria-labelledby="stat-heading-media">
            <div class="stat-card-header">
                <h2 id="stat-heading-media" class="stat-label">Media</h2>
                <a href="{{ route('admin.media.index') }}" class="stat-action-link">Kelola Media</a>
            </div>
            <div class="stat-value">{{ $stats['media']['active'] }}</div>
            <dl class="stat-breakdown">
                <div class="stat-breakdown-item">
                    <dt>Aktif</dt>
                    <dd>{{ $stats['media']['active'] }}</dd>
                </div>
                <div class="stat-breakdown-item">
                    <dt>Trash</dt>
                    <dd>{{ $stats['media']['trash'] }}</dd>
                </div>
            </dl>
            @if ($stats['media']['active'] === 0 && $stats['media']['trash'] === 0)
                <p class="stat-empty-note">Belum ada media.</p>
            @endif
        </section>

        @isset($stats['categories'])
            <section id="kategori" class="stat-card" aria-labelledby="stat-heading-categories">
                <div class="stat-card-header">
                    <h2 id="stat-heading-categories" class="stat-label">Kategori</h2>
                    <a href="{{ route('admin.categories.index') }}" class="stat-action-link">Kelola Kategori</a>
                </div>
                <div class="stat-value">{{ $stats['categories']['active'] }}</div>
                <dl class="stat-breakdown">
                    <div class="stat-breakdown-item">
                        <dt>Aktif</dt>
                        <dd>{{ $stats['categories']['active'] }}</dd>
                    </div>
                    <div class="stat-breakdown-item">
                        <dt>Trash</dt>
                        <dd>{{ $stats['categories']['trash'] }}</dd>
                    </div>
                </dl>
                @if ($stats['categories']['active'] === 0 && $stats['categories']['trash'] === 0)
                    <p class="stat-empty-note">Belum ada kategori.</p>
                @endif
            </section>
        @endisset

        @isset($stats['tags'])
            <section id="tag" class="stat-card" aria-labelledby="stat-heading-tags">
                <div class="stat-card-header">
                    <h2 id="stat-heading-tags" class="stat-label">Tag</h2>
                    <a href="{{ route('admin.tags.index') }}" class="stat-action-link">Kelola Tag</a>
                </div>
                <div class="stat-value">{{ $stats['tags']['active'] }}</div>
                <dl class="stat-breakdown">
                    <div class="stat-breakdown-item">
                        <dt>Aktif</dt>
                        <dd>{{ $stats['tags']['active'] }}</dd>
                    </div>
                    <div class="stat-breakdown-item">
                        <dt>Trash</dt>
                        <dd>{{ $stats['tags']['trash'] }}</dd>
                    </div>
                </dl>
                @if ($stats['tags']['active'] === 0 && $stats['tags']['trash'] === 0)
                    <p class="stat-empty-note">Belum ada tag.</p>
                @endif
            </section>
        @endisset

        @isset($stats['users'])
            <section id="pengguna" class="stat-card" aria-labelledby="stat-heading-users">
                <div class="stat-card-header">
                    <h2 id="stat-heading-users" class="stat-label">Pengguna</h2>
                    <a href="{{ route('admin.users.index') }}" class="stat-action-link">Kelola Pengguna</a>
                </div>
                <div class="stat-value">{{ $stats['users']['total'] }}</div>
                <dl class="stat-breakdown">
                    <div class="stat-breakdown-item">
                        <dt>Total</dt>
                        <dd>{{ $stats['users']['total'] }}</dd>
                    </div>
                    <div class="stat-breakdown-item">
                        <dt>Aktif</dt>
                        <dd>{{ $stats['users']['active'] }}</dd>
                    </div>
                    <div class="stat-breakdown-item">
                        <dt>Nonaktif</dt>
                        <dd>{{ $stats['users']['inactive'] }}</dd>
                    </div>
                </dl>
            </section>
        @endisset
    </div>
@endsection
