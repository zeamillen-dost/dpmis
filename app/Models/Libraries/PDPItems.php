<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PDPItems extends Model
{
    protected $table = 'utxvj_pm_pdp_items';
    protected $primaryKey = 'pdp_item_id';
    public $timestamps = false;
    
    protected $fillable = [
        'pdp_id',
        'title',
        'description',
        'isMainPDP',
        'enabled',
    ];

    public function pdp(): BelongsTo
    {
        return $this->belongsTo(PDP::class,'pdp_id','pdp_id');
    }
}
