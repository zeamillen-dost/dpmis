<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;

class SADFields extends Model
{
    protected $table = 'utxvj_pm_s_and_t_fields';
    protected $primaryKey = 's_and_t_field_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'description',
        'enabled',
    ];
}
