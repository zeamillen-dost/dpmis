<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;

class STActivityClassifications extends Model
{
    protected $table = 'utxvj_pm_s_and_t_activity_classifications';
    protected $primaryKey = 's_and_t_activity_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'description',
        'enabled',
    ];
}
