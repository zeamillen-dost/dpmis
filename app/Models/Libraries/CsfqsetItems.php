<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CsfqsetItems extends Model
{
    //
    protected $table = 'utxvj_pm_submission_csfqset_items';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'csfqset_id',
        'csfq_id', 
    ];

    
    public function csfqsetData(): BelongsTo
    {
        return $this->belongsTo(CsfqsetData::class, 'csfqset_id', 'csfqset_id');
    }

    
    public function csfqsetQuestions(): BelongsTo
    {
        return $this->belongsTo(CsfqsetQuestions::class, 'csfq_id', 'csfq_id');
    }
}
