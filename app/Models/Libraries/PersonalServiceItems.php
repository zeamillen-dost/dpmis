<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonalServiceItems extends Model
{
    protected $table = 'utxvj_pm_personal_service_items';
    protected $primaryKey = 'ps_item_id';
    public $timestamps = false;
    
    protected $fillable = [
        'ps_id',
        'salary_grade',
        'salary',
        'mode_payment',
        'year_rate',
        'enabled',
    ];

    public function personalService(): BelongsTo
    {
        return $this->belongsTo(PersonalService::class,'ps_id','ps_id');
    }
}
