<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\OrsDvService;
use Symfony\Component\HttpFoundation\Response;

class OrsDvController extends Controller
{
    public function __construct(private OrsDvService $service) {}

    public function getLibYears(Request $request)
    {
        $data = $request->validate([
            'submission_id' => ['required','integer'],
        ]);

        return response()->json([
            'submission_lib' => $this->service->getLibYears((int)$data['submission_id']),
        ]);
    }

    public function getAgencies(Request $request)
    {
        $data = $request->validate([
            'submission_id' => ['required','integer'],
        ]);

        return response()->json([
            'agencies' => $this->service->getAgencies((int)$data['submission_id']),
        ]);
    }

    public function getOrsSummaryByYear(Request $request)
    {
        $data = $request->validate([
            'submission_id' => ['required','integer'],
            'lib_id'        => ['required','integer'],
            'agency_id'     => ['required','integer'], // 0 = All
        ]);

        return response()->json(
            $this->service->getOrsSummaryByYear(
                (int)$data['submission_id'],
                (int)$data['lib_id'],
                (int)$data['agency_id']
            )
        );
    }

    public function getObligationsByYear(Request $request)
    {
        $data = $request->validate([
            'submission_id' => ['required','integer'],
            'lib_id'        => ['required','integer'],
            'agency_id'     => ['required','integer'], // 0 = All
        ]);

        return response()->json([
            'obligations' => $this->service->getObligationsByYear(
                (int)$data['submission_id'],
                (int)$data['lib_id'],
                (int)$data['agency_id']
            ),
        ]);
    }

    public function getAgencyDetails(Request $request)
    {
        $data = $request->validate([
            'submission_id' => ['required','integer'],
            'lib_id'        => ['required','integer'],
            'agency_id'     => ['required','integer'],
        ]);

        return response()->json(
            $this->service->getAgencyDetails(
                (int)$data['submission_id'],
                (int)$data['lib_id'],
                (int)$data['agency_id']
            )
        );
    }

    public function createObligation(Request $request)
    {
        $data = $request->validate([
            'submission_id' => ['required','integer'],
            'lib_id'        => ['required','integer'],
            'agency_id'     => ['required','integer'],

            'payee'         => ['nullable','string'],
            'office'        => ['nullable','string'],
            'address'       => ['nullable','string'],
            'particulars'   => ['nullable','string'],

            'amount'        => ['required','numeric','min:0.01'],
            'for_year'      => ['nullable','string'],
        ]);

        return response()->json(
            $this->service->createObligation($data),
            Response::HTTP_OK
        );
    }

    public function getObligationDetails(Request $request)
    {
        $data = $request->validate([
            'ors_id' => ['required','integer'],
        ]);

        return response()->json($this->service->getObligationDetails((int)$data['ors_id']));
    }

    public function createDisbursement(Request $request)
    {
        $data = $request->validate([
            'submission_id' => ['required','integer'],
            'ors_id'        => ['required','integer'],

            'payee'         => ['nullable','string'],
            'address'       => ['nullable','string'],
            'particulars'   => ['nullable','string'],

            'amount'        => ['required','numeric','min:0.01'],
        ]);

        return response()->json(
            $this->service->createDisbursement($data),
            Response::HTTP_OK
        );
    }

    public function exportORS(Request $request, int $ors)
    {
        // You can generate PDF here (dompdf/snappy) – sample returns JSON for now
        $data = $this->service->getObligationDetails($ors);
        return response()->json(['export' => 'ORS', 'data' => $data]);
    }

    public function exportDV(Request $request, int $dv)
    {
        $data = $this->service->getDvDetails($dv);
        return response()->json(['export' => 'DV', 'data' => $data]);
    }
}
