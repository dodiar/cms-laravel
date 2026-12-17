@extends('layouts.admin')

@section('title', 'Edit Tag - ' . config('app.name', 'CMS Laravel'))

@section('content')
    <div class="admin-toolbar">
        <div>
            <h1 class="admin-page-title">Edit Tag</h1>
            <p class="admin-page-subtitle">Perbarui nama atau slug tag.</p>
        </div>

        <div class="admin-table-actions">
            @can('delete', $tag)
                <details class="inline-confirm">
                    <summary class="btn btn-danger-outline">Hapus ke Trash</summary>
                    <div class="inline-confirm-box">
                        <span>Pindahkan ke trash? ("{{ $tag->name }}")</span>
                        <form
                            method="POST"
                            action="{{ route('admin.tags.destroy', ['id' => $tag->id]) }}"
                            data-confirm-delete
                            data-item-name="{{ $tag->name }}"
                            data-item-type="tag"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger-outline btn-sm">Ya, Hapus ke Trash</button>
                        </form>
                    </div>
                </details>
            @endcan

            <a href="{{ route('admin.tags.index') }}" class="btn btn-outline">Kembali ke Daftar</a>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    <div class="admin-panel">
        <form method="POST" action="{{ route('admin.tags.update', ['id' => $tag->id]) }}">
            @csrf
            @method('PUT')

            @include('admin.taxonomies._form', [
                'item' => $tag,
                'slugPlaceholder' => 'contoh-tag',
            ])

            <div class="admin-table-actions">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="{{ route('admin.tags.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
@endsection
