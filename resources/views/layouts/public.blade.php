<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $__env->yieldContent('title', config('app.name', 'CMS Laravel')) }}</title>
    <meta name="description" content="{{ $__env->yieldContent('meta_description', 'Portal artikel dan informasi berbasis CMS Laravel.') }}">
    @vite(['resources/css/public.css', 'resources/js/public.js'])
    @stack('head')
</head>
<body class="public-body">
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    <header class="site-header" role="banner">
        <div class="container header-inner">
            <a href="{{ url('/') }}" class="site-brand">
                <span>{{ config('app.name', 'CMS Laravel') }}</span>
            </a>

            <button
                type="button"
                class="nav-toggle"
                data-nav-toggle
                aria-expanded="false"
                aria-controls="primary-navigation"
                aria-label="Buka menu navigasi"
            >
                <span aria-hidden="true">&#9776;</span>
                <span>Menu</span>
            </button>

            <nav id="primary-navigation" class="site-nav" data-nav-menu aria-label="Navigasi utama">
                <ul class="nav-list">
                    <li>
                        <a href="{{ route('public.home') }}" class="nav-link {{ request()->routeIs('public.home') ? 'is-active' : '' }}">
                            Beranda
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('public.posts.index') }}" class="nav-link {{ request()->routeIs('public.posts.*') ? 'is-active' : '' }}">
                            Artikel
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('public.pages.index') }}" class="nav-link {{ request()->routeIs('public.pages.*') ? 'is-active' : '' }}">
                            Halaman
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <main id="main-content" class="site-main" tabindex="-1">
        @hasSection('page_header')
            <section class="page-header">
                <div class="container">
                    @yield('page_header')
                </div>
            </section>
        @endif

        <div class="container">
            @yield('content')
        </div>
    </main>

    <footer class="site-footer" role="contentinfo">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <p class="footer-brand">{{ config('app.name', 'CMS Laravel') }}</p>
                    <p class="footer-tagline">
                        Sistem manajemen konten ringan untuk artikel dan halaman statis.
                    </p>
                </div>

                <div>
                    <h2 class="footer-heading">Navigasi</h2>
                    <ul class="footer-links">
                        <li><a href="{{ route('public.home') }}">Beranda</a></li>
                        <li><a href="{{ route('public.posts.index') }}">Artikel</a></li>
                        <li><a href="{{ route('public.pages.index') }}">Halaman</a></li>
                    </ul>
                </div>

                <div>
                    <h2 class="footer-heading">Informasi</h2>
                    <ul class="footer-links">
                        <li><a href="{{ url('/api/v1/posts') }}">API Publik</a></li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <span>&copy; {{ date('Y') }} {{ config('app.name', 'CMS Laravel') }}. Seluruh hak cipta dilindungi.</span>
                <span>Ditenagai oleh Laravel</span>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
