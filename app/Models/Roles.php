<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Roles extends Model
{
    //
    protected $table = 'utxvj_pm_roles';
    protected $primaryKey = 'role_id';

    public function users()
    {
        return $this->belongsToMany(User::class, 'utxvj_pm_user_roles', 'role_id', 'user_id');
    }
}
