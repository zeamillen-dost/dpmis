<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PresidentAgendaItems extends Model
{
    protected $table = 'utxvj_pm_president_agenda_item';
    protected $primaryKey = 'president_agenda_item_id';
    public $timestamps = false;
    
    protected $fillable = [
        'president_agenda_id',
        'title',
        'description',
        'enabled',
    ];
    
    public function presidentAgenda(): BelongsTo
    {
        return $this->belongsTo(PresidentAgenda::class,'president_agenda_id','president_agenda_id');
    }
}
