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
            @can('delete', $post)
                <details class="inline-confirm">
                    <summary class="btn btn-danger-outline">Hapus ke Trash</summary>
                    <div class="inline-confirm-box">
                        <span>Pindahkan "{{ $post->title }}" ke trash?</span>
                        <form
                            method="POST"
                            action="{{ route('admin.posts.destroy', ['id' => $post->id]) }}"
                            data-confirm-delete
                            data-item-name="{{ $post->title }}"
                            data-item-type="artikel"
                        >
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
                <button type="submit" name="intent" value="save" class="btn btn-primary">Simpan Perubahan</button>

                @can('publish', $post)
                    @if ($post->status === App\Enums\ContentStatus::Draft)
                        <button type="submit" name="intent" value="publish" class="btn btn-outline">Simpan &amp; Publish</button>
                    @else
                        <button type="submit" name="intent" value="unpublish" class="btn btn-outline">Simpan &amp; Kembalikan ke Draft</button>
                    @endif
                @endcan

                <a href="{{ route('admin.posts.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
@endsection
