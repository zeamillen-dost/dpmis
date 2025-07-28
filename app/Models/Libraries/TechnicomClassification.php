<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;

class TechnicomClassification extends Model
{
    protected $table = 'utxvj_pm_classification_technicom';
    protected $primaryKey = 'cl_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'enabled ',
    ];
}
