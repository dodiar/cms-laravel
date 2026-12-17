@extends('layouts.admin')

@section('title', 'Edit Artikel - ' . config('app.name', 'CMS Laravel'))

@section('content')
    <div class="admin-toolbar">
        <div>
            <h1 class="admin-page-title">Edit Artikel</h1>
            <p class="admin-page-subtitle">
                Status saat ini:
                @if ($post->status === App\Enums\ContentStatus::Published)
                    <span class="badge badge-published">Published</span>
                @else
                    <span class="badge badge-draft">Draft</span>
                @endif
            </p>
        </div>

        <div class="admin-table-actions">
            @can('publish', $post)
                @if ($post->status === App\Enums\ContentStatus::Draft)
                    <form method="POST" action="{{ route('admin.posts.publish', ['id' => $post->id]) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary">Publish</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.posts.unpublish', ['id' => $post->id]) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline">Unpublish</button>
                    </form>
                @endif
            @endcan

            @can('delete', $post)
                <details class="inline-confirm">
                    <summary class="btn btn-danger-outline">Hapus ke Trash</summary>
                    <div class="inline-confirm-box">
                        <span>Pindahkan artikel ini ke trash?</span>
                        <form method="POST" action="{{ route('admin.posts.destroy', ['id' => $post->id]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger-outline btn-sm">Ya, Hapus ke Trash</button>
                        </form>
                    </div>
                </details>
            @endcan

            <a href="{{ route('admin.posts.index') }}" class="btn btn-outline">Kembali ke Daftar</a>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    <div class="admin-panel">
        <form method="POST" action="{{ route('admin.posts.update', ['id' => $post->id]) }}">
            @csrf
            @method('PUT')

            @include('admin.posts._form')

            <div class="admin-table-actions">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="{{ route('admin.posts.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
@endsection
