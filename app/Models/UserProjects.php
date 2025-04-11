<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserProjects extends Model
{
    //
    protected $table = 'utxvj_pm_user_data_projects';
    protected $primaryKey = 'usr_project_id';
    
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
