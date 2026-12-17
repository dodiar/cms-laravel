@extends('layouts.admin')

@section('title', 'Kelola Kategori - ' . config('app.name', 'CMS Laravel'))

@section('content')
    @include('admin.taxonomies._index', [
        'heading' => 'Kategori',
        'subtitle' => 'Kelola kategori artikel, pencarian, dan trash.',
        'singular' => 'Kategori',
        'routePrefix' => 'admin.categories',
        'modelClass' => App\Models\Category::class,
        'items' => $categories,
    ])
@endsection
