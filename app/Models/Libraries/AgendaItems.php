<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgendaItems extends Model
{
    protected $table = 'utxvj_pm_dost_agenda_item';
    protected $primaryKey = 'dost_agenda_item_id';

    public $timestamps = false;
    protected $fillable = [
        'dost_agenda_id',
        'title',
        'description', 
        'enabled', 
    ];

    public function agenda(): BelongsTo
    {
        return $this->belongsTo(Agenda::class, 'dost_agenda_id', 'dost_agenda_id');
    }
}
