<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Laravel\Passport\HasApiTokens as PassportHasApiTokens;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Notifications\CustomResetPassword;


class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;
    // use PassportHasApiTokens,HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */

    // public $incrementing = false;
    protected $keyType = 'int';

    protected $fillable = [
        'id',
        'name', 
        'username', 
        'email', 
        'password', 
        'block',
        'user_id',
        'title',
        'first_name',
        'middle_name',
        'last_name',
        'suffix_name',
        'landline',
        'mobile',
        'nrcp_member',
        'image',
        'primary_institution',
        'address',
        'designation',
        'employment_status',
        'area_assignment_ids',
        'expertise',
        'funding_agency_id',
        'registerDate',
        'params'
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
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'registerDate' => 'datetime',
        ];
    }

    public function toArray()
    {
        return array_merge(parent::toArray(), [
            'roles' => $this->roles,
        ]);
    }

    public function hasRole(string|array $roleNames): bool
    {
        if (is_array($roleNames)) {
            return $this->roles->pluck('title')->intersect($roleNames)->isNotEmpty();
        }
    
        return $this->roles->contains('title', $roleNames);
    }

    public function userData()
    {
        return $this->hasOne(UserData::class, 'user_id');
    }

    public function roles()
    {
        return $this->belongsToMany(
            \App\Models\Roles::class,
            'utxvj_pm_user_roles',  // pivot table
            'user_id',              // foreign key on pivot (for User)
            'role_id',              // foreign key on pivot (for Role)
            'id',                   // local key on User
            'role_id'               // local key on Role
        );
    }



    public function userEducations()
    {
        return $this->hasMany(UserEducations::class, 'user_id');
    }

    public function userProjects()
    {
        return $this->hasMany(UserProjects::class, 'user_id');
    }

    public function userRoles()
    {
        return $this->hasMany(UserRoles::class, 'user_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(Logs::class, 'user_id', 'user_id');
    }

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new CustomResetPassword($token));
    }
}
