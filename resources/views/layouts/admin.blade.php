<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $__env->yieldContent('title', 'Panel Admin - ' . config('app.name', 'CMS Laravel')) }}</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin-body">
    <a href="#admin-main-content" class="skip-link">Lewati ke konten utama</a>

    <div class="admin-shell">
        <aside class="admin-sidebar" aria-label="Menu admin">
            <div class="admin-sidebar-header">
                <a href="{{ route('admin.dashboard') }}" class="admin-brand">
                    {{ config('app.name', 'CMS Laravel') }}
                </a>

                <button
                    type="button"
                    class="admin-nav-toggle"
                    data-admin-nav-toggle
                    aria-expanded="false"
                    aria-controls="admin-sidebar-nav"
                >
                    Menu
                </button>
            </div>

            <nav id="admin-sidebar-nav" class="admin-nav" data-admin-nav aria-label="Navigasi admin">
                <ul class="admin-nav-list">
                    <li>
                        <a href="{{ route('admin.dashboard') }}" class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                            Dashboard
                        </a>
                    </li>

                    @can('viewAny', App\Models\Post::class)
                        <li>
                            <a href="{{ route('admin.posts.index') }}" class="admin-nav-link {{ request()->routeIs('admin.posts.*') ? 'is-active' : '' }}">
                                Artikel
                            </a>
                        </li>
                    @endcan

                    @can('viewAny', App\Models\Page::class)
                        <li>
                            <a href="{{ route('admin.pages.index') }}" class="admin-nav-link {{ request()->routeIs('admin.pages.*') ? 'is-active' : '' }}">
                                Halaman
                            </a>
                        </li>
                    @endcan

                    @can('viewAny', App\Models\Media::class)
                        <li>
                            <a href="{{ route('admin.media.index') }}" class="admin-nav-link {{ request()->routeIs('admin.media.*') ? 'is-active' : '' }}">
                                Media
                            </a>
                        </li>
                    @endcan

                    @can('viewAny', App\Models\Category::class)
                        <li>
                            <a href="{{ route('admin.categories.index') }}" class="admin-nav-link {{ request()->routeIs('admin.categories.*') ? 'is-active' : '' }}">
                                Kategori
                            </a>
                        </li>
                    @endcan

                    @can('viewAny', App\Models\Tag::class)
                        <li>
                            <a href="{{ route('admin.tags.index') }}" class="admin-nav-link {{ request()->routeIs('admin.tags.*') ? 'is-active' : '' }}">
                                Tag
                            </a>
                        </li>
                    @endcan

                    @can('viewAny', App\Models\User::class)
                        <li>
                            <a href="{{ route('admin.users.index') }}" class="admin-nav-link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}">
                                Pengguna
                            </a>
                        </li>
                    @endcan

                    <li>
                        <a href="{{ route('public.home') }}" class="admin-nav-link">
                            Lihat Situs Publik
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

        <div class="admin-main-wrapper">
            <header class="admin-topbar">
                <div class="admin-user-meta">
                    <span>Masuk sebagai <strong>{{ auth()->user()->name }}</strong></span>
                    <span class="admin-role-badge">{{ auth()->user()->role->value }}</span>
                </div>

                <form action="{{ route('admin.logout') }}" method="post">
                    @csrf
                    <button type="submit" class="btn btn-outline">Keluar</button>
                </form>
            </header>

            <main id="admin-main-content" class="admin-content" tabindex="-1">
                <div
                    id="admin-flash-data"
                    data-status="{{ session('status', '') }}"
                    data-error="{{ $errors->first() }}"
                    hidden
                ></div>
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
