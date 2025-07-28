<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GAD extends Model
{
    protected $table = 'utxvj_pm_gad';
    protected $primaryKey = 'gad_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'description',
        'enabled',
    ];
    
    public function items(): HasMany
    {
        return $this->hasMany(GADItems::class, 'gad_id', 'gad_id');
    }
}
