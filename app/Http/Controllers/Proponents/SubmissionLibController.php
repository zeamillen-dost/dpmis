<?php

namespace App\Http\Controllers\Proponents;
use App\Http\Controllers\Controller;
use Illuminate\Validation\Rule; 
use Illuminate\Http\Request;

use App\Models\SubmissionCounterpartFunds;
use App\Models\SubmissionLib;
use App\Models\SubmissionLibItems; 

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
            'items.counterpartAgency',
            'items.psItem.personalService',
            'items.mooe',
                'items.mooeSubcat',
                'items.mooeItem'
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
            'items.counterpartAgency',
            'items.psItem.personalService',
            'items.mooe',
                'items.mooeSubcat',
                'items.mooeItem'
        )->where('submission_id', $validated['submission_id'])->get();

        return response()->json(['lib' => $submissionLib]);
    }

    public function deleteCounterpartAgency($libId, $cpId)
{
        $counterpart = SubmissionCounterpartFunds::where('lib_id', $libId)
            ->where('counterpart_fund_id', $cpId)
            ->firstOrFail();

        // ✅ Check if this counterpart agency is already used by LIB items
        $isUsed = SubmissionLibItems::where('lib_id', $libId)
            ->where('counterpart_agency_id', $counterpart->counterpart_agency_id)
            ->exists();

        // if ($isUsed) {
        //     return response()->json([
        //         'message' => 'This counterpart agency is already used by one or more LIB items. Please remove or update those items first before deleting this counterpart agency.'
        //     ], 422);
        // }

        $submissionId = $counterpart->submission_id;

        $counterpart->delete();

        $submissionLib = SubmissionLib::with(
            'submission',
            'counterPartFunds.agency',
            'items.counterpartAgency',
            'items.psItem.personalService',
            'items.mooe',
            'items.mooeSubcat',
            'items.mooeItem'
        )->where('submission_id', $submissionId)->get();

        return response()->json([
            'message' => 'Counterpart agency deleted successfully.',
            'lib' => $submissionLib,
        ]);
    }

    public function createItem(Request $request, $libId)
    {
        // Validate
        $validated = $request->validate([
            'lib_id'   => ['required','integer', Rule::in([$libId])],
            'category' => ['required', Rule::in(['ps','mooe','co'])],
            'cost_type' => ['nullable','integer','in:0,1'],
            'agency_id' => ['nullable','integer'],
            'counterpart_agency_id' => ['nullable','integer'],
            'counterpart_dost' => ['nullable','integer'],
            'amount' => ['nullable','numeric'],
            'percent_devoted' => ['nullable','numeric'],
            'responsibilities' => ['nullable','string','max:65535'],

            // PS
            'ps_type' => ['nullable','integer','in:0,1'],
            'ps_item_id' => ['nullable','integer'],
            'ps_quantity' => ['nullable','integer','min:0'],
            'ps_num_duration' => ['nullable','integer','min:0'],

            // MOOE
            'mooe_id' => ['nullable','integer'],
            'mooe_subcat_id' => ['nullable','integer'],
            'mooe_item_id' => ['nullable','integer'],
            'mooe_specification' => ['nullable','string','max:65535'],

            // CO
            'co_description' => ['nullable','string','max:65535'],
            'co_quantity' => ['nullable','integer','min:0'],
            'co_amount' => ['nullable','numeric'],
        ]);

        // Ensure LIB exists
        $lib = SubmissionLib::where('lib_id', $libId)->firstOrFail();

        $itemCode = match($validated['category']) {
            'ps' => 1,
            'mooe' => 2,
            'co' => 3,
        };

        $row = [
            'item' => $itemCode,
            'lib_id' => $lib->lib_id,
            'cost_type' => $validated['cost_type'] ?? 0,
            'agency_id' => $validated['agency_id'] ?? null,
            'counterpart_agency_id' => $validated['counterpart_agency_id'] ?? null,
            'counterpart_dost' => $validated['counterpart_dost'] ?? null,
            'amount' => $validated['amount'] ?? 0,
            'percent_devoted' => $validated['percent_devoted'] ?? 0,
            'responsibilities' => $validated['responsibilities'] ?? null,

            // PS
            'ps_type' => $validated['ps_type'] ?? null,
            'ps_item_id' => $validated['ps_item_id'] ?? null,
            'ps_quantity' => $validated['ps_quantity'] ?? null,
            'ps_num_duration' => $validated['ps_num_duration'] ?? null,

            // MOOE
            'mooe_id' => $validated['mooe_id'] ?? null,
            'mooe_subcat_id' => $validated['mooe_subcat_id'] ?? null,
            'mooe_item_id' => $validated['mooe_item_id'] ?? null,
            'mooe_specification' => $validated['mooe_specification'] ?? null,

            // CO
            'co_description' => $validated['co_description'] ?? null,
            'co_quantity' => $validated['co_quantity'] ?? null,
            'co_amount' => $validated['co_amount'] ?? null,
        ];

        $created = SubmissionLibItems::create($row);

        // Return updated LIB with relations (same style as your counterpart methods)
        $submissionLib = SubmissionLib::with(
            'submission',
            'counterPartFunds.agency',
            'items.counterpartAgency',
            'items.psItem.personalService',
            'items.mooe',
                'items.mooeSubcat',
                'items.mooeItem'
        )->where('submission_id', $lib->submission_id)->get();

        return response()->json([
            'ok' => true,
            'item' => $created,
            'lib' => $submissionLib,
        ], 201);
    }

    public function updateItem(Request $request, $libId, $itemId)
    {
        $validated = $request->validate([
            'lib_id'   => ['required','integer', Rule::in([$libId])],
            'category' => ['required', Rule::in(['ps','mooe','co'])],
            'cost_type' => ['nullable','integer','in:0,1'],
            'agency_id' => ['nullable','integer'],
            'counterpart_agency_id' => ['nullable','integer'],
            'counterpart_dost' => ['nullable','integer'],
            'amount' => ['nullable','numeric'],
            'percent_devoted' => ['nullable','numeric'],
            'responsibilities' => ['nullable','string','max:65535'],

            // PS
            'ps_type' => ['nullable','integer','in:0,1'],
            'ps_item_id' => ['nullable','integer'],
            'ps_quantity' => ['nullable','integer','min:0'],
            'ps_num_duration' => ['nullable','integer','min:0'],

            // MOOE
            'mooe_id' => ['nullable','integer'],
            'mooe_subcat_id' => ['nullable','integer'],
            'mooe_item_id' => ['nullable','integer'],
            'mooe_specification' => ['nullable','string','max:65535'],

            // CO
            'co_description' => ['nullable','string','max:65535'],
            'co_quantity' => ['nullable','integer','min:0'],
            'co_amount' => ['nullable','numeric'],
        ]);

        $item = SubmissionLibItems::where('lib_item_id', $itemId)
            ->where('lib_id', $libId)
            ->firstOrFail();

        $itemCode = match($validated['category']) {
            'ps' => 1,
            'mooe' => 2,
            'co' => 3,
        };

        $item->update([
            'item' => $itemCode,
            'cost_type' => $validated['cost_type'] ?? 0,
            'agency_id' => $validated['agency_id'] ?? null,
            'counterpart_agency_id' => $validated['counterpart_agency_id'] ?? null,
            'counterpart_dost' => $validated['counterpart_dost'] ?? null,
            'amount' => $validated['amount'] ?? 0,
            'percent_devoted' => $validated['percent_devoted'] ?? 0,
            'responsibilities' => $validated['responsibilities'] ?? null,
            'ps_type' => $validated['ps_type'] ?? null,
            'ps_item_id' => $validated['ps_item_id'] ?? null,
            'ps_quantity' => $validated['ps_quantity'] ?? null,
            'ps_num_duration' => $validated['ps_num_duration'] ?? null,
            'mooe_id' => $validated['mooe_id'] ?? null,
            'mooe_subcat_id' => $validated['mooe_subcat_id'] ?? null,
            'mooe_item_id' => $validated['mooe_item_id'] ?? null,
            'mooe_specification' => $validated['mooe_specification'] ?? null,
            'co_description' => $validated['co_description'] ?? null,
            'co_quantity' => $validated['co_quantity'] ?? null,
            'co_amount' => $validated['co_amount'] ?? null,
        ]);

        $lib = SubmissionLib::where('lib_id', $libId)->firstOrFail();
        $submissionLib = SubmissionLib::with(
            'submission',
            'counterPartFunds.agency',
            'items.counterpartAgency',
            'items.psItem.personalService',
            'items.mooe',
                'items.mooeSubcat',
                'items.mooeItem'
        )->where('submission_id', $lib->submission_id)->get();

        return response()->json([
            'ok' => true,
            'item' => $item,
            'lib' => $submissionLib,
        ]);
    }

   public function updateRevisionLib(Request $request)
    {
        $libId = $request->input('lib_id');
        $itemId = $request->input('lib_item_id');

        if (!$libId || !$itemId) {
            return response()->json(['error' => 'Missing lib_id or lib_item_id'], 422);
        }

        return $this->updateItem($request, $libId, $itemId);
    }



    public function bySubmission($submissionId)
    {
        $libs = SubmissionLib::with(
            'submission',
            'counterPartFunds.agency',
            'items.counterpartAgency',
            'items.psItem.personalService',
            'items.mooe',
                'items.mooeSubcat',
                'items.mooeItem'
        )
        ->where('submission_id', $submissionId)
        ->orderBy('cyear')
        ->get();

        return response()->json($libs);
    }

}
