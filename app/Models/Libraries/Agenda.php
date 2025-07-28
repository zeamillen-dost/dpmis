<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agenda extends Model
{
    protected $table = 'utxvj_pm_dost_agenda';
    protected $primaryKey = 'dost_agenda_id';

    public $timestamps = false;
    protected $fillable = [
        'title',
        'description', 
        'enabled', 
    ];


        
    public function items(): HasMany
    {
        return $this->hasMany(AgendaItems::class, 'dost_agenda_id', 'dost_agenda_id');
    }
}
