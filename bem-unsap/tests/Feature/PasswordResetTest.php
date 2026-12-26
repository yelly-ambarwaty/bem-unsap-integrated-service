<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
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

    public function test_login_page_contains_forgot_password_link(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Lupa Kata Sandi?');
        $response->assertSee(route('password.request'), false);
    }

    public function test_forgot_password_screen_can_be_rendered(): void
    {
        $response = $this->get(route('password.request'));

        $response->assertOk();
        $response->assertSee('Lupa Kata Sandi');
        $response->assertSee('name="email"', false);
        $response->assertSee('action="'.route('password.email').'"', false);
    }

    public function test_reset_password_link_can_be_requested_for_existing_user(): void
    {
        Notification::fake();

        $user = $this->createUser($this->ormawaRole, 'OldPass123', 'ormawa.hima@unsap.ac.id');

        $response = $this->from(route('password.request'))
            ->post(route('password.email'), [
                'email' => '  ORMAWA.HIMA@unsap.ac.id ',
            ]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHas('status', 'Kami telah mengirim tautan reset password ke email Anda');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $resetPage = $this->get(route('password.reset', [
                'token' => $notification->token,
                'email' => $user->email,
            ]));

            $resetPage->assertOk();
            $resetPage->assertSee('name="token"', false);
            $resetPage->assertSee('value="'.$notification->token.'"', false);
            $resetPage->assertSee('readonly', false);

            return true;
        });

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'ormawa.hima@unsap.ac.id',
        ]);
    }

    public function test_forgot_password_returns_error_for_unknown_email(): void
    {
        Notification::fake();

        $response = $this->from(route('password.request'))
            ->post(route('password.email'), [
                'email' => 'tidakada@unsap.ac.id',
            ]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHasErrors('email');
        Notification::assertNothingSent();
    }

    public function test_password_can_be_reset_with_valid_token_and_used_to_login(): void
    {
        Notification::fake();

        $user = $this->createUser($this->ormawaRole, 'OldSecret123', 'pengurus@unsap.ac.id');

        $this->post(route('password.email'), ['email' => $user->email]);

        $capturedToken = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$capturedToken): bool {
            $capturedToken = $notification->token;

            return true;
        });

        $this->assertNotNull($capturedToken);

        $response = $this->from(route('password.reset', ['token' => $capturedToken, 'email' => $user->email]))
            ->post(route('password.store'), [
                'token' => $capturedToken,
                'email' => $user->email,
                'password' => 'NewResetPass456',
                'password_confirmation' => 'NewResetPass456',
            ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status', 'Password berhasil diubah, silakan login');
        $response->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertTrue(Hash::check('NewResetPass456', $user->password));
        $this->assertFalse(Hash::check('OldSecret123', $user->password));

        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => $user->email,
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'OldSecret123',
        ])->assertSessionHasErrors('email');

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'NewResetPass456',
        ])->assertRedirect(route('ormawa.dashboard'));
    }

    public function test_password_reset_fails_with_invalid_token_or_invalid_password(): void
    {
        $user = $this->createUser($this->adminRole, 'AdminPass123', 'admin@unsap.ac.id', null);
        $validToken = Password::createToken($user);

        $this->from(route('password.reset', ['token' => 'invalid-token', 'email' => $user->email]))
            ->post(route('password.store'), [
                'token' => 'invalid-token',
                'email' => $user->email,
                'password' => 'NewAdminPass456',
                'password_confirmation' => 'NewAdminPass456',
            ])
            ->assertRedirect(route('password.reset', ['token' => 'invalid-token', 'email' => $user->email]))
            ->assertSessionHasErrors('email');

        $this->from(route('password.reset', ['token' => $validToken, 'email' => $user->email]))
            ->post(route('password.store'), [
                'token' => $validToken,
                'email' => $user->email,
                'password' => 'short',
                'password_confirmation' => 'mismatch',
            ])
            ->assertRedirect(route('password.reset', ['token' => $validToken, 'email' => $user->email]))
            ->assertSessionHasErrors('password');

        $user->refresh();
        $this->assertTrue(Hash::check('AdminPass123', $user->password));
    }

    public function test_authenticated_users_are_redirected_away_from_guest_reset_routes(): void
    {
        $ormawa = $this->createUser($this->ormawaRole, 'Ormawa123', 'ormawa.guest@unsap.ac.id');
        $admin = $this->createUser($this->adminRole, 'Admin123', 'admin.guest@unsap.ac.id', null);

        $this->actingAs($ormawa)
            ->get(route('password.request'))
            ->assertRedirect(route('ormawa.dashboard'));

        $this->actingAs($ormawa)
            ->get(route('password.reset', ['token' => 'sample-token']))
            ->assertRedirect(route('ormawa.dashboard'));

        $this->actingAs($admin)
            ->get(route('password.request'))
            ->assertRedirect(route('admin.dashboard'));
    }

    private function createUser(
        Role $role,
        string $plainPassword,
        string $email,
        ?string $asalOrganisasi = 'HIMA Informatika',
    ): User {
        return User::query()->create([
            'id_role' => $role->id_role,
            'nama_lengkap' => 'Pengurus Test',
            'asal_organisasi' => $asalOrganisasi,
            'email' => $email,
            'password' => Hash::make($plainPassword),
            'is_active' => true,
        ]);
    }
}
