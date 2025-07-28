<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PDP extends Model
{
    protected $table = 'utxvj_pm_pdp';
    protected $primaryKey = 'pdp_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'description',
        'enabled',
    ];

    public function items(): HasMany
    {
        return $this->hasmany(PDPItems::class,'pdp_id','pdp_id');
    }
}
