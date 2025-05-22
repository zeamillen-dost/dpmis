<?php

namespace App\Models;

use App\Models\Libraries\Agencies;
use App\Models\Libraries\ProponentRoles;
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

    public function proponentRole()
    {
        return $this->belongsTo(ProponentRoles::class, 'proponent_role_id', 'role_id');
    }

    public function fundingAgency()
    {
        return $this->belongsTo(Agencies::class, 'funding_agency_id', 'agency_id');
    }



}
