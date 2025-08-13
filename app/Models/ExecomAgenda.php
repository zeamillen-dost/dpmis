<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ExecomAgenda extends Model
{
    //
    protected $table = 'execom_agendas';
    protected $primaryKey = 'id';
    protected $fillable = ['title', 'slug', 'content', 'enabled'];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($execom) {
            $execom->slug = Str::slug($execom->title);
        });
    }
}
