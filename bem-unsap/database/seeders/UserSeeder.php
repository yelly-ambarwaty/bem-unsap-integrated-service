<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    /**
     * Seed one Admin BEM account and two separate synthetic Ormawa accounts
     * strictly from local environment-provided credentials without overwriting
     * existing passwords on repeated runs.
     */
    public function run(): void
    {
        if (! app()->isLocal()) {
            throw new RuntimeException('Synthetic account seeding is restricted to the local environment (APP_ENV=local).');
        }

        $seedConfig = config('bem_seed', []);

        $accountsSpec = [
            'admin' => [
                'role' => RoleName::ADMIN->value,
                'email_env' => 'BEM_SEED_ADMIN_EMAIL',
                'pass_env' => 'BEM_SEED_ADMIN_PASSWORD',
                'default_name' => 'Admin Sekretariat BEM',
                'requires_org' => false,
            ],
            'ormawa_1' => [
                'role' => RoleName::ORMAWA->value,
                'email_env' => 'BEM_SEED_ORMAWA_1_EMAIL',
                'pass_env' => 'BEM_SEED_ORMAWA_1_PASSWORD',
                'default_name' => 'Pengurus Ormawa Sistem Informasi',
                'requires_org' => true,
            ],
            'ormawa_2' => [
                'role' => RoleName::ORMAWA->value,
                'email_env' => 'BEM_SEED_ORMAWA_2_EMAIL',
                'pass_env' => 'BEM_SEED_ORMAWA_2_PASSWORD',
                'default_name' => 'Pengurus Ormawa Seni & Musik',
                'requires_org' => true,
            ],
        ];

        $missingKeys = [];
        $validated = [];
        $seenEmails = [];
        $seenOrgs = [];

        foreach ($accountsSpec as $key => $spec) {
            $entry = is_array($seedConfig[$key] ?? null) ? $seedConfig[$key] : [];
            $email = strtolower(trim((string) ($entry['email'] ?? '')));
            $password = (string) ($entry['password'] ?? '');
            $name = trim((string) ($entry['nama_lengkap'] ?? $spec['default_name']));
            $org = $spec['requires_org']
                ? trim((string) ($entry['asal_organisasi'] ?? ''))
                : null;

            if ($email === '') {
                $missingKeys[] = $spec['email_env'];
            }
            if ($password === '') {
                $missingKeys[] = $spec['pass_env'];
            }

            if ($email !== '') {
                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new RuntimeException("Invalid email format configured for {$spec['email_env']}.");
                }
                if (isset($seenEmails[$email])) {
                    throw new RuntimeException("Duplicate seed email configured for {$spec['email_env']}.");
                }
                $seenEmails[$email] = true;
            }

            if ($password !== '' && strlen($password) < 8) {
                throw new RuntimeException("Password in {$spec['pass_env']} must be at least 8 characters.");
            }

            if ($spec['requires_org']) {
                if ($org === '') {
                    throw new RuntimeException("Organization name is required for seeded Ormawa account ({$key}).");
                }
                $orgNormalized = strtolower($org);
                if (isset($seenOrgs[$orgNormalized])) {
                    throw new RuntimeException("Distinct organization names are required for seeded Ormawa accounts.");
                }
                $seenOrgs[$orgNormalized] = true;
            }

            $validated[$key] = [
                'role' => $spec['role'],
                'email' => $email,
                'password' => $password,
                'nama_lengkap' => $name !== '' ? $name : $spec['default_name'],
                'asal_organisasi' => $org,
            ];
        }

        if ($missingKeys !== []) {
            throw new RuntimeException(
                'Missing local seed credentials in .env: ' . implode(', ', $missingKeys)
            );
        }

        $rolesByName = Role::query()
            ->whereIn('nama_role', [RoleName::ADMIN->value, RoleName::ORMAWA->value])
            ->pluck('id_role', 'nama_role');

        foreach ($validated as $account) {
            $roleId = $rolesByName->get($account['role']);
            if (! $roleId) {
                throw new RuntimeException("Required role '{$account['role']}' must be seeded before UserSeeder.");
            }

            $existing = User::query()->where('email', $account['email'])->first();

            if ($existing !== null) {
                continue;
            }

            User::query()->create([
                'id_role' => $roleId,
                'nama_lengkap' => $account['nama_lengkap'],
                'asal_organisasi' => $account['asal_organisasi'],
                'email' => $account['email'],
                'password' => Hash::make($account['password']),
                'is_active' => true,
            ]);
        }
    }
}
