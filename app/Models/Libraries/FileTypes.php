<?php

namespace App\Models\Libraries;

use Illuminate\Database\Eloquent\Model;

class FileTypes extends Model
{
    protected $table = 'utxvj_pm_filetypes';
    protected $primaryKey = 'filetype_id';
    public $timestamps = false;

    protected $fillable = [
        'title',
    ];
}
