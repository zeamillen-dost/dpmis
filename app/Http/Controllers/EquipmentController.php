<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Agencies;
use App\Models\SubmissionData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Services\Equipment\EquipmentService;
use App\Http\Requests\Equipment\{
    AddEquipmentRequest,
    EditEquipmentRequest,
    UploadSupplementaryRequest,
    SubmitLEPRequest
};

class EquipmentController extends Controller
{
    public function __construct(private EquipmentService $service) {}

    public function addEquipment(AddEquipmentRequest $request)
    {
        return response()->json(
            $this->service->addEquipment($request->user(), $request->validated())
        );
    }

    public function editEquipment(EditEquipmentRequest $request, int $subequip)
    {
        return response()->json(
            $this->service->editEquipment($request->user(), $subequip, $request->validated())
        );
    }

    public function deleteEquipment(Request $request, int $subequip)
    {
        $data = $request->validate([
            'lib_item_id' => ['required', 'integer'],
        ]);

        return response()->json(
            $this->service->deleteEquipment($request->user(), $subequip, (int)$data['lib_item_id'])
        );
    }

    public function uploadSupplementary(UploadSupplementaryRequest $request)
    {
        return response()->json(
            $this->service->uploadSupplementary($request->user(), $request->validated(), $request->file('file_upload'))
        );
    }

    public function updateSupplementaryStatus(Request $request, int $supplementary)
    {
        $data = $request->validate([
            'status_id' => ['required', 'integer'],
            'remarks'   => ['nullable', 'string'],
        ]);

        return response()->json(
            $this->service->updateSupplementaryStatus($request->user(), $supplementary, $data)
        );
    }

    public function getLibYears(Request $request)
    {
        $data = $request->validate([
            'submission_id' => ['required', 'integer'],
        ]);

        return response()->json($this->service->getLibYears((int)$data['submission_id']));
    }

    public function getLibItemsCo(Request $request)
    {
        $data = $request->validate([
            'lib_id'        => ['required', 'integer'],
            'impl_agency'   => ['required', 'integer'],
            'submission_id' => ['required', 'integer'],
        ]);

        return response()->json(
            $this->service->getLibItemsCo((int)$data['lib_id'], (int)$data['impl_agency'], (int)$data['submission_id'])
        );
    }

    public function getEquipmentAgencies(Request $request)
    {
        $submissionId = (int) $request->input('submission_id');

        $sd = SubmissionData::where('submission_id', $submissionId)
            ->select('implementing_agency_id', 'co_implementing_agency_ids')
            ->first();

        if (!$sd) {
            return response()->json(['agencies' => [['id' => 0, 'title' => '']]]);
        }

        $ids = [];

        if (!empty($sd->implementing_agency_id)) {
            $ids[] = (int) $sd->implementing_agency_id;
        }

        if (!empty($sd->co_implementing_agency_ids)) {
            $more = collect(explode(',', $sd->co_implementing_agency_ids))
                ->map(fn ($v) => (int) trim($v))
                ->filter(fn ($v) => $v > 0)
                ->values()
                ->all();

            $ids = array_merge($ids, $more);
        }

        $ids = array_values(array_unique($ids));

        $agencies = Agencies::where('agency_id', $ids)
            ->selectRaw('agency_id as id, title')
            ->orderBy('title')
            ->get();

        $final = collect([['id' => 0, 'title' => '']])
            ->concat($agencies)
            ->values();

        return response()->json(['agencies' => $final]);
    }




    public function getActualEquipmentList(Request $request)
    {
        $data = $request->validate([
            'lib_id'        => ['required', 'integer'],
            'impl_agency'   => ['required', 'integer'],
            'submission_id' => ['required', 'integer'],
            'field'         => ['nullable', 'string'], // kept for parity; service uses lib_id style like your final code
        ]);

        return response()->json(
            $this->service->getActualEquipmentListByLib(
                (int)$data['lib_id'],
                (int)$data['impl_agency'],
                (int)$data['submission_id']
            )
        );
    }

