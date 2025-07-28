<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MOOESubcategories extends Model
{
    protected $table = 'utxvj_pm_mooe_subcategories';
    protected $primaryKey = 'mooe_subcat_id';
    public $timestamps = false;
    
    protected $fillable = [
        'mooe_id',
        'title',
        'enabled',
    ];

    public function mooe(): BelongsTo
    {
        return $this->belongsTo(MOOE::class,'mooe_id','mooe_id');
    }

    public function items(): HasMany
    {
        return $this->hasmany(MOOEItems::class,'mooe_subcat_id','mooe_subcat_id');
    }
}
