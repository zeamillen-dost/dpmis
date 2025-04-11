<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserData extends Model
{
    //
    protected $table = 'utxvj_pm_user_data';
    protected $primaryKey = 'user_id';

    public function title()
    {
        return $this->belongsTo(Titles::class, 'title_id','title_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

}
