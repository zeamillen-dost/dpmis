<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;

class ProponentRoles extends Model
{
    protected $table = 'utxvj_pm_proponent_roles';
    protected $primaryKey = 'role_id';
    public $timestamps = false;
    protected $fillable = ['title']; 
}
