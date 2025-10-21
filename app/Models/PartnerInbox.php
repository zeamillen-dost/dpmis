<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartnerInbox extends Model {
    protected $table = 'partner_inbox';
    protected $fillable = ['endpoint','auth_header','submission_id','payload'];
    protected $casts = ['payload' => 'array'];
}
