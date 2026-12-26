<?php

namespace Database\Factories;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $ormawaRoleId = Role::query()
            ->where('nama_role', RoleName::ORMAWA->value)
            ->value('id_role');

        return [
            'id_role' => $ormawaRoleId ?? Role::query()->create([
                'nama_role' => RoleName::ORMAWA->value,
                'deskripsi' => 'Pengurus Organisasi Mahasiswa (Ormawa)',
            ])->id_role,
            'nama_lengkap' => fake()->name(),
            'asal_organisasi' => 'Ormawa ' . fake()->unique()->words(2, true),
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make(Str::random(16)),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the user account is deactivated.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
