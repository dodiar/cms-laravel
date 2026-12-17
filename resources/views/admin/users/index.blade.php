@extends('layouts.admin')

@section('title', 'Kelola Pengguna - ' . config('app.name', 'CMS Laravel'))

@section('content')
    <div class="admin-toolbar">
        <div>
            <h1 class="admin-page-title">Pengguna</h1>
            <p class="admin-page-subtitle">
                Kelola akun pengguna, role, password, dan status aktif. Khusus Admin.
            </p>
        </div>

        @can('create', App\Models\User::class)
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary">+ Tambah Pengguna</a>
        @endcan
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    <form method="GET" action="{{ route('admin.users.index') }}" class="admin-filter-bar">
        <div class="admin-filter-field">
            <label for="search" class="form-label">Cari Pengguna</label>
            <input
                id="search"
                type="search"
                name="search"
                value="{{ $search }}"
                class="form-control"
                placeholder="Nama atau email..."
            >
        </div>

        <div class="admin-filter-field">
            <label for="role" class="form-label">Role</label>
            <select id="role" name="role" class="form-control">
                <option value="">Semua Role</option>
                @foreach ($roles as $roleOption)
                    <option value="{{ $roleOption->value }}" {{ $role === $roleOption->value ? 'selected' : '' }}>
                        {{ ucfirst($roleOption->value) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="admin-filter-field">
            <label for="is_active" class="form-label">Status</label>
            <select id="is_active" name="is_active" class="form-control">
                <option value="">Semua Status</option>
                <option value="1" {{ $isActiveFilter === '1' ? 'selected' : '' }}>Aktif</option>
                <option value="0" {{ $isActiveFilter === '0' ? 'selected' : '' }}>Nonaktif</option>
            </select>
        </div>

        <div class="admin-table-actions">
            <button type="submit" class="btn btn-primary">Filter</button>
            @if ($search !== '' || $role !== '' || $isActiveFilter !== '')
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline">Reset</a>
            @endif
        </div>
    </form>

    <div class="admin-panel">
        @if ($users->isEmpty() && $users->total() > 0)
            <div class="empty-state-banner" role="status">
                <strong>Halaman {{ $users->currentPage() }} berada di luar jangkauan hasil.</strong>
                <span>Data tersedia hingga halaman {{ $users->lastPage() }}.</span>
                <a href="{{ $users->url($users->lastPage()) }}" class="btn btn-outline btn-sm">
                    Kembali ke Halaman {{ $users->lastPage() }}
                </a>
            </div>

            <div class="admin-pagination">
                {{ $users->links('admin.components.pagination') }}
            </div>
        @elseif ($users->isEmpty())
            <div class="empty-state-banner" role="status">
                <strong>Belum ada pengguna yang cocok.</strong>
                <span>Ubah filter pencarian atau tambahkan pengguna baru.</span>
            </div>
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $item)
                            <tr>
                                <td><strong>{{ $item->name }}</strong></td>
                                <td>{{ $item->email }}</td>
                                <td>{{ ucfirst($item->role->value) }}</td>
                                <td>
                                    @if ($item->isActive())
                                        <span class="badge badge-published">Aktif</span>
                                    @else
                                        <span class="badge badge-draft">Nonaktif</span>
                                    @endif
                                </td>
                                <td>
                                    @can('update', $item)
                                        <a href="{{ route('admin.users.edit', ['id' => $item->id]) }}" class="btn btn-outline btn-sm">Edit</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="admin-pagination">
                {{ $users->links('admin.components.pagination') }}
            </div>
        @endif
    </div>
@endsection
