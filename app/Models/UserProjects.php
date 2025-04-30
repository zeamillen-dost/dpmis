<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserProjects extends Model
{
    //
    protected $table = 'utxvj_pm_user_data_projects';
    protected $primaryKey = 'usr_project_id';
    public $timestamps = false;
    
    protected $fillable = [
        'user_id',
        'title',
        'start_date',
        'end_date',
        'funding_agency_id',
        'other_funding_agency',
        'proponent_role_id',
        'project_status',
        'reference',
    ];
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
