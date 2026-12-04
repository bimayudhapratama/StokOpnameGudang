<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_membuat_akun_karyawan_tanpa_email(): void
    {
        $admin = $this->createUserWithRole('admin-awal', 'Admin');

        $response = $this->actingAs($admin)->postJson(route('admin.buatakun.store'), [
            'username' => 'staff-gudang-01',
            'password' => 'password-rahasia',
            'role' => 'user',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.username', 'staff-gudang-01')
            ->assertJsonPath('user.role', 'Karyawan');

        $user = User::query()->where('username', 'staff-gudang-01')->firstOrFail();

        $this->assertSame(null, $user->email);
        $this->assertTrue(Hash::check('password-rahasia', $user->password));
        $this->assertSame('Karyawan', $user->role->nama_role);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'username' => 'staff-gudang-01',
            'email' => null,
            'plain_text' => null,
        ]);
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_halaman_buat_akun(): void
    {
        $response = $this->get(route('admin.buatakun'));

        $response->assertRedirect(route('login'));
    }

    public function test_admin_dapat_membuka_halaman_buat_akun(): void
    {
        $admin = $this->createUserWithRole('admin-form', 'Admin');

        $response = $this->actingAs($admin)->get(route('admin.buatakun'));

        $response->assertOk()
            ->assertViewIs('admin.buatakun')
            ->assertSee('tambahbarang.css')
            ->assertSee('<section class="form-card">', false)
            ->assertSee('<div class="user-table-wrap">', false)
            ->assertSee('data-label="Username"', false)
            ->assertSee('data-label="Password"', false)
            ->assertSee('data-label="Role"', false)
            ->assertSee('data-label="Aksi"', false)
            ->assertSee('<form action="'.route('admin.buatakun.store').'" method="post">', false)
            ->assertSee('name="username"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="role"', false)
            ->assertSee('Buat Akun')
            ->assertSee('admin-form')
            ->assertDontSee($admin->password);
    }

    public function test_admin_dapat_membuka_form_edit_akun(): void
    {
        $admin = $this->createUserWithRole('admin-edit-form', 'Admin');
        $user = $this->createUserWithRole('karyawan-edit-form', 'Karyawan');

        $response = $this->actingAs($admin)->get(route('admin.buatakun.edit', $user));

        $response->assertOk()
            ->assertViewIs('admin.buatakun')
            ->assertViewHas('userToEdit', $user)
            ->assertSee('Edit Akun')
            ->assertSee('value="karyawan-edit-form"', false)
            ->assertSee('action="'.route('admin.buatakun.update', $user).'"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('value="user" selected', false);
    }

    public function test_admin_dapat_memperbarui_akun_dan_mempertahankan_password_kosong(): void
    {
        $admin = $this->createUserWithRole('admin-update-akun', 'Admin');
        $user = $this->createUserWithRole('karyawan-update-akun', 'Karyawan');
        $passwordSebelumnya = $user->password;

        $response = $this->actingAs($admin)->put(route('admin.buatakun.update', $user), [
            'username' => 'karyawan-update-akun',
            'password' => '',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('admin.buatakun'))
            ->assertSessionHas('success', 'Akun berhasil diperbarui.');
        $this->assertSame($passwordSebelumnya, $user->fresh()->password);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'karyawan-update-akun',
            'username' => 'karyawan-update-akun',
            'id_role' => Role::query()->where('nama_role', 'Admin')->value('id_role'),
        ]);
    }

    public function test_admin_dapat_menghapus_akun(): void
    {
        $admin = $this->createUserWithRole('admin-hapus-akun', 'Admin');
        $user = $this->createUserWithRole('karyawan-hapus-akun', 'Karyawan');

        $response = $this->actingAs($admin)->delete(route('admin.buatakun.destroy', $user));

        $response->assertRedirect(route('admin.buatakun'))
            ->assertSessionHas('success', 'Akun berhasil dihapus.');
        $this->assertModelMissing($user);
    }

    public function test_pengguna_non_admin_dilarang_membuat_akun(): void
    {
        $user = $this->createUserWithRole('karyawan-01', 'Karyawan');

        $response = $this->actingAs($user)->postJson(route('admin.buatakun.store'), [
            'username' => 'karyawan-baru',
            'password' => 'password-rahasia',
            'role' => 'user',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('users', ['username' => 'karyawan-baru']);
    }

    public function test_admin_dapat_login_dan_logout_dengan_username(): void
    {
        $user = $this->createUserWithRole('admin-login', 'Admin');
        $user->update(['password' => 'password-rahasia']);

        $loginResponse = $this->postJson(route('login.store'), [
            'username' => 'admin-login',
            'password' => 'password-rahasia',
        ]);

        $loginResponse->assertOk()
            ->assertJsonPath('redirect_url', route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $logoutResponse = $this->postJson(route('logout'));

        $logoutResponse->assertOk();
        $this->assertGuest();
    }

    public function test_halaman_login_ditampilkan_dengan_form_yang_mengarah_ke_endpoint_login(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertViewIs('login')
            ->assertSee('login.css')
            ->assertSee('<main class="login-page">', false)
            ->assertSee('<section class="login-card"', false)
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertSee('name="username"', false)
            ->assertSee('name="password"', false)
            ->assertSee('Masuk');
    }

    public function test_login_melalui_form_mengarahkan_admin_ke_dashboard(): void
    {
        $user = $this->createUserWithRole('admin-form-login', 'Admin');
        $user->update(['password' => 'password-rahasia']);

        $response = $this->post(route('login.store'), [
            'username' => 'admin-form-login',
            'password' => 'password-rahasia',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_form_menampilkan_error_kredensial_tidak_valid(): void
    {
        $response = $this->from(route('login'))->post(route('login.store'), [
            'username' => 'akun-tidak-ada',
            'password' => 'password-salah',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'username' => 'Username atau password salah.',
            ]);
        $this->assertGuest();
    }

    public function test_backend_menolak_username_role_dan_password_yang_tidak_valid(): void
    {
        $admin = $this->createUserWithRole('admin-validasi', 'Admin');

        $response = $this->actingAs($admin)->postJson(route('admin.buatakun.store'), [
            'username' => 'nama tidak valid',
            'password' => 'singkat',
            'role' => 'superadmin',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['username', 'password', 'role']);
        $this->assertDatabaseMissing('users', ['username' => 'nama tidak valid']);
    }

    public function test_admin_tidak_dapat_membuat_username_yang_sudah_dipakai(): void
    {
        $admin = $this->createUserWithRole('admin-unik', 'Admin');
        $this->createUserWithRole('username-terpakai', 'Karyawan');

        $response = $this->actingAs($admin)->postJson(route('admin.buatakun.store'), [
            'username' => 'username-terpakai',
            'password' => 'password-rahasia',
            'role' => 'user',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('username');
        $this->assertSame(2, User::query()->count());
    }

    public function test_login_ditolak_jika_password_salah(): void
    {
        $user = $this->createUserWithRole('admin-salah', 'Admin');
        $user->update(['password' => 'password-benar']);

        $response = $this->postJson(route('login.store'), [
            'username' => 'admin-salah',
            'password' => 'password-salah',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('message', 'Username atau password salah.');
        $this->assertGuest();
    }

    public function test_perintah_bootstrap_menolak_membuat_admin_kedua(): void
    {
        $this->createUserWithRole('admin-pertama', 'Admin');

        $this->artisan('users:create-admin')
            ->expectsOutput('Akun Admin sudah tersedia.')
            ->assertExitCode(1);
    }

    public function test_perintah_reset_password_mengubah_password_admin_dan_menyimpan_hash(): void
    {
        $admin = $this->createUserWithRole('admin-reset', 'Admin');

        $this->artisan('users:reset-admin-password', ['username' => 'admin-reset'])
            ->expectsQuestion('Password baru', 'password-baru')
            ->expectsQuestion('Konfirmasi password baru', 'password-baru')
            ->expectsOutput('Password akun Admin berhasil diubah.')
            ->assertExitCode(0);

        $this->assertTrue(Hash::check('password-baru', $admin->fresh()->password));
    }

    public function test_perintah_reset_password_menolak_username_non_admin(): void
    {
        $this->createUserWithRole('karyawan-reset', 'Karyawan');

        $this->artisan('users:reset-admin-password', ['username' => 'karyawan-reset'])
            ->expectsOutput('Akun Admin dengan username tersebut tidak ditemukan.')
            ->assertExitCode(1);
    }

    public function test_perintah_reset_password_menolak_konfirmasi_yang_tidak_cocok(): void
    {
        $admin = $this->createUserWithRole('admin-reset-gagal', 'Admin');
        $passwordLama = $admin->password;

        $this->artisan('users:reset-admin-password', ['username' => 'admin-reset-gagal'])
            ->expectsQuestion('Password baru', 'password-baru')
            ->expectsQuestion('Konfirmasi password baru', 'password-berbeda')
            ->expectsOutput('The password field confirmation does not match.')
            ->assertExitCode(1);

        $this->assertSame($passwordLama, $admin->fresh()->password);
    }

    private function createUserWithRole(string $username, string $namaRole): User
    {
        $role = Role::query()->create(['nama_role' => $namaRole]);

        return User::query()->create([
            'username' => $username,
            'name' => $username,
            'password' => 'password-awal',
            'id_role' => $role->id_role,
        ]);
    }
}
