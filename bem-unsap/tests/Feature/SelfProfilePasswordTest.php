<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SelfProfilePasswordTest extends TestCase
{
    use RefreshDatabase;

    private Role $adminRole;

    private Role $ormawaRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = Role::query()->create([
            'nama_role' => RoleName::ADMIN->value,
            'deskripsi' => 'Admin BEM',
        ]);

        $this->ormawaRole = Role::query()->create([
            'nama_role' => RoleName::ORMAWA->value,
            'deskripsi' => 'Pengurus Ormawa',
        ]);
    }

    public function test_ormawa_profile_page_displays_change_password_form_and_updated_security_notice(): void
    {
        $ormawa = $this->createUser($this->ormawaRole, 'OrmawaTest123');

        $response = $this->actingAs($ormawa)->get(route('ormawa.profil.edit'));

        $response->assertOk();
        $response->assertSee('Ganti Kata Sandi');
        $response->assertSee('name="current_password"', false);
        $response->assertSee('name="password"', false);
        $response->assertSee('name="password_confirmation"', false);
        $response->assertSee('action="'.route('ormawa.profil.password').'"', false);
        $response->assertSee('Anda dapat mengganti kata sandi Anda sendiri di sini. Jika lupa password, silakan hubungi Admin BEM untuk di-reset.');
        $response->assertDontSee('kata sandi reset, atau status aktif hanya dapat dilakukan oleh Admin BEM');
    }

    public function test_admin_profile_page_displays_change_password_form(): void
    {
        $admin = $this->createUser($this->adminRole, 'AdminTest123', null);

        $response = $this->actingAs($admin)->get(route('admin.profil.edit'));

        $response->assertOk();
        $response->assertSee('Ganti Kata Sandi');
        $response->assertSee('name="current_password"', false);
        $response->assertSee('name="password"', false);
        $response->assertSee('name="password_confirmation"', false);
        $response->assertSee('action="'.route('admin.profil.password').'"', false);
    }

    public function test_ormawa_can_change_own_password_with_valid_current_password(): void
    {
        $ormawa = $this->createUser($this->ormawaRole, 'OldSecret123');

        $response = $this->actingAs($ormawa)
            ->from(route('ormawa.profil.edit'))
            ->patch(route('ormawa.profil.password'), [
                'current_password' => 'OldSecret123',
                'password' => 'NewSecret456',
                'password_confirmation' => 'NewSecret456',
            ]);

        $response->assertRedirect(route('ormawa.profil.edit'));
        $response->assertSessionHas('status', 'Kata sandi akun berhasil diperbarui.');
        $response->assertSessionHasNoErrors();

        $ormawa->refresh();
        $this->assertTrue(Hash::check('NewSecret456', $ormawa->password));
        $this->assertFalse(Hash::check('OldSecret123', $ormawa->password));

        $this->post(route('logout'));

        $this->post(route('login.store'), [
            'email' => $ormawa->email,
            'password' => 'OldSecret123',
        ])->assertSessionHasErrors('email');

        $this->post(route('login.store'), [
            'email' => $ormawa->email,
            'password' => 'NewSecret456',
        ])->assertRedirect(route('ormawa.dashboard'));
    }

    public function test_admin_can_change_own_password_with_valid_current_password(): void
    {
        $admin = $this->createUser($this->adminRole, 'AdminOldPass123', null);

        $response = $this->actingAs($admin)
            ->from(route('admin.profil.edit'))
            ->patch(route('admin.profil.password'), [
                'current_password' => 'AdminOldPass123',
                'password' => 'AdminNewPass456',
                'password_confirmation' => 'AdminNewPass456',
            ]);

        $response->assertRedirect(route('admin.profil.edit'));
        $response->assertSessionHas('status', 'Kata sandi akun berhasil diperbarui.');
        $response->assertSessionHasNoErrors();

        $admin->refresh();
        $this->assertTrue(Hash::check('AdminNewPass456', $admin->password));
        $this->assertFalse(Hash::check('AdminOldPass123', $admin->password));
    }

    public function test_password_change_fails_when_current_password_is_incorrect(): void
    {
        $ormawa = $this->createUser($this->ormawaRole, 'ActualPass123');

        $response = $this->actingAs($ormawa)
            ->from(route('ormawa.profil.edit'))
            ->patch(route('ormawa.profil.password'), [
                'current_password' => 'WrongPass123',
                'password' => 'NewSecret456',
                'password_confirmation' => 'NewSecret456',
            ]);

        $response->assertRedirect(route('ormawa.profil.edit'));
        $response->assertSessionHasErrors('current_password');

        $ormawa->refresh();
        $this->assertTrue(Hash::check('ActualPass123', $ormawa->password));
    }

    public function test_password_change_fails_when_new_password_is_shorter_than_8_characters(): void
    {
        $ormawa = $this->createUser($this->ormawaRole, 'ActualPass123');

        $response = $this->actingAs($ormawa)
            ->from(route('ormawa.profil.edit'))
            ->patch(route('ormawa.profil.password'), [
                'current_password' => 'ActualPass123',
                'password' => 'short77',
                'password_confirmation' => 'short77',
            ]);

        $response->assertRedirect(route('ormawa.profil.edit'));
        $response->assertSessionHasErrors('password');

        $ormawa->refresh();
        $this->assertTrue(Hash::check('ActualPass123', $ormawa->password));
    }

    public function test_password_change_fails_when_confirmation_does_not_match(): void
    {
        $admin = $this->createUser($this->adminRole, 'AdminPass123', null);

        $response = $this->actingAs($admin)
            ->from(route('admin.profil.edit'))
            ->patch(route('admin.profil.password'), [
                'current_password' => 'AdminPass123',
                'password' => 'NewAdminPass123',
                'password_confirmation' => 'DifferentPass123',
            ]);

        $response->assertRedirect(route('admin.profil.edit'));
        $response->assertSessionHasErrors('password');

        $admin->refresh();
        $this->assertTrue(Hash::check('AdminPass123', $admin->password));
    }

    public function test_cross_role_and_guest_access_to_password_endpoints_are_blocked(): void
    {
        $ormawa = $this->createUser($this->ormawaRole, 'OrmawaPass123');
        $admin = $this->createUser($this->adminRole, 'AdminPass123', null);

        $this->patch(route('ormawa.profil.password'), [])->assertRedirect(route('login'));
        $this->patch(route('admin.profil.password'), [])->assertRedirect(route('login'));

        $this->actingAs($ormawa)
            ->patch(route('admin.profil.password'), [
                'current_password' => 'OrmawaPass123',
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('ormawa.profil.password'), [
                'current_password' => 'AdminPass123',
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ])
            ->assertForbidden();
    }

    public function test_inactive_user_cannot_update_password(): void
    {
        $ormawa = $this->createUser($this->ormawaRole, 'OrmawaPass123', 'HIMA Informatika', false);

        $response = $this->actingAs($ormawa)
            ->patch(route('ormawa.profil.password'), [
                'current_password' => 'OrmawaPass123',
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ]);

        $response->assertRedirect(route('login'));
        $this->assertGuest();

        $ormawa->refresh();
        $this->assertTrue(Hash::check('OrmawaPass123', $ormawa->password));
    }

    private function createUser(
        Role $role,
        string $plainPassword,
        ?string $asalOrganisasi = 'HIMA Informatika',
        bool $isActive = true,
    ): User {
        return User::query()->create([
            'id_role' => $role->id_role,
            'nama_lengkap' => 'Pengurus Test',
            'asal_organisasi' => $asalOrganisasi,
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make($plainPassword),
            'is_active' => $isActive,
        ]);
    }
}
