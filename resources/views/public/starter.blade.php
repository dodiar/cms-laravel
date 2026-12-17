@extends('layouts.public')

@section('title', config('app.name', 'CMS Laravel') . ' - Beranda')

@section('page_header')
    <x-public.breadcrumb :items="[['label' => 'Beranda']]" />
    <h1 class="page-title">{{ config('app.name', 'CMS Laravel') }}</h1>
    <p class="page-subtitle">
        Fondasi tampilan publik CMS berbasis Blade dan CSS custom yang responsif serta mendukung navigasi keyboard.
    </p>
@endsection

@section('content')
    <x-public.alert type="info">
        Layout dan komponen publik telah siap digunakan untuk halaman daftar artikel, detail artikel, dan halaman statis.
    </x-public.alert>

    <section id="artikel" aria-labelledby="section-artikel-heading">
        <h2 id="section-artikel-heading">Artikel Terbaru</h2>
        <x-public.empty-state
            title="Halaman publik artikel segera tersedia"
            description="Rute daftar dan detail artikel publik akan dihubungkan pada tahap berikutnya."
        />
    </section>
@endsection
