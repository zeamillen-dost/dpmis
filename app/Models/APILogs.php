<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class APILogs extends Model
{
    //
    protected $table = 'utxvj_pm_api_logs';
    protected $primaryKey = 'api_log_id';
    public $timestamps = false;


    protected $fillable = [
        'api_id',
        'ip_address',
        'submission_id',
        'date_added',
        'status',
        'remarks',
        'created_at',
        'updated_at',
    ];
        
    public function api(): BelongsTo
    {
        return $this->belongsTo(API::class, 'api_id', 'api_id');
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }
}
