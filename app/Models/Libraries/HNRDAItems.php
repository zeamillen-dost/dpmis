<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\SubmissionData;

class HNRDAItems extends Model
{
    //
    protected $table = 'utxvj_pm_hnrda_items';
    protected $primaryKey = 'hnrda_item_id';
    public $timestamps = false;

    protected $fillable = [
        'hnrda_id',
        'title',
        'description',
        'enabled',
    ];

    public function hnrda(): BelongsTo
    {
        return $this->belongsTo(HNRDA::class,'hnrda_id','hnrda_id');
    }

    public function submissionData(): HasMany
    {
        return $this->hasMany(SubmissionData::class, 'hnrda_item_id', 'hnrda_item_id');
    }
}
