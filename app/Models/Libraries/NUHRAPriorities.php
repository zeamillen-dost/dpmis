<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;


class NUHRAPriorities extends Model
{
    protected $table = 'utxvj_pm_nuhra_priorities';
    protected $primaryKey = 'priority_id';
    public $timestamps = false;

    protected $fillable = [
        'classification_id',
        'title',
        'description',
    ];

    
    public function classification(): BelongsTo
    {
        return $this->belongsTo(NUHRAClassifications::class,'classification_id','classification_id');
    }
}
