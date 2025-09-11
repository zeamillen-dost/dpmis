<?php

namespace App\Http\Controllers;

use App\Models\Libraries\Seniors;
use Illuminate\Http\Request;

class SeniorsController extends Controller
{
    /**
     * Get list of active Project Proposal Staff with officer info.
     */
    public function getProjectProposalStaff()
    {
        $projectProposalStaff = Seniors::with('officer')
            ->whereNotNull('officer_id')
            ->where('officer_id', '>', 0)
            ->get()
            ->map(function ($staff) {
                return [
                    'senior_id'      => $staff->senior_id,
                    'title'          => $staff->officer->last_name . ', ' . $staff->officer->first_name,
                    'officer_title'  => $staff->title, // e.g., PPS1, PPS2
                ];
            });

        return response()->json([
            'staff' => $projectProposalStaff,
        ]);
    }
}
