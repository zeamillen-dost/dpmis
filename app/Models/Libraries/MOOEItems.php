<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MOOEItems extends Model
{
    protected $table = 'utxvj_pm_mooe_items';
    protected $primaryKey = 'mooe_item_id';
    public $timestamps = false;
    
    protected $fillable = [
        'mooe_id',
        'title',
        'mooe_subcat_id',
        'uacs_code',
        'enabled',
    ];

    
    public function mooe(): BelongsTo
    {
        return $this->belongsTo(MOOE::class,'mooe_id','mooe_id');
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(MOOESubcategories::class,'mooe_subcat_id','mooe_subcat_id');
    }
}
