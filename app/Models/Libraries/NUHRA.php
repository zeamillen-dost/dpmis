<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NUHRA extends Model
{
    protected $table = 'utxvj_pm_nuhras';
    protected $primaryKey = 'nuhra_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'description',
        'period_from',
        'period_end',
    ];
    
    public function classifications(): HasMany
    {
        return $this->hasmany(NUHRAClassifications::class,'nuhra_id','nuhra_id');
    }
}
