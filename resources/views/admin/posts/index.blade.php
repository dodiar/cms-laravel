@extends('layouts.admin')

@section('title', 'Kelola Artikel - ' . config('app.name', 'CMS Laravel'))

@section('content')
    <div class="admin-toolbar">
        <div>
            <h1 class="admin-page-title">Artikel</h1>
            <p class="admin-page-subtitle">
                Kelola daftar artikel, filter status, publikasi, dan trash sesuai hak akses Anda.
            </p>
        </div>

        @can('create', App\Models\Post::class)
            <a href="{{ route('admin.posts.create') }}" class="btn btn-primary">+ Tambah Artikel</a>
        @endcan
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="admin-toolbar">
        <div class="admin-tabs" role="tablist" aria-label="Filter daftar artikel">
            <a href="{{ route('admin.posts.index') }}" class="admin-tab {{ ! $isTrash ? 'is-active' : '' }}">
                Aktif ({{ $activeCount }})
            </a>
            <a href="{{ route('admin.posts.index', ['trash' => 1]) }}" class="admin-tab {{ $isTrash ? 'is-active' : '' }}">
                Trash ({{ $trashCount }})
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.posts.index') }}" class="admin-filter-bar">
        @if ($isTrash)
            <input type="hidden" name="trash" value="1">
        @endif

        <div class="admin-filter-field">
            <label for="search" class="form-label">Cari Artikel</label>
            <input
                id="search"
                type="search"
                name="search"
                value="{{ $search }}"
                class="form-control"
                placeholder="Judul, slug, atau ringkasan..."
            >
        </div>

        <div class="admin-filter-field">
            <label for="status" class="form-label">Status</label>
            <select id="status" name="status" class="form-control">
                <option value="">Semua Status</option>
                <option value="draft" {{ $status === 'draft' ? 'selected' : '' }}>Draft</option>
                <option value="published" {{ $status === 'published' ? 'selected' : '' }}>Published</option>
            </select>
        </div>

        <div class="admin-table-actions">
            <button type="submit" class="btn btn-primary">Filter</button>
            @if ($search !== '' || $status !== '')
                <a href="{{ route('admin.posts.index', $isTrash ? ['trash' => 1] : []) }}" class="btn btn-outline">Reset</a>
            @endif
        </div>
    </form>

    <div class="admin-panel">
        @if ($posts->isEmpty() && $posts->total() > 0)
            <div class="empty-state-banner" role="status">
                <strong>Halaman {{ $posts->currentPage() }} berada di luar jangkauan hasil.</strong>
                <span>Data tersedia hingga halaman {{ $posts->lastPage() }}.</span>
                <a href="{{ $posts->url($posts->lastPage()) }}" class="btn btn-outline btn-sm">
                    Kembali ke Halaman {{ $posts->lastPage() }}
                </a>
            </div>

            <div class="admin-pagination">
                {{ $posts->links('admin.components.pagination') }}
            </div>
        @elseif ($posts->isEmpty())
            <div class="empty-state-banner" role="status">
                <strong>{{ $isTrash ? 'Trash artikel kosong.' : 'Belum ada artikel.' }}</strong>
                <span>
                    {{ $isTrash ? 'Tidak ada artikel yang dihapus sementara.' : 'Silakan tambah artikel baru atau ubah filter pencarian.' }}
                </span>
            </div>
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Kategori</th>
                            <th>Status</th>
                            <th>Penulis</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($posts as $post)
                            <tr>
                                <td>
                                    <strong>{{ $post->title }}</strong>
                                    <div class="stat-empty-note">{{ $post->slug }}</div>
                                </td>
                                <td>{{ $post->category?->name ?? '—' }}</td>
                                <td>
                                    @if ($post->status === App\Enums\ContentStatus::Published)
                                        <span class="badge badge-published">Published</span>
                                    @else
                                        <span class="badge badge-draft">Draft</span>
                                    @endif
                                </td>
                                <td>{{ $post->author?->name ?? '—' }}</td>
                                <td>
                                    <div class="admin-table-actions">
                                        @if ($isTrash)
                                            @can('restore', $post)
                                                <form method="POST" action="{{ route('admin.posts.restore', ['id' => $post->id]) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline btn-sm">Pulihkan</button>
                                                </form>
                                            @endcan
                                        @else
                                            @can('update', $post)
                                                <a href="{{ route('admin.posts.edit', ['id' => $post->id]) }}" class="btn btn-outline btn-sm">Edit</a>
                                            @endcan

                                            @can('publish', $post)
                                                @if ($post->status === App\Enums\ContentStatus::Draft)
                                                    <form method="POST" action="{{ route('admin.posts.publish', ['id' => $post->id]) }}">
                                                        @csrf
                                                        <button type="submit" class="btn btn-primary btn-sm">Publish</button>
                                                    </form>
                                                @else
                                                    <form method="POST" action="{{ route('admin.posts.unpublish', ['id' => $post->id]) }}">
                                                        @csrf
                                                        <button type="submit" class="btn btn-outline btn-sm">Unpublish</button>
                                                    </form>
                                                @endif
                                            @endcan

                                            @can('delete', $post)
                                                <details class="inline-confirm">
                                                    <summary class="btn btn-danger-outline btn-sm">Hapus</summary>
                                                    <div class="inline-confirm-box">
                                                        <span>Pindahkan ke trash? ("{{ $post->title }}")</span>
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
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="admin-pagination">
                {{ $posts->links('admin.components.pagination') }}
            </div>
        @endif
    </div>
@endsection
