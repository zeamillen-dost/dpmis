<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Logs extends Model
{
    //
    protected $table = 'utxvj_pm_logs';
    protected $primaryKey = 'log_id';

    protected $fillable = [
        'user_id',
        'ip_address',
        'submission_id',
        'date_created',
        'type',
        'table',
        'query',
        'description',
        'created_at',
        'updated_at',
    ];
        
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }
}
