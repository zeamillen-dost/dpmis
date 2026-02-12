<?php

namespace App\Models\RdPlan;

use Illuminate\Database\Eloquent\Model;

class RdPlanThematicFocus extends Model
{
    protected $table = 'rdplan_thematic_focuses';
    protected $primaryKey = 'thematic_focus_id';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;
}

