<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PersonalService extends Model
{
    protected $table = 'utxvj_pm_personal_services';
    protected $primaryKey = 'ps_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'ps_type',
        'enabled',
    ];

    public function items(): HasMany
    {
        return $this->hasmany(PersonalServiceItems::class,'ps_id','ps_id');
    }
}
