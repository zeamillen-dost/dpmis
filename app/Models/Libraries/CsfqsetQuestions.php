<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;

class CsfqsetQuestions extends Model
{
    //
    protected $table = 'utxvj_pm_submission_csf_questions';
    protected $primaryKey = 'csfq_id';
    public $timestamps = false;

    protected $fillable = [
        'question',
        'comments', 
        'important', 
        'datecreated', 
        'datemodified', 
        'user_id', 
    ];
    
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function csfqsetItems(): HasMany
    {
        return $this->hasMany(CsfqsetItems::class, 'csfq_id', 'csfq_id');
    }
}
