<?php

namespace App\Models\RdPlan;

use Illuminate\Database\Eloquent\Model;

class RdPlanSpecificFocus extends Model
{
    protected $table = 'rdplan_specific_focus';
    protected $primaryKey = 'specfic_focus_id';
    public $timestamps = false;
}
