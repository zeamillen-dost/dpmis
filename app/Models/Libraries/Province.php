<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Province extends Model
{
    //
    protected $table = 'utxvj_pm_provinces';
    protected $primaryKey = 'province_id';
    
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'province_id', 'province_id');
    }
}
