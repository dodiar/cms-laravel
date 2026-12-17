<div class="admin-toolbar">
    <div>
        <h1 class="admin-page-title">{{ $heading }}</h1>
        <p class="admin-page-subtitle">{{ $subtitle }}</p>
    </div>

    @can('create', $modelClass)
        <a href="{{ route($routePrefix . '.create') }}" class="btn btn-primary">+ Tambah {{ $singular }}</a>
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
    <div class="admin-tabs" role="tablist" aria-label="Filter daftar {{ strtolower($singular) }}">
        <a href="{{ route($routePrefix . '.index') }}" class="admin-tab {{ ! $isTrash ? 'is-active' : '' }}">
            Aktif ({{ $activeCount }})
        </a>
        <a href="{{ route($routePrefix . '.index', ['trash' => 1]) }}" class="admin-tab {{ $isTrash ? 'is-active' : '' }}">
            Trash ({{ $trashCount }})
        </a>
    </div>
</div>

<form method="GET" action="{{ route($routePrefix . '.index') }}" class="admin-filter-bar">
    @if ($isTrash)
        <input type="hidden" name="trash" value="1">
    @endif

    <div class="admin-filter-field">
        <label for="search" class="form-label">Cari {{ $singular }}</label>
        <input
            id="search"
            type="search"
            name="search"
            value="{{ $search }}"
            class="form-control"
            placeholder="Nama atau slug..."
        >
    </div>

    <div class="admin-table-actions">
        <button type="submit" class="btn btn-primary">Filter</button>
        @if ($search !== '')
            <a href="{{ route($routePrefix . '.index', $isTrash ? ['trash' => 1] : []) }}" class="btn btn-outline">Reset</a>
        @endif
    </div>
</form>

<div class="admin-panel">
    @if ($items->isEmpty() && $items->total() > 0)
        <div class="empty-state-banner" role="status">
            <strong>Halaman {{ $items->currentPage() }} berada di luar jangkauan hasil.</strong>
            <span>Data tersedia hingga halaman {{ $items->lastPage() }}.</span>
            <a href="{{ $items->url($items->lastPage()) }}" class="btn btn-outline btn-sm">
                Kembali ke Halaman {{ $items->lastPage() }}
            </a>
        </div>

        <div class="admin-pagination">
            {{ $items->links('admin.components.pagination') }}
        </div>
    @elseif ($items->isEmpty())
        <div class="empty-state-banner" role="status">
            <strong>{{ $isTrash ? 'Trash ' . strtolower($singular) . ' kosong.' : 'Belum ada ' . strtolower($singular) . '.' }}</strong>
            <span>
                {{ $isTrash ? 'Tidak ada data yang dihapus sementara.' : 'Silakan tambah data baru atau ubah filter pencarian.' }}
            </span>
        </div>
    @else
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Slug</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <td><strong>{{ $item->name }}</strong></td>
                            <td>{{ $item->slug }}</td>
                            <td>
                                <div class="admin-table-actions">
                                    @if ($isTrash)
                                        @can('restore', $item)
                                            <form method="POST" action="{{ route($routePrefix . '.restore', ['id' => $item->id]) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-outline btn-sm">Pulihkan</button>
                                            </form>
                                        @endcan
                                    @else
                                        @can('update', $item)
                                            <a href="{{ route($routePrefix . '.edit', ['id' => $item->id]) }}" class="btn btn-outline btn-sm">Edit</a>
                                        @endcan

                                        @can('delete', $item)
                                            <details class="inline-confirm">
                                                <summary class="btn btn-danger-outline btn-sm">Hapus</summary>
                                                <div class="inline-confirm-box">
                                                    <span>Pindahkan ke trash? ("{{ $item->name }}")</span>
                                                    <form
                                                        method="POST"
                                                        action="{{ route($routePrefix . '.destroy', ['id' => $item->id]) }}"
                                                        data-confirm-delete
                                                        data-item-name="{{ $item->name }}"
                                                        data-item-type="{{ strtolower($singular) }}"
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
            {{ $items->links('admin.components.pagination') }}
        </div>
    @endif
</div>
