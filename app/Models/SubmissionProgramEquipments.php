<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionProgramEquipments extends Model
{
    //
    protected $table = 'utxvj_pm_submission_program_equipments';
    protected $primaryKey = 'equipment_id';
    
    protected $fillable = [
        'submission_id',
        'equipment_name',
        'num_existing_equipment',
        'num_existing_equipment_collaborating',
        'num_to_purchased',
        'justification',
    ];
    
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submissions::class, 'submission_id', 'submission_id');
    }
}
