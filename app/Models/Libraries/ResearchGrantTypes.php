<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;

class ResearchGrantTypes extends Model
{
    protected $table = 'utxvj_pm_research_grant_types';
    protected $primaryKey = 'research_grant_type_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'code',
        'description',
        'processing_time',
        'enabled',
    ];
}
