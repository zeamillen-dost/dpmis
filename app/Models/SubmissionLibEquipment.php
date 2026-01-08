<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubmissionLibEquipment extends Model
{
    protected $table = 'utxvj_pm_submission_lib_equipments';
    protected $primaryKey = 'subequip_id';
    public $timestamps = false;

    protected $fillable = [
        'submission_id','lib_id','lib_item_id','implementing_agency','location_equipment',
        'aep_quantity','aep_description','aa_unitcost','aa_totalcost','serial_number',
        'date_acquired','inv_controlno','item_condition',
        'equipment_status','equipment_remarks','user_id','datemodified'
    ];
}
