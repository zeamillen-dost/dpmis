<?php

namespace App\Http\Controllers;
use App\Models\Transitions;
use App\Models\Submissions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActionController extends Controller
{
    public function getStatusForm(Request $request)
    {
        $statusId = $request->query('status_id');

        if (!$statusId) {
            return response()->json(['html' => '<p>No status selected.</p>']);
        }

        // --- Example query, similar to your Joomla model ---
        $fields = DB::table('utxvj_z_ajtechs_transitions as t')
            ->leftJoin('utxvj_pm_statuses as s', 's.status_id', '=', 't.outgoing_status_id')
            ->leftJoin('utxvj_z_ajtechs_forms as form', 'form.form_id', '=', 't.form_id')
            ->leftJoin('utxvj_z_ajtechs_form_fields as ff', 'ff.form_id', '=', 'form.form_id')
            ->leftJoin('utxvj_z_ajtechs_fields as f', 'f.field_id', '=', 'ff.field_id')
            ->select([
                'f.label',
                'f.description',
                'f.name',
                'f.fieldtype_id',
                'f.required',
                'form.title as form_title'
            ])
            ->where('t.outgoing_status_id', $statusId)
            ->get();

        if ($fields->isEmpty()) {
            return response()->json(['html' => '<p>No fields found for this status.</p>']);
        }

        // --- Build HTML output (like retrieveStatusForm did) ---
        $html = '';
        foreach ($fields as $field) {
            $isRequired = $field->required ? 'required' : '';
            $input = "<input type='text' name='{$field->name}' class='form-control border rounded px-2 py-1 w-full' $isRequired />";
            $html .= "
                <div class='mb-3'>
                    <label class='block text-sm font-medium text-gray-700 mb-1'>
                        {$field->label}
                    </label>
                    {$input}
                </div>";
        }

        return response()->json(['html' => $html]);
    }

    public function availableActions($submission_id)
    {
        // 1️⃣ Get current status of this submission
        $submission = Submissions::findOrFail($submission_id);
        $currentStatus = $submission->current_status;

        // 2️⃣ Fetch all transitions where outgoing_status_id = current_status
        $actions = DB::table('utxvj_z_ajtechs_transitions as t')
            ->leftJoin('utxvj_pm_statuses as from_status', 'from_status.status_id', '=', 't.outgoing_status_id')
            ->leftJoin('utxvj_pm_statuses as to_status', 'to_status.status_id', '=', 't.connected_status_id') // ✅ FIXED HERE
            ->select([
                't.transition_id',
                't.title',
                't.description',
                't.role_id',
                't.workflow_id',
                't.form_id',
                't.enabled',
                'from_status.title as from_name',
                'to_status.title as to_name'
            ])
            ->where('t.outgoing_status_id', $currentStatus)
            ->where('t.enabled', 1)
            ->get();

        return response()->json($actions);
    }

}


