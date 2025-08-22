<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasOne};
use App\Models\Libraries\Agencies;

class SubmissionLibItems extends Model
{
    //
    protected $table = 'utxvj_pm_submission_lib_items';
    protected $primaryKey = 'lib_item_id';
    
    public $timestamps = true;

        protected $fillable = [
            'item',                 // 1=PS; 2=MOOE; 3=CO
            'cost_type',            // 0=direct;1=indirect
            'ps_type',              // 0=Salary;1=Honoraria
            'ps_quantity',
            'ps_num_duration',
            'ps_item_id',
            'percent_devoted',
            'responsibilities',
            'mooe_id',
            'mooe_subcat_id',
            'mooe_item_id',
            'mooe_specification',
            'co_description',
            'co_quantity',
            'co_amount',
            'amount',
            'agency_id',
            'counterpart_agency_id',
            'counterpart_dost',
            'lib_id',
        ];

        protected $casts = [
            'item' => 'int',
            'cost_type' => 'int',
            'ps_type' => 'int',
            'ps_quantity' => 'int',
            'ps_num_duration' => 'int',
            'ps_item_id' => 'int',
            'percent_devoted' => 'float',
            'co_quantity' => 'int',
            'co_amount' => 'float',
            'amount' => 'float',
            'agency_id' => 'int',
            'counterpart_agency_id' => 'int',
            'counterpart_dost' => 'int',
            'lib_id' => 'int',
        ];

        public function lib(): BelongsTo
        {
            return $this->belongsTo(SubmissionLib::class, 'lib_id', 'lib_id');
        }

        public function counterpartAgency(): BelongsTo
        {
            return $this->belongsTo(Agencies::class, 'counterpart_agency_id', 'agency_id');
        }

        public function counterpartDost(): BelongsTo
        {
            return $this->belongsTo(Agencies::class, 'counterpart_dost', 'agency_id');
        }
    }


