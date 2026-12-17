@extends('layouts.public')

@section('title', 'Halaman Tidak Ditemukan (404) - ' . config('app.name', 'CMS Laravel'))

@section('page_header')
    <x-public.breadcrumb :items="[
        ['label' => 'Beranda', 'url' => route('public.home')],
        ['label' => '404'],
    ]" />
    <h1 class="page-title">Halaman Tidak Ditemukan</h1>
    <p class="page-subtitle">
        Konten yang Anda cari tidak tersedia, telah dipindahkan, atau belum dipublikasikan.
    </p>
@endsection

@section('content')
    <x-public.empty-state
        title="404 - Konten Tidak Tersedia"
        description="Periksa kembali alamat URL atau telusuri artikel terbaru kami."
    >
        <a href="{{ route('public.home') }}" class="btn btn-primary">Kembali ke Beranda</a>
        <a href="{{ route('public.posts.index') }}" class="btn btn-outline">Lihat Artikel</a>
    </x-public.empty-state>
@endsection
