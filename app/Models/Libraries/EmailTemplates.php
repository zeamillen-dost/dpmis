<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;

class EmailTemplates extends Model
{
    protected $table = 'utxvj_pm_emails';
    protected $primaryKey = 'email_id';
    public $timestamps = false;

    protected $fillable = [
        'email_key',
        'subject', 
        'body', 
        'from_role', 
        'to_role', 
        'cc_roles', 
    ];
}
