<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;

class MonitoringStatus extends Model
{
    //
    protected $table = 'utxvj_pm_monitoring_statuses_lib';
    protected $primaryKey = 'pms_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'description',
        'enabled',
    ];
}
