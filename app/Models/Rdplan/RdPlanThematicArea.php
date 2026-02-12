<?php

namespace App\Models\RdPlan;

use Illuminate\Database\Eloquent\Model;

class RdPlanThematicArea extends Model
{
    protected $table = 'rdplan_thematic_areas';
    protected $primaryKey = 'thematic_area_id';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;
}
