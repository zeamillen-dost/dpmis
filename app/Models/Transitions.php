<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transitions extends Model
{
    protected $table = 'utxvj_z_ajtechs_transitionss';
    protected $primaryKey = 'transition_id';
    public $timestamps = false;
}
