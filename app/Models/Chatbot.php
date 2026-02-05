<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chatbot extends Model
{
    protected $table = 'knowledge_base';

    protected $fillable = [
        'question',
        'answer',
        'keywords',
        'is_active',
    ];
}
