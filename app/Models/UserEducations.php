<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserEducations extends Model
{
    //
    protected $table = 'utxvj_pm_user_data_educations';
    protected $primaryKey = 'usr_edu_id';
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'level',
        'school',
        'degree',
        'year_graduated',
        'awards',
    ];

    
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
