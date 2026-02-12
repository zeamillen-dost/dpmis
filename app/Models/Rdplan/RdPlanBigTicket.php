<?php

namespace App\Models\RdPlan;

use Illuminate\Database\Eloquent\Model;

class RdPlanBigTicket extends Model
{
    protected $table = 'rdplan_spu_pms_lu_big_ticket'; // <-- keep your table name here
    protected $primaryKey = 'BigTicketUID';
    public $timestamps = true; // you have created_at/updated_at

    protected $fillable = [
        'name',
        'code',
    ];
}
