<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use App\Models\CallProposals;

class AgencyClassification extends Model
{
    protected $table = 'utxvj_pm_dost_agencies_class';
    protected $primaryKey = 'dost_class_id';

    public $timestamps = false;
    protected $fillable = [
        'title',
    ];
    
    public function agencies(): HasMany
    {
        return $this->hasMany(Agencies::class, 'dost_class_id', 'dost_class_id');
    }
}
