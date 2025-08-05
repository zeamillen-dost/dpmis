<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplementariesController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = DB::table('utxvj_pm_supplementaries')
            ->select([
                DB::raw('supplementary_id as supplementary_id'),        
                DB::raw('title as title'),     
            ]);

        // Optional filters/order if you have these columns
        if (DB::getSchemaBuilder()->hasColumn('utxvj_pm_supplementaries', 'enabled')) {
            $query->where('enabled', 1);
        }
        if (DB::getSchemaBuilder()->hasColumn('utxvj_pm_supplementaries', 'ordering')) {
            $query->orderBy('ordering');
        }
        $query->orderBy('title');

        $items = $query->get();

        return response()->json([
            'data' => $items,
        ]);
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
        //
    }
}
