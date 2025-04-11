<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HNRDAItems extends Model
{
    //
    protected $table = 'utxvj_pm_hnrda_items';
    protected $primaryKey = 'hnrda_item_id';

    
    public function hnrda(): BelongsTo
    {
        return $this->belongsTo(HNRDA::class,'hnrda_id','hnrda_id');
    }
}
