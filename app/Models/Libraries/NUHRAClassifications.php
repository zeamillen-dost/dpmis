<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NUHRAClassifications extends Model
{
    protected $table = 'utxvj_pm_nuhra_classifications';
    protected $primaryKey = 'classification_id';
    public $timestamps = false;
    
    protected $fillable = [
        'nuhra_id',
        'title',
        'description',
    ];

    public function nuhra(): BelongsTo
    {
        return $this->belongsTo(NUHRA::class,'nuhra_id','nuhra_id');
    }
    
    public function priorities(): HasMany
    {
        return $this->hasmany(NUHRAPriorities::class,'classification_id','classification_id');
    }
}
