<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Mpdf\Mpdf;

class BudgetAllocationController extends Controller
{
    /** 
     * GET available project years (LIB per year)
     */
    public function projectYearsBudget(Request $request)
    {
        $submissionId = $request->submission_id;

        $projectYears = DB::table('utxvj_pm_submission_lib')
            ->select('lib_id')
            ->where('submission_id', $submissionId)
            ->get();

        $options = '';
        foreach ($projectYears as $i => $year) {
            $options .= '<option value="' . $year->lib_id . '">Project Year ' . ($i + 1) . '</option>';
        }

        return response()->json(['select_options' => $options]);
    }

    /**
     * GET LIB items per project year
     */
    public function libProjectYear(Request $request)
    {
        $libId = $request->lib_id;

        $libItems = DB::table('utxvj_pm_submission_lib_items')
            ->where('lib_id', $libId)
            ->get();

        $dataRows = '';
        foreach ($libItems as $item) {
            $obligated = DB::table('utxvj_pm_budget_obligations')
                ->where('lib_id', $libId)
                ->where('agency_id', $item->counterpart_dost)
                ->sum('amount');

            $unobligated = $item->total_amount - $obligated;

            $dataRows .= "<tr>";
            $dataRows .= "<td>{$item->title}</td>";
            $dataRows .= "<td class='text-right'>" . number_format($item->total_amount, 2) . "</td>";
            $dataRows .= "<td class='text-right'>" . number_format($unobligated, 2) . "</td>";
            $dataRows .= "<td class='text-right'>" . number_format($obligated, 2) . "</td>";

            if ($unobligated > 0) {
                $dataRows .= "<td><button id='agency_detail_btn' data-id='{$item->counterpart_dost}' data-bs-toggle='modal' data-bs-target='#ors_modal'>Obligate</button></td>";
            } else {
                $dataRows .= "<td><span style='color:green;font-weight:bold;'>Obligated</span></td>";
            }

            $dataRows .= "</tr>";
        }

        return response()->json(['lib_items' => $dataRows]);
    }

    /**
     * GET agency details and unobligated computation
     */
    public function agencyDetails(Request $request)
    {
        $agencyId = $request->agency_id;
        $libId = $request->lib_id;

        $agency = DB::table('utxvj_pm_agencies')->where('agency_id', $agencyId)->first();

        $libItem = DB::table('utxvj_pm_submission_lib_items')
            ->where('lib_id', $libId)
            ->where('counterpart_dost', $agencyId)
            ->first();

        $obligated = DB::table('utxvj_pm_budget_obligations')
            ->where('lib_id', $libId)
            ->where('agency_id', $agencyId)
            ->sum('amount');

        $unobligated = ($libItem->total_amount ?? 0) - $obligated;

        return response()->json([
            'agency_details' => ['agency_name' => $agency->agency_name ?? ''],
            'unobligated' => $unobligated,
            'unobligated_text' => 'Unobligated amount: ' . number_format($unobligated, 2),
            'unobligated_formatted' => number_format($unobligated, 2),
        ]);
    }

    /**
     * CREATE Obligation (ORS)
     */
    public function obligate(Request $request)
    {
        $amount = (float)str_replace(',', '', $request->amount);
        $unobligated = (float)str_replace(',', '', $request->unobligated_amount);

        if ($amount > $unobligated) {
            return response()->json(['status' => 'failed', 'message' => 'Amount exceeds unobligated amount'], 400);
        }

        DB::table('utxvj_pm_budget_obligations')->insert([
            'agency_id' => $request->agency_id,
            'lib_id' => $request->lib_id,
            'submission_id' => $request->submission_id,
            'payee' => $request->payee,
            'office' => $request->office,
            'address' => $request->address,
            'particular' => $request->particular,
            'amount' => $amount,
            'forYear' => $request->forYear,
            'created_at' => now(),
        ]);

        return response()->json(['status' => 'success']);
    }

    /**
     * GET obligations list (ORS table)
     */
    public function obligationList(Request $request)
    {
        $libId = $request->lib_id;

        $obligations = DB::table('utxvj_pm_budget_obligations')->where('lib_id', $libId)->get();
        $table = '';

        if ($obligations->isEmpty()) {
            $table = "<tr><td colspan='7' class='text-center'>No current obligations</td></tr>";
        } else {
            foreach ($obligations as $ob) {
                $released = DB::table('utxvj_pm_budget_releases')->where('ors_id', $ob->ors_id)->sum('amount');
                $unreleased = $ob->amount - $released;

                $table .= "<tr>
                    <td class='text-center'>{$ob->ors_id}</td>
                    <td class='text-center'>{$ob->payee}</td>
                    <td class='text-right'>" . number_format($ob->amount, 2) . "</td>
                    <td class='text-center'>{$ob->forYear}</td>
                    <td class='text-right'>" . number_format($unreleased, 2) . "</td>
                    <td class='text-right'>" . number_format($released, 2) . "</td>";

                if ($unreleased > 0) {
                    $table .= "<td><button id='obligation_disburse_btn' data-id='{$ob->ors_id}' data-bs-toggle='modal' data-bs-target='#budgetRelease_modal'>Disburse</button></td>";
                } else {
                    $table .= "<td><span style='color:green;'>Disbursed</span></td>";
                }

                $table .= "</tr>";
            }
        }

        return response()->json(['obligation_list' => $table]);
    }

    /**
     * GET obligation details for modal (DV release)
     */
    public function obligationDetails(Request $request)
    {
        $orsNo = $request->ors_no;

        $ob = DB::table('utxvj_pm_budget_obligations')->where('ors_id', $orsNo)->first();
        $released = DB::table('utxvj_pm_budget_releases')->where('ors_id', $orsNo)->sum('amount');
        $remaining = ($ob->amount ?? 0) - $released;

        return response()->json([
            'payee' => $ob->payee ?? '',
            'address' => $ob->address ?? '',
            'particular' => $ob->particular ?? '',
            'obligated_amount' => number_format($remaining, 2),
        ]);
    }

    /**
     * CREATE Budget Release (DV)
     */
    public function budgetRelease(Request $request)
    {
        DB::table('utxvj_pm_budget_releases')->insert([
            'ors_id' => $request->ors_no,
            'payee' => $request->payee,
            'address' => $request->address,
            'particular' => $request->particular,
            'amount' => (float)str_replace(',', '', $request->amount),
            'submission_id' => $request->submission_id,
            'created_at' => now(),
        ]);

        return response()->json(['status' => 'success']);
    }
}
