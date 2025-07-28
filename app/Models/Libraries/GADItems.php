<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GADItems extends Model
{
    protected $table = 'utxvj_pm_gad_items';
    protected $primaryKey = 'gad_item_id';
    public $timestamps = false;

    protected $fillable = [
        'gad_id',
        'title',
        'no_score',
        'partly_score',
        'yes_score',
        'enabled',
    ];

    
    public function gad(): BelongsTo
    {
        return $this->belongsTo(GAD::class, 'gad_id', 'gad_id');
    }
}
