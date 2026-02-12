<?php

namespace App\Models\RdPlan;

use Illuminate\Database\Eloquent\Model;

class RdPlan extends Model
{
    protected $table = 'rdplan';
    protected $primaryKey = 'rdplan_id';
    public $timestamps = false;

    protected $fillable = [
        'proposal_code',
        'public_title',
        'pillars_id',
        'BigTicketUID',
        'thematic_area_id',
        'thematic_focus_id',
        'subthematic_focus_id',
        'specific_focus_id',
        'implementing_agency',
        'ia_classification',
        'project_description',
        'budget',
        'fund_source',
        'targets',
        'date_created',
        'user_id',
    ];
}
