<?php

namespace App\Models\RdPlan;

use Illuminate\Database\Eloquent\Model;

class RdPlanProjectClassification extends Model
{
    protected $table = 'rdplan_spu_pms_lu_project_classifications';
    public $timestamps = false;

    protected $appends = ['name'];

    public function getNameAttribute()
    {
        return $this->classification;
    }
}
