@extends('layouts.admin')

@section('title', 'Kelola Halaman - ' . config('app.name', 'CMS Laravel'))

@section('content')
    <div class="admin-toolbar">
        <div>
            <h1 class="admin-page-title">Halaman</h1>
            <p class="admin-page-subtitle">
                Kelola daftar halaman statis, filter status, publikasi, dan trash sesuai hak akses Anda.
            </p>
        </div>

        @can('create', App\Models\Page::class)
            <a href="{{ route('admin.pages.create') }}" class="btn btn-primary">+ Tambah Halaman</a>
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
        <div class="admin-tabs" role="tablist" aria-label="Filter daftar halaman">
            <a href="{{ route('admin.pages.index') }}" class="admin-tab {{ ! $isTrash ? 'is-active' : '' }}">
                Aktif ({{ $activeCount }})
            </a>
            <a href="{{ route('admin.pages.index', ['trash' => 1]) }}" class="admin-tab {{ $isTrash ? 'is-active' : '' }}">
                Trash ({{ $trashCount }})
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.pages.index') }}" class="admin-filter-bar">
        @if ($isTrash)
            <input type="hidden" name="trash" value="1">
        @endif

        <div class="admin-filter-field">
            <label for="search" class="form-label">Cari Halaman</label>
            <input
                id="search"
                type="search"
                name="search"
                value="{{ $search }}"
                class="form-control"
                placeholder="Judul atau slug..."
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
                <a href="{{ route('admin.pages.index', $isTrash ? ['trash' => 1] : []) }}" class="btn btn-outline">Reset</a>
            @endif
        </div>
    </form>

    <div class="admin-panel">
        @if ($pages->isEmpty() && $pages->total() > 0)
            <div class="empty-state-banner" role="status">
                <strong>Halaman {{ $pages->currentPage() }} berada di luar jangkauan hasil.</strong>
                <span>Data tersedia hingga halaman {{ $pages->lastPage() }}.</span>
                <a href="{{ $pages->url($pages->lastPage()) }}" class="btn btn-outline btn-sm">
                    Kembali ke Halaman {{ $pages->lastPage() }}
                </a>
            </div>

            <div class="admin-pagination">
                {{ $pages->links('admin.components.pagination') }}
            </div>
        @elseif ($pages->isEmpty())
            <div class="empty-state-banner" role="status">
                <strong>{{ $isTrash ? 'Trash halaman kosong.' : 'Belum ada halaman.' }}</strong>
                <span>
                    {{ $isTrash ? 'Tidak ada halaman yang dihapus sementara.' : 'Silakan tambah halaman baru atau ubah filter pencarian.' }}
                </span>
            </div>
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Status</th>
                            <th>Penulis</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pages as $page)
                            <tr>
                                <td>
                                    <strong>{{ $page->title }}</strong>
                                    <div class="stat-empty-note">{{ $page->slug }}</div>
                                </td>
                                <td>
                                    @if ($page->status === App\Enums\ContentStatus::Published)
                                        <span class="badge badge-published">Published</span>
                                    @else
                                        <span class="badge badge-draft">Draft</span>
                                    @endif
                                </td>
                                <td>{{ $page->author?->name ?? '—' }}</td>
                                <td>
                                    <div class="admin-table-actions">
                                        @if ($isTrash)
                                            @can('restore', $page)
                                                <form method="POST" action="{{ route('admin.pages.restore', ['id' => $page->id]) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline btn-sm">Pulihkan</button>
                                                </form>
                                            @endcan
                                        @else
                                            @can('update', $page)
                                                <a href="{{ route('admin.pages.edit', ['id' => $page->id]) }}" class="btn btn-outline btn-sm">Edit</a>
                                            @endcan

                                            @can('publish', $page)
                                                @if ($page->status === App\Enums\ContentStatus::Draft)
                                                    <form method="POST" action="{{ route('admin.pages.publish', ['id' => $page->id]) }}">
                                                        @csrf
                                                        <button type="submit" class="btn btn-primary btn-sm">Publish</button>
                                                    </form>
                                                @else
                                                    <form method="POST" action="{{ route('admin.pages.unpublish', ['id' => $page->id]) }}">
                                                        @csrf
                                                        <button type="submit" class="btn btn-outline btn-sm">Unpublish</button>
                                                    </form>
                                                @endif
                                            @endcan

                                            @can('delete', $page)
                                                <details class="inline-confirm">
                                                    <summary class="btn btn-danger-outline btn-sm">Hapus</summary>
                                                    <div class="inline-confirm-box">
                                                        <span>Pindahkan ke trash? ("{{ $page->title }}")</span>
                                                        <form
                                                            method="POST"
                                                            action="{{ route('admin.pages.destroy', ['id' => $page->id]) }}"
                                                            data-confirm-delete
                                                            data-item-name="{{ $page->title }}"
                                                            data-item-type="halaman"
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
                {{ $pages->links('admin.components.pagination') }}
            </div>
        @endif
    </div>
@endsection
