<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\UserData;

class Seniors extends Model
{
    protected $table = 'utxvj_pm_seniors';
    protected $primaryKey = 'senior_id';
    public $timestamps = false;

    protected $fillable = [
        'title',
        'code',
        'division_ids',
        'officer_id',
    ];

    /**
     * Link to the officer's full user profile.
     */
    public function officer(): BelongsTo
    {
        return $this->belongsTo(UserData::class, 'officer_id', 'user_id');
    }
}
