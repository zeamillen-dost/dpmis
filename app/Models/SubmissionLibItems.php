<?php

namespace App\Models;


use App\Models\Libraries\MOOE;
use App\Models\Libraries\MOOEItems;
use App\Models\Libraries\MOOESubcategories;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasOne};
use App\Models\Libraries\Agencies;
use App\Models\Libraries\PersonalService;
use App\Models\Libraries\PersonalServiceItems;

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

        public function psItem(): BelongsTo
        {
            return $this->belongsTo(PersonalServiceItems::class, 'ps_item_id', 'ps_item_id');
        }

        public function psService()
        {
            // Through the ps_item relation above
            return $this->hasOneThrough(
                PersonalService::class,       // final model
                PersonalServiceItems::class,   // intermediate model
                'ps_item_id',  // FK on items
                'ps_id',       // FK on services
                'ps_item_id',  // local key on lib_items
                'ps_id'        // local key on items
            );
        }

        // MOOE Main Category
        public function mooe(): BelongsTo
        {
            return $this->belongsTo(MOOE::class, 'mooe_id', 'mooe_id');
        }

        // MOOE Subcategory
        public function mooeSubcat(): BelongsTo
        {
            return $this->belongsTo(MOOESubcategories::class, 'mooe_subcat_id', 'mooe_subcat_id');
        }


        // MOOE Item
        public function mooeItem(): BelongsTo
        {
            return $this->belongsTo(MOOEItems::class, 'mooe_item_id', 'mooe_item_id');
        }

    }


