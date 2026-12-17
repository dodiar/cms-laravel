@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        Periksa kembali isian formulir di bawah ini.
    </div>
@endif

<div class="form-grid">
    <div class="form-grid form-grid-2">
        <div class="form-group">
            <label for="name" class="form-label">Nama</label>
            <input
                id="name"
                type="text"
                name="name"
                value="{{ old('name', $managedUser->name) }}"
                class="form-control"
                required
            >
            @error('name')
                <div class="form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="email" class="form-label">Email</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email', $managedUser->email) }}"
                class="form-control"
                required
            >
            @error('email')
                <div class="form-error">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="form-grid form-grid-2">
        <div class="form-group">
            <label for="role" class="form-label">Role</label>
            <select id="role" name="role" class="form-control" required>
                @foreach ($roles as $roleOption)
                    <option
                        value="{{ $roleOption->value }}"
                        {{ old('role', $managedUser->role?->value) === $roleOption->value ? 'selected' : '' }}
                    >
                        {{ ucfirst($roleOption->value) }}
                    </option>
                @endforeach
            </select>
            @error('role')
                <div class="form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="is_active" class="form-label">Status Akun</label>
            @php
                $activeValue = (string) old('is_active', $managedUser->isActive() ? '1' : '0');
            @endphp
            <select id="is_active" name="is_active" class="form-control" required>
                <option value="1" {{ $activeValue === '1' ? 'selected' : '' }}>Aktif</option>
                <option value="0" {{ $activeValue === '0' ? 'selected' : '' }}>Nonaktif</option>
            </select>
            @error('is_active')
                <div class="form-error">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="form-grid form-grid-2">
        <div class="form-group">
            <label for="password" class="form-label">
                {{ $managedUser->exists ? 'Password Baru (kosongkan jika tidak diubah)' : 'Password Awal' }}
            </label>
            <input
                id="password"
                type="password"
                name="password"
                class="form-control"
                autocomplete="new-password"
                {{ $managedUser->exists ? '' : 'required' }}
            >
            @error('password')
                <div class="form-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
            <input
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                class="form-control"
                autocomplete="new-password"
                {{ $managedUser->exists ? '' : 'required' }}
            >
        </div>
    </div>
</div>
