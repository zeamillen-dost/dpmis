<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserRoles extends Model
{
    //
    protected $table = 'utxvj_pm_user_roles';
    protected $primaryKey = 'user_role_id';

    public $timestamps = false;
    protected $fillable = [
        'user_id',
        'role_id',
        'division_id', 
        'enabled',
        'notify',
    ];
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function role()
    {
        return $this->belongsTo(Roles::class, 'role_id');
    }
}
