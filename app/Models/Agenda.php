<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Agenda extends Model
{

 protected $table = 'agendas';

    protected $fillable = [
        'slug',
        'payload',
        'published',
        'updated_by',
    ];

    protected $casts = [
        'payload'   => 'array',
        'published' => 'boolean',
    ];
}
