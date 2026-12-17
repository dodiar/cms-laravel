@extends('layouts.admin')

@section('title', 'Kelola Media - ' . config('app.name', 'CMS Laravel'))

@section('content')
    <div class="admin-toolbar">
        <div>
            <h1 class="admin-page-title">Media</h1>
            <p class="admin-page-subtitle">
                Unggah berkas gambar (JPEG, PNG, atau WebP maksimal 5 MB) dan kelola media aktif maupun trash.
            </p>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    @can('create', App\Models\Media::class)
        <div class="admin-panel" style="margin-bottom: 1.25rem;">
            <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="form-group">
                    <label for="file" class="form-label">Unggah Gambar</label>
                    <input
                        id="file"
                        type="file"
                        name="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="form-control"
                        required
                    >
                    @error('file')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary">Unggah Media</button>
            </form>
        </div>
    @endcan

    <div class="admin-toolbar">
        <div class="admin-tabs" role="tablist" aria-label="Filter daftar media">
            <a href="{{ route('admin.media.index') }}" class="admin-tab {{ ! $isTrash ? 'is-active' : '' }}">
                Aktif ({{ $activeCount }})
            </a>
            <a href="{{ route('admin.media.index', ['trash' => 1]) }}" class="admin-tab {{ $isTrash ? 'is-active' : '' }}">
                Trash ({{ $trashCount }})
            </a>
        </div>
    </div>

    <div class="admin-panel">
        @if ($mediaItems->isEmpty() && $mediaItems->total() > 0)
            <div class="empty-state-banner" role="status">
                <strong>Halaman {{ $mediaItems->currentPage() }} berada di luar jangkauan hasil.</strong>
                <span>Data tersedia hingga halaman {{ $mediaItems->lastPage() }}.</span>
                <a href="{{ $mediaItems->url($mediaItems->lastPage()) }}" class="btn btn-outline btn-sm">
                    Kembali ke Halaman {{ $mediaItems->lastPage() }}
                </a>
            </div>

            <div class="admin-pagination">
                {{ $mediaItems->links('admin.components.pagination') }}
            </div>
        @elseif ($mediaItems->isEmpty())
            <div class="empty-state-banner" role="status">
                <strong>{{ $isTrash ? 'Trash media kosong.' : 'Belum ada media.' }}</strong>
                <span>
                    {{ $isTrash ? 'Tidak ada media yang dihapus sementara.' : 'Silakan unggah gambar melalui formulir di atas.' }}
                </span>
            </div>
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Berkas</th>
                            <th>Tipe MIME</th>
                            <th>Ukuran</th>
                            <th>Pengunggah</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($mediaItems as $media)
                            <tr>
                                <td>
                                    <strong>{{ $media->original_name }}</strong>
                                    <div class="stat-empty-note">{{ $media->path }}</div>
                                </td>
                                <td>{{ $media->mime_type }}</td>
                                <td>{{ number_format($media->size / 1024, 1) }} KB</td>
                                <td>{{ $media->uploader?->name ?? '—' }}</td>
                                <td>
                                    <div class="admin-table-actions">
                                        @if ($isTrash)
                                            @can('restore', $media)
                                                <form method="POST" action="{{ route('admin.media.restore', ['id' => $media->id]) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline btn-sm">Pulihkan</button>
                                                </form>
                                            @endcan
                                        @else
                                            @can('view', $media)
                                                <a href="{{ route('admin.media.file', ['id' => $media->id]) }}" class="btn btn-outline btn-sm">Lihat</a>
                                            @endcan

                                            @can('delete', $media)
                                                <details class="inline-confirm">
                                                    <summary class="btn btn-danger-outline btn-sm">Hapus</summary>
                                                    <div class="inline-confirm-box">
                                                        <span>Pindahkan ke trash? ("{{ $media->original_name }}")</span>
                                                        <form
                                                            method="POST"
                                                            action="{{ route('admin.media.destroy', ['id' => $media->id]) }}"
                                                            data-confirm-delete
                                                            data-item-name="{{ $media->original_name }}"
                                                            data-item-type="media"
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
                {{ $mediaItems->links('admin.components.pagination') }}
            </div>
        @endif
    </div>
@endsection
