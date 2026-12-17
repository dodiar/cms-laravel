@extends('layouts.admin')

@section('title', 'Kelola Tag - ' . config('app.name', 'CMS Laravel'))

@section('content')
    @include('admin.taxonomies._index', [
        'heading' => 'Tag',
        'subtitle' => 'Kelola tag artikel, pencarian, dan trash.',
        'singular' => 'Tag',
        'routePrefix' => 'admin.tags',
        'modelClass' => App\Models\Tag::class,
        'items' => $tags,
    ])
@endsection
