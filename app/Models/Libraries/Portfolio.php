<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;

class Portfolio extends Model
{
    //
    protected $table = 'utxvj_pm_portfolio';
    protected $primaryKey = 'portfolio_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'enabled',
    ];
}
