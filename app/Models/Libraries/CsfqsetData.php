<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;

class CsfqsetData extends Model
{
    //
    protected $table = 'utxvj_pm_submission_csfqset_data';
    protected $primaryKey = 'csfqset_id';
    public $timestamps = false;

    protected $fillable = [
        'csf_title',
        'csf_subtitle', 
        'feedback_note', 
        'banner_logo', 
        'program_project_name', 
        'privacy_header', 
        'terms_agreement', 
        'closing_message', 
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
        return $this->hasMany(CsfqsetItems::class, 'csfqset_id', 'csfqset_id');
    }
}
