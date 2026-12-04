@extends('admin.main')

@section('title', isset($userToEdit) ? 'Edit Akun' : 'Buat Akun')

@section('styles')
    <link rel="stylesheet" href="{{ asset('tambahbarang.css') }}">
@endsection

@section('content')
    <section class="form-card">
        <h2>{{ isset($userToEdit) ? 'Edit Akun' : 'Buat Akun' }}</h2>

        <form action="{{ isset($userToEdit) ? route('admin.buatakun.update', $userToEdit) : route('admin.buatakun.store') }}" method="post">
            @csrf
            @if (isset($userToEdit))
                @method('PUT')
            @endif

            <div class="field">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    maxlength="50"
                    value="{{ old('username', $userToEdit->username ?? '') }}"
                    autocomplete="username"
                    required
                >
                @error('username')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="password">Password</label>
                @if (isset($userToEdit))
                    <p>Kosongkan jika tidak ingin mengubah password.</p>
                @endif
                <input
                    type="password"
                    id="password"
                    name="password"
                    maxlength="255"
                    autocomplete="new-password"
                    @required(! isset($userToEdit))
                >
                @error('password')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="role">Role</label>
                <select id="role" name="role" required>
                    <option value="" disabled @selected(old('role', $roleAkun ?? '') === '')>Pilih Role</option>
                    <option value="admin" @selected(old('role', $roleAkun ?? '') === 'admin')>Admin</option>
                    <option value="user" @selected(old('role', $roleAkun ?? '') === 'user')>Karyawan</option>
                </select>
                @error('role')
                    <p role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-card__actions">
                <button type="submit">{{ isset($userToEdit) ? 'Simpan Perubahan' : 'Buat Akun' }}</button>
                @if (isset($userToEdit))
                    <a href="{{ route('admin.buatakun') }}">Batal</a>
                @endif
            </div>
        </form>
    </section>
    <section class="form-card">
        <h2>Daftar Akun</h2>

        <div class="user-table-wrap">
            <table class="user-table" aria-label="Daftar akun pengguna">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Password</th>
                        <th>Role</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td data-label="Username">{{ $user->username }}</td>
                            <td data-label="Password">{{ $user->plain_text }}</td>
                            <td data-label="Role">{{ $user->role?->nama_role ?? 'Tidak ada role' }}</td>
                            <td data-label="Aksi">
                                <div class="user-table__actions">
                                    <a href="{{ route('admin.buatakun.edit', $user->id) }}">Edit</a>
                                    <form class="form-hapus-akun" action="{{ route('admin.buatakun.destroy', $user->id) }}" method="post">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection

@section('scripts')
    <script>
        @if (session('success'))
            Swal.fire({
                title: 'Berhasil',
                text: @js(session('success')),
                icon: 'success',
                confirmButtonText: 'OK',
            });
        @endif

        const formAkunSedangDikonfirmasi = new WeakSet();
        const formAkunSudahDikonfirmasi = new WeakSet();

        document.querySelectorAll('.form-hapus-akun').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                if (formAkunSudahDikonfirmasi.has(form)) {
                    formAkunSudahDikonfirmasi.delete(form);
                    return;
                }

                event.preventDefault();

                if (formAkunSedangDikonfirmasi.has(form)) {
                    return;
                }

                formAkunSedangDikonfirmasi.add(form);
                const hasilKonfirmasi = await Swal.fire({
                    title: 'Hapus akun?',
                    text: 'Apakah Anda yakin ingin menghapus akun ini?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#b42318',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Ya, hapus',
                    cancelButtonText: 'Batal',
                });
                formAkunSedangDikonfirmasi.delete(form);

                if (hasilKonfirmasi.isConfirmed) {
                    formAkunSudahDikonfirmasi.add(form);
                    form.requestSubmit();
                }
            });
        });
    </script>
@endsection
