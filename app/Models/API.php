<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class API extends Model
{
    //
    protected $table = 'utxvj_pm_api';
    protected $primaryKey = 'api_id';
    protected $fillable = [
        'api_id','agency_id','title','uri',
        'endpoint_programs','endpoint_projects','endpoint_lib',
        'endpoint_token','endpoint_file','endpoint_statuses',
        'endpoint_reprogramming','endpoint_cashprogram',
        'endpoint_ors','endpoint_dv','endpoint_lddap',
        'client_id','client_secret','email','email_cc','enabled',
    ];
    public $timestamps = false;
}