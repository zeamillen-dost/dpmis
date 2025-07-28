<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MOOE extends Model
{
    protected $table = 'utxvj_pm_mooe';
    protected $primaryKey = 'mooe_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'enabled',
    ];

    
    public function items(): HasMany
    {
        return $this->hasmany(MOOEItems::class,'mooe_id','mooe_id');
    }

    
    public function subcategories(): HasMany
    {
        return $this->hasmany(MOOESubcategories::class,'mooe_id','mooe_id');
    }
}
