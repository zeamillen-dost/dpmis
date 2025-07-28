<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HNRDA extends Model
{
    //
    
    protected $table = 'utxvj_pm_hnrda';
    protected $primaryKey = 'hnrda_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'description',
        'enabled',
    ];

    public function items(): HasMany
    {
        return $this->hasmany(HNRDAItems::class,'hnrda_id','hnrda_id');
    }
}
