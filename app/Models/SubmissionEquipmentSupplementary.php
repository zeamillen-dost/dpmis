<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubmissionEquipmentSupplementary extends Model
{
    protected $table = 'utxvj_pm_submission_equipment_supplementaries';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'submission_id','supplementary_id','lib_id','implementing_agency',
        'filename','size','filetype','status_id','remarks',
        'user_id','date_uploaded','datemodified'
    ];
}
