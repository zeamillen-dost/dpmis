<?php

namespace App\Models;

use App\Models\Libraries\Agencies;
use App\Models\Libraries\PMpriorityAreas;
use Illuminate\Database\Eloquent\Model;

class UserData extends Model
{
    protected $table = 'utxvj_pm_user_data';
    protected $primaryKey = 'user_id';
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'dost_researcher_id',
        'first_name',
        'middle_name',
        'last_name',
        'suffix_name',
        'gender',
        'landline',
        'mobile',
        'title_id',
        'expertise',
        'institution_id',
        'institution_other',
        'address',
        'designation',
        'employment_status',
        'area_assignment_ids',
        'image',
        'nrcp_member',
    ];

    protected $appends = [];
    protected $hidden = ['areaAssignments'];

    public function title()
    {
        return $this->belongsTo(Titles::class, 'title_id', 'title_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function institution()
    {
        return $this->belongsTo(Agencies::class, 'institution_id', 'agency_id');
    }

    // Safely resolve area assignments from stored string
    public function getAreaAssignmentsAttribute()
    {
        $raw = $this->area_assignment_ids;

        if (empty($raw)) {
            return collect();
        }

        if ($this->isJson($raw)) {
            $ids = json_decode($raw, true);
        } else {
            $clean = str_replace('"', '', $raw);
            $ids = array_filter(explode(',', $clean));
        }

        $ids = collect($ids)
            ->map(fn($id) => (int) trim($id))
            ->filter()
            ->values()
            ->toArray();

        return PMpriorityAreas::whereIn('pa_id', $ids)->get();
    }

    protected function isJson($string): bool
    {
        if (!is_string($string)) return false;
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }
}
