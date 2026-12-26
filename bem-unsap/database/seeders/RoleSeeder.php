<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Seed the two authenticated application roles idempotently.
     */
    public function run(): void
    {
        $roles = [
            [
                'nama_role' => RoleName::ADMIN->value,
                'deskripsi' => 'Admin BEM UNSAP pengelola konten portal, akun Ormawa, template ruangan, dan validasi E-Surat.',
            ],
            [
                'nama_role' => RoleName::ORMAWA->value,
                'deskripsi' => 'Pengurus Organisasi Mahasiswa (Ormawa) untuk pengajuan, revisi, dan pemantauan E-Surat.',
            ],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(
                ['nama_role' => $role['nama_role']],
                ['deskripsi' => $role['deskripsi']]
            );
        }
    }
}
