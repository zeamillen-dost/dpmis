<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConceptFile extends Model
{
    protected $table = 'utxvj_pm_submissions_concept_files';
    protected $primaryKey = 'concept_file_id';
    public $timestamps = false;

    protected $fillable = [
        'submission_id',
        'title',
        'type',
        'size',
        'title_orig',
        'upload_type',
        'date_uploaded',
    ];
}