    public function getSubEquipStatus(Request $request)
    {
        $data = $request->validate([
            'submission_id' => ['required', 'integer'],
        ]);

        return response()->json($this->service->getSubEquipStatus((int)$data['submission_id']));
    }

    public function getUploadedSupplementariesByLib(Request $request)
    {
        $data = $request->validate([
            'lib_id'        => ['required', 'integer'],
            'impl_agency'   => ['required', 'integer'],
            'submission_id' => ['nullable', 'integer'],
        ]);

        return response()->json(
            $this->service->getUploadedSupplementariesByLib(
                (int)$data['lib_id'],
                (int)$data['impl_agency'],
                $data['submission_id'] ? (int)$data['submission_id'] : null
            )
        );
    }

    public function getReturnedForRevisionData(Request $request)
    {
        $data = $request->validate([
            'lib_id'        => ['required', 'integer'],
            'impl_agency'   => ['required', 'integer'],
            'submission_id' => ['required', 'integer'],
        ]);

        return response()->json(
            $this->service->getReturnedForRevisionData((int)$data['lib_id'], (int)$data['impl_agency'], (int)$data['submission_id'])
        );
    }

    public function submitLEP(SubmitLEPRequest $request)
    {
        return response()->json(
            $this->service->submitLEP($request->user(), $request->validated())
        );
    }

    public function verifySubmissionOfLEP(Request $request)
    {
        $data = $request->validate([
            'submission_id' => ['required', 'integer'],
            'lib_id'        => ['required', 'integer'],
            'impl_agency'   => ['required', 'integer'],
        ]);

        return response()->json(
            $this->service->verifySubmissionOfLEP((int)$data['submission_id'], (int)$data['lib_id'], (int)$data['impl_agency'])
        );
    }

    public function getRevisionHistory(Request $request)
    {
        $data = $request->validate([
            'submission_id' => ['required', 'integer'],
            'impl_agency'   => ['required', 'integer'],
        ]);

        return response()->json(
            $this->service->getRevisionHistory((int)$data['submission_id'], (int)$data['impl_agency'])
        );
    }

    public function getRevisionHistoryByDate(Request $request)
    {
        $data = $request->validate([
            'submission_id' => ['required', 'integer'],
            'impl_agency'   => ['required', 'integer'],
            'date_created'  => ['required', 'date'],
        ]);

        return response()->json(
            $this->service->getRevisionHistoryByDate((int)$data['submission_id'], (int)$data['impl_agency'], $data['date_created'])
        );
    }

    // export: /api/equipment/export/lep?submission_id=...&lib_id=...&impl_agency=...&filetype=excel
    public function exportLEP(Request $request): StreamedResponse
    {
        $data = $request->validate([
            'submission_id' => ['required', 'integer'],
            'lib_id'        => ['required', 'integer'],
            'impl_agency'   => ['required', 'integer'],
            'filetype'      => ['nullable', 'string'], // excel / exportpdf / excelinv / excel_uninv etc.
        ]);

        return $this->service->exportLEP(
            (int)$data['submission_id'],
            (int)$data['lib_id'],
            (int)$data['impl_agency'],
            $data['filetype'] ?? 'excel'
        );
    }

    public function exportRevisionHistoryList(Request $request): StreamedResponse
    {
        $data = $request->validate([
            'submission_id' => ['required', 'integer'],
            'lib_id'        => ['required', 'integer'],
            'impl_agency'   => ['required', 'integer'],
            'filetype'      => ['nullable', 'string'], // xlsx/pdf/exportpdf
        ]);

        return $this->service->exportRevisionHistoryList(
            (int)$data['submission_id'],
            (int)$data['lib_id'],
            (int)$data['impl_agency'],
            $data['filetype'] ?? 'xlsx'
        );
    }

    public function getSupplementaryTypes(Request $request)
    {
        return response()->json(
            $this->service->getSupplementaryTypes()
        );
    }

}
