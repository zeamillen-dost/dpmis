<?php

namespace App\Http\Controllers\Proponents;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\SubmissionCounterpartFunds;
use App\Models\SubmissionLib;

class SubmissionLibController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //Delete all items under lib
    }

    public function createCounterpartAgency(Request $request, $libId)
    {
        $validated = $request->validate([
            'agency_id' => 'required|exists:utxvj_pm_agencies,agency_id',
            'submission_id' => 'required|integer',
        ]);

        $counterpart = new SubmissionCounterpartFunds();
        $counterpart->lib_id = $libId;
        $counterpart->submission_id = $validated['submission_id'];
        $counterpart->counterpart_agency_id = $validated['agency_id'];
        $counterpart->save();

        $submissionLib = SubmissionLib::with(
            'submission',
            'counterPartFunds.agency',
            'items.counterpartAgency'
        )->where('submission_id', $validated['submission_id'])->get();

        return response()->json(['lib' => $submissionLib]);
    }

    public function updateCounterpartAgency(Request $request, $libId, $cpId)
    {
        $validated = $request->validate([
            'agency_id' => 'required|exists:utxvj_pm_agencies,agency_id',
            'submission_id' => 'required|integer',
        ]);

        $counterpart = SubmissionCounterpartFunds::where('lib_id', $libId)
            ->where('counterpart_fund_id', $cpId)
            ->firstOrFail();

        $counterpart->counterpart_agency_id = $validated['agency_id'];
        $counterpart->save();

           $submissionLib = SubmissionLib::with(
            'submission',
            'counterPartFunds.agency',
            'items.counterpartAgency'
        )->where('submission_id', $validated['submission_id'])->get();

        return response()->json(['lib' => $submissionLib]);
    }

    public function createItem(Request $request, $libId)
    {

    }

    public function updateItem(Request $request, $libId, $itemId)
    {
         
    }
}
