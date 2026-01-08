<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EquipmentRevisionLog extends Model
{
    protected $table = 'equipment_revision_logs';
    public $timestamps = false;

    protected $fillable = [
        'submission_id','lib_id','implementing_agency','action','description',
        'user_id','jsondata','date_created'
    ];
}
