<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserData extends Model
{
    //
    protected $table = 'utxvj_pm_user_data';
    protected $primaryKey = 'user_id';

    public $timestamps = false;
    protected $fillable = [
        'user_id',
        'dost_researcher_id',
        'first_name',
        'middle_name',
        'last_name',
        'suffix_name',
        'gender',
        'landline',
        'mobile',
        'title_id',
        'expertise',
        'institution_id',
        'institution_other',
        'address',
        'designation',
        'employment_status',
        'area_assignment_ids',
        'image',
        'nrcp_member',
    ];

    public function title()
    {
        return $this->belongsTo(Titles::class, 'title_id','title_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

}
