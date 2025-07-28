<?php

namespace App\Models\Libraries;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;

use Illuminate\Database\Eloquent\Model;

class CsfqsetOptions extends Model
{
    //
    protected $table = 'utxvj_pm_submission_csf_options';
    protected $primaryKey = 'csfoption_id';
    public $timestamps = false;

    protected $fillable = [
        'description',
        'rate', 
        'type', 
        'user_id', 
        'datecreated', 
        'datemodified', 
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function csfqsetOptionsItems(): HasMany
    {
        return $this->hasMany(CsfqsetOptionsItems::class, 'csfoption_id', 'id');
    }
}
