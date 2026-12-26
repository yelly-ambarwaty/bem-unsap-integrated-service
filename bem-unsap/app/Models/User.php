<?php

namespace App\Models;

use App\Enums\RoleName;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The table associated with the model.
     */
    protected $table = 'users';

    /**
     * The primary key for the model.
     */
    protected $primaryKey = 'id_user';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_role',
        'nama_lengkap',
        'asal_organisasi',
        'email',
        'password',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_role' => 'integer',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /**
     * Role assigned to this user.
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'id_role', 'id_role');
    }

    /**
     * Portal profile, news, or agenda items authored by this user.
     */
    public function profilBem(): HasMany
    {
        return $this->hasMany(ProfilBem::class, 'id_user', 'id_user');
    }

    /**
     * Letters submitted by this organization user.
     */
    public function suratOrmawa(): HasMany
    {
        return $this->hasMany(SuratOrmawa::class, 'id_user', 'id_user');
    }

    /**
     * Room guidelines/templates managed by this user.
     */
    public function informasiRuangan(): HasMany
    {
        return $this->hasMany(InformasiRuangan::class, 'id_user', 'id_user');
    }

    /**
     * Letters approved by this Admin BEM user.
     */
    public function approvedSurat(): HasMany
    {
        return $this->hasMany(SuratOrmawa::class, 'approved_by', 'id_user');
    }

    /**
     * Tracking log actions performed by this user.
     */
    public function trackingActions(): HasMany
    {
        return $this->hasMany(TrackingSurat::class, 'id_aktor', 'id_user');
    }

    /**
     * Tracking events marked as read by this user via composite pivot (id_user, id_tracking).
     */
    public function readNotifications(): BelongsToMany
    {
        return $this->belongsToMany(
            TrackingSurat::class,
            'notification_reads',
            'id_user',
            'id_tracking',
            'id_user',
            'id_tracking'
        )->withPivot('read_at');
    }

    /**
     * Check whether the user holds the given canonical role.
     */
    public function hasRole(RoleName|string $role): bool
    {
        $expected = $role instanceof RoleName ? $role->value : $role;

        return $this->role?->nama_role === $expected;
    }
}
