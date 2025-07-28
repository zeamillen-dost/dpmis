<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PresidentAgenda extends Model
{
    protected $table = 'utxvj_pm_president_agenda';
    protected $primaryKey = 'president_agenda_id';
    public $timestamps = false;
    
    protected $fillable = [
        'title',
        'description',
        'enabled',
    ];

    public function items(): HasMany
    {
        return $this->hasmany(PresidentAgendaItems::class,'president_agenda_id','president_agenda_id');
    }
}
