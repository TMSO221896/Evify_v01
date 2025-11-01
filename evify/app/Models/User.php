<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'telefono',
        'edad',
        'sexo',
        'biografia',
        'direccion',
        'latitud',
        'longitud',
        'redes_sociales',
        'foto_perfil',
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
     * The attributes that should be cast.
     *
     * @var array<string,string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'two_factor_confirmed_at' => 'datetime',
        'two_factor_enabled' => 'boolean',
        'latitud' => 'float',
        'longitud' => 'float',
    ];

    /**
     * Roles many-to-many relationship.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(\App\Models\Role::class, 'role_user', 'user_id', 'role_id')->withTimestamps();
    }

    /**
     * Perfil proveedor (si existe) relationship.
     */
    public function perfilProveedor(): HasOne
    {
        return $this->hasOne(\App\Models\PerfilesProveedor::class, 'user_id', 'id');
    }

    /**
     * Pending two-factor codes relationship.
     */
    public function twoFactorCodes(): HasMany
    {
        return $this->hasMany(\App\Models\TwoFactorCode::class, 'user_id', 'id');
    }
}
