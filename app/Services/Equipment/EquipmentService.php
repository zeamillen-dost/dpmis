<?php

namespace App\Services\Equipment;

use App\Models\Libraries\Supplementaries;
use App\Models\Submissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Carbon\Carbon;

use App\Models\{
    Submission,
    SubmissionLib,
    SubmissionLibItems,
    SubmissionLibEquipment,
    SubmissionEquipmentSupplementary,
    EquipmentRevisionLog,
    Agency,
    Status,
    Supplementary
};

use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;

class EquipmentService
{
    // Match your Joomla constants/status meaning
    public const ROLE_PROPONENT = 2;

    public const STATUS_LOCKED = 51; // lib_item_status locked
    public const EQUIP_SUBMIT  = 50;
    public const EQUIP_RESUBMIT = 56;
    public const EQUIP_RETURNED = 11;
    public const FUND_RELEASED = 60;

    // Supplementary status example: 66 "modified" in your code
    public const SUPPL_MODIFIED = 66;

    public function addEquipment($user, array $payload): array
    {
        return DB::transaction(function () use ($user, $payload) {

            $submissionId = (int)$payload['submission_id'];
            $libItemId    = (int)$payload['lib_item_id'];

            $subStatus = $this->getSubEquipStatus($submissionId);
            $roleId    = $this->getRoleId($user);

            // Joomla gate:
            // if(role == 2 OR equipment_status <= 11)
            if (!($roleId === self::ROLE_PROPONENT || ((int)$subStatus['equipment_status'] <= 11))) {
                return ['code' => 405, 'message' => 'User not allowed to upload this time'];
            }

            $libItemStatus = (int) SubmissionLibItems::where('lib_item_id', $libItemId)->value('lib_item_status');
            if ($libItemStatus === self::STATUS_LOCKED) {
                return [
                    'result' => 'success',
                    'update_result' => 1,
                    'subequip_id' => 0,
                    'not_allowed' => 'not allowed',
                    'lib_item_status' => self::STATUS_LOCKED,
                ];
            }

            $row = new SubmissionLibEquipment();
            $row->fill([
                'submission_id'       => $submissionId,
                'lib_id'              => (int)$payload['lib_id'],
                'lib_item_id'         => $libItemId,
                'implementing_agency' => (int)$payload['implementing_agency'],
                'location_equipment'  => (int)$payload['location_equipment'],
                'aep_quantity'        => $payload['aep_quantity'] ?? null,
                'aep_description'     => $payload['aep_description'] ?? null,
                'aa_unitcost'         => $payload['aa_unitcost'] ?? null,
                'aa_totalcost'        => $payload['aa_totalcost'] ?? null,
                'serial_number'       => $payload['serial_number'] ?? null,
                'date_acquired'       => $payload['date_acquired'] ?? null,
                'inv_controlno'       => $payload['inv_controlno'] ?? null,
                'item_condition'      => $payload['item_condition'] ?? null,
                'equipment_status'    => 1,
                'equipment_remarks'   => 'New equipment added',
                'user_id'             => $user->id,
                'datemodified'        => now(),
            ]);
            $row->save();

            // You had _updateLibItemById(...,'add') – keep it simple:
            $updateResult = 1;

            return [
                'update_result' => $updateResult,
                'result' => 'success',
                'subequip_id' => $row->subequip_id,
                'not_allowed' => 'allowed',
            ];
        });
    }

    public function editEquipment($user, int $subequipId, array $payload): array
    {
        return DB::transaction(function () use ($user, $subequipId, $payload) {

            $row = SubmissionLibEquipment::where('subequip_id', $subequipId)->firstOrFail();

            $libItemStatus = (int) SubmissionLibItems::where('lib_item_id', (int)$payload['lib_item_id'])->value('lib_item_status');
            if ($libItemStatus === self::STATUS_LOCKED) {
                return [
                    'result' => 'success',
                    'update_result' => 1,
                    'subequip_id' => $row->subequip_id,
                    'not_allowed' => 'not allowed',
                    'lib_item_status' => self::STATUS_LOCKED,
                ];
            }

            $row->fill([
                'location_equipment' => (int)$payload['location_equipment'],
                'aep_quantity'       => $payload['aep_quantity'] ?? null,
                'aep_description'    => $payload['aep_description'] ?? null,
                'aa_unitcost'        => $payload['aa_unitcost'] ?? null,
                'aa_totalcost'       => $payload['aa_totalcost'] ?? null,
                'serial_number'      => $payload['serial_number'] ?? null,
                'date_acquired'      => $payload['date_acquired'] ?? null,
                'inv_controlno'      => $payload['inv_controlno'] ?? null,
                'item_condition'     => $payload['item_condition'] ?? null,
                'equipment_status'   => $payload['equipment_status'] ?? $row->equipment_status,
                'equipment_remarks'  => $payload['equipment_remarks'] ?? 'Equipment modified',
                'user_id'            => $user->id,
                'datemodified'       => now(),
            ]);
            $row->save();

            return [
                'result' => 'success',
                'update_result' => 1,
                'subequip_id' => $row->subequip_id,
                'not_allowed' => 'allowed',
            ];
        });
    }

    public function deleteEquipment($user, int $subequipId, int $libItemId): array
    {
        return DB::transaction(function () use ($subequipId, $libItemId) {

            $libItemStatus = (int) SubmissionLibItems::where('lib_item_id', $libItemId)->value('lib_item_status');
            if ($libItemStatus === self::STATUS_LOCKED) {
                return [
                    'result' => 'success',
                    'update_result' => 1,
                    'subequip_id' => $subequipId,
                    'not_allowed' => 'not allowed',
                    'lib_item_status' => self::STATUS_LOCKED,
                ];
            }

            SubmissionLibEquipment::where('subequip_id', $subequipId)->delete();

            return [
                'result' => 'success',
                'update_result' => 1,
                'subequip_id' => $subequipId,
                'not_allowed' => 'allowed',
            ];
        });
    }

    public function uploadSupplementary($user, array $payload, $file): array
    {
        return DB::transaction(function () use ($user, $payload, $file) {

            $submissionId = (int)$payload['submission_id'];
            $libId        = (int)$payload['lib_id'];
            $supplId      = (int)$payload['supplementary_id'];
            $implAgency   = (int)$payload['implementing_agency'];

            $subStatus = $this->getSubEquipStatus($submissionId);
            $roleId    = $this->getRoleId($user);

            // Joomla gate:
            // (role==2 && equipment_status<=11) OR (role!=2 && equipment_status>11)
            $allowed = (($roleId === self::ROLE_PROPONENT && (int)$subStatus['equipment_status'] <= 11) ||
                        ($roleId !== self::ROLE_PROPONENT && (int)$subStatus['equipment_status'] > 11));

            if (!$allowed) {
                return ['code' => 405, 'message' => 'User not allowed to upload this time'];
            }

            $supplTitle = Supplementaries::where('supplementary_id', $supplId)->value('title') ?? ('SUPPL_' . $supplId);
            $safeTitle  = preg_replace('/[^A-Za-z0-9_\- ]/', '', $supplTitle);

            $dir = "submissions/{$submissionId}/equipment_suppl/{$libId}/{$safeTitle}";
            $filename = $file->getClientOriginalName();
            $path = $file->storeAs($dir, $filename, 'public');

            $existing = SubmissionEquipmentSupplementary::query()
                ->where('supplementary_id', $supplId)
                ->where('lib_id', $libId)
                ->where('implementing_agency', $implAgency)
                ->first();

            if ($existing) {
                $existing->fill([
                    'filename'     => $filename,
                    'size'         => $file->getSize(),
                    'filetype'     => strtolower($file->getClientOriginalExtension()),
                    'status_id'    => self::SUPPL_MODIFIED,
                    'remarks'      => 'Supplementary document has been modified',
                    'user_id'      => $user->id,
                    'datemodified' => now(),
                ])->save();

                $fileId = $existing->id;
            } else {
                $row = new SubmissionEquipmentSupplementary();
                $row->fill([
                    'submission_id'       => $submissionId,
                    'supplementary_id'    => $supplId,
                    'lib_id'              => $libId,
                    'implementing_agency' => $implAgency,
                    'filename'            => $filename,
                    'size'                => $file->getSize(),
                    'filetype'            => strtolower($file->getClientOriginalExtension()),
                    'status_id'           => 3, // keep your special rules if needed
                    'remarks'             => 'New supplementary document uploaded/added',
                    'user_id'             => $user->id,
                    'date_uploaded'       => now(),
                ]);
                $row->save();
                $fileId = $row->id;
            }

            $uploaded = $this->getUploadedSupplementariesByLib($libId, $implAgency, $submissionId);

            return [
                'result' => 'success',
                'file_id' => $fileId,
                'filename' => $filename,
                'uploaded_list' => $uploaded['uploaded_list'],
            ];
        });
    }

    public function updateSupplementaryStatus($user, int $id, array $data): array
    {
        $row = SubmissionEquipmentSupplementary::where('id', $id)->firstOrFail();
        $row->fill([
            'status_id'    => (int)$data['status_id'],
            'remarks'      => $data['remarks'] ?? $row->remarks,
            'user_id'      => $user->id,
            'datemodified' => now(),
        ])->save();

        return ['result' => 'success', 'update_result' => 1, 'id' => $row->id];
    }

    public function getLibYears(int $submissionId): array
    {
        $libs = SubmissionLib::where('submission_id', $submissionId)->orderBy('lib_id')->get();
        return [
            'submission_lib' => $libs,
            'implementing_agency' => $libs->isNotEmpty()
                ? $this->getImplementingAgencyByLibId((int)$libs->first()->lib_id)
                : [],
        ];
    }

    public function getLibItemsCo(int $libId, int $implAgency, int $submissionId): array
    {
        // 0 = NONE → return nothing
        if ($implAgency === 0) {
            return [
                'libitemlist'     => [],
                'subequip_status' => $this->getSubEquipStatus($submissionId),
                'uploaded_list'   => [],
            ];
        }

        $items = SubmissionLibItems::query()
            ->where('lib_id', $libId)
            ->where('item', 3)
            ->where(function ($q) use ($implAgency) {
                $q->where('agency_id', $implAgency)
                ->orWhere('counterpart_agency_id', $implAgency)
                ->orWhere('counterpart_dost', $implAgency);
            })
            ->orderBy('lib_item_id')
            ->get();

        return [
            'libitemlist'     => $items,
            'subequip_status' => $this->getSubEquipStatus($submissionId),
            'uploaded_list'   => $this->getUploadedSupplementariesByLib($libId, $implAgency, $submissionId)['uploaded_list'],
        ];
}



    public function getActualEquipmentListByLib(int $libId, int $implAgency, int $submissionId): array
    {
        $list = SubmissionLibEquipment::query()
            ->leftJoin('utxvj_pm_agencies as a', 'a.agency_id', '=', 'utxvj_pm_submission_lib_equipments.location_equipment')
            ->leftJoin('utxvj_pm_statuses as s', 's.status_id', '=', 'utxvj_pm_submission_lib_equipments.equipment_status')
            ->where('utxvj_pm_submission_lib_equipments.implementing_agency', $implAgency)
            ->where('utxvj_pm_submission_lib_equipments.lib_id', $libId)
            ->where('utxvj_pm_submission_lib_equipments.submission_id', $submissionId)
            ->orderBy('utxvj_pm_submission_lib_equipments.subequip_id')
            ->get([
                'utxvj_pm_submission_lib_equipments.*',
                DB::raw('a.title as location'),
                DB::raw('s.title as status_title'),
                DB::raw('s.legend as legend'),
                DB::raw('s.description as stat_desc'),
            ]);

        return [
            'aep_list' => $list,
            'subequip_status' => $this->getSubEquipStatus($submissionId),
        ];
    }

    public function getUploadedSupplementariesByLib(int $libId, int $implAgency, ?int $submissionId = null): array
    {
        $list = SubmissionEquipmentSupplementary::query()
            ->leftJoin('utxvj_pm_supplementaries as sup', 'sup.supplementary_id', '=', 'utxvj_pm_submission_equipment_supplementaries.supplementary_id')
            ->leftJoin('utxvj_pm_statuses as stat', 'stat.status_id', '=', 'utxvj_pm_submission_equipment_supplementaries.status_id')
            ->where('utxvj_pm_submission_equipment_supplementaries.lib_id', $libId)
            ->where('utxvj_pm_submission_equipment_supplementaries.implementing_agency', $implAgency)
            ->orderBy('sup.ordering')
            ->get([
                'utxvj_pm_submission_equipment_supplementaries.*',
                DB::raw('sup.title as title'),
                DB::raw('sup.ordering as ordering'),
                DB::raw('stat.title as status_title'),
                DB::raw('stat.legend as legend'),
                DB::raw('stat.description as stat_desc'),
            ]);

        $res = ['uploaded_list' => $list];
        if ($submissionId) $res['subequip_status'] = $this->getSubEquipStatus($submissionId);
        return $res;
    }

    public function getReturnedForRevisionData(int $libId, int $implAgency, int $submissionId): array
    {
        $lepData = $this->getActualEquipmentListByLib($libId, $implAgency, $submissionId)['aep_list'] ?? [];
        $suppl   = $this->getUploadedSupplementariesByLib($libId, $implAgency, $submissionId)['uploaded_list'] ?? [];

        $retLep = [];
        foreach ($lepData as $row) {
            if ((int)($row->equipment_status ?? 0) === self::EQUIP_RETURNED) $retLep[] = $row;
        }

        $retSuppl = [];
        foreach ($suppl as $row) {
            if ((int)($row->status_id ?? 0) === self::EQUIP_RETURNED) $retSuppl[] = $row;
        }

        return ['data_ret_lep' => $retLep, 'data_ret_suppl' => $retSuppl];
    }

    public function verifySubmissionOfLEP(int $submissionId, int $libId, int $implAgency): array
    {
        $uploadedOk = $this->verifyUploadedSuppIfComplete($libId, $implAgency);
        $totalOk    = $this->verifyIfTotalAmountLEPIsValid($libId, $implAgency);
        $returned   = $this->getReturnedForRevisionData($libId, $implAgency, $submissionId);

        return [
            'verifyUploadedSuppIfComplete' => $uploadedOk,
            'verifyIfTotalAmountLEPIsValid' => $totalOk,
            'returnForRevision' => $returned,
        ];
    }

    public function submitLEP($user, array $payload): array
    {
        return DB::transaction(function () use ($user, $payload) {

            $submissionId = (int)$payload['submission_id'];
            $libId        = (int)$payload['lib_id'];
            $implAgency   = (int)$payload['impl_agency'];
            $year         = $payload['year'] ?? null;

            $sub = Submissions::where('submission_id', $submissionId)->lockForUpdate()->firstOrFail();

            $equipmentStatus = (int)$sub->equipment_status;
            $fundStatus      = (int)$sub->fund_released_status;
            $lepId           = (int)($sub->lep_id ?? 0);

            if ($fundStatus !== self::FUND_RELEASED) {
                return ['result' => false, 'message' => 'not allowed'];
            }

            // Joomla logic:
            // if equipment_status==1 && lep_id==0 => submit (status=50)
            // else if equipment_status==11 && lep_id>0 => resubmit (status=56), must have no returned items
            if ($equipmentStatus === 1 && $lepId === 0) {
                $newStatus = self::EQUIP_SUBMIT;
            } elseif ($equipmentStatus === self::EQUIP_RETURNED && $lepId > 0) {
                $returned = $this->getReturnedForRevisionData($libId, $implAgency, $submissionId);
                if (count($returned['data_ret_lep']) > 0 || count($returned['data_ret_suppl']) > 0) {
                    return ['result' => false, 'message' => 'There is/are still need to be revised either equipment or supplementary document(s).'];
                }
                $newStatus = self::EQUIP_RESUBMIT;
            } else {
                return ['result' => false, 'message' => 'not allowed'];
            }

            // Create/update LEP header table equivalent (if you have separate table)
            // Here: keep lep_id, remarks on submission for simplicity.
            if ($lepId === 0) {
                $lepId = (int) DB::table('utxvj_pm_submission_list_equipment_purchased')->insertGetId([
                    'remarks' => $payload['remarks'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $sub->lep_id = $lepId;
            } else {
                DB::table('submission_list_equipment_purchased')
                    ->where('lep_id', $lepId)
                    ->update([
                        'remarks' => $payload['remarks'] ?? null,
                        'updated_at' => now(),
                    ]);
            }

            $sub->equipment_status = $newStatus;
            $sub->save();

            // Update LIB cyear like Joomla
            if ($year !== null) {
                SubmissionLib::where('lib_id', $libId)->update(['cyear' => (int)$year]);
            }

            // Snapshot into revision logs (your jsondata behavior)
            $this->insertRevisionHistorySnapshot($user->id, $submissionId, $libId, $implAgency, $newStatus, $newStatus === self::EQUIP_SUBMIT ? 'Submitted LEP' : 'Resubmitted LEP');

            return [
                'result' => true,
                'subequip_status' => $this->getSubEquipStatus($submissionId),
            ];
        });
    }

    public function getRevisionHistory(int $submissionId, int $implAgency): array
    {
        $rows = EquipmentRevisionLog::query()
            ->leftJoin('utxvj_pm_statuses as stat', 'stat.status_id', '=', 'equipment_revision_logs.action')
            ->leftJoin('utxvj_pm_user_data as u', 'u.user_id', '=', 'equipment_revision_logs.user_id')
            ->leftJoin('utxvj_pm_agencies as a', 'a.agency_id', '=', 'equipment_revision_logs.implementing_agency')
            ->where('utxvj_pm_equipment_revision_logs.submission_id', $submissionId)
            ->where('utxvj_pm_equipment_revision_logs.implementing_agency', $implAgency)
            ->orderByDesc('utxvj_pm_equipment_revision_logs.date_created')
            ->get([
                'utxvj_pm_equipment_revision_logs.*',
                DB::raw('stat.title as title'),
                DB::raw('stat.legend as legend'),
                DB::raw('stat.description as stat_desc'),
                DB::raw('CONCAT(u.last_name,", ", u.first_name," ",u.middle_name) as name'),
                DB::raw('a.title as location'),
            ])
            ->map(function ($r) {
                $r->jsondata = json_decode($r->jsondata);
                return $r;
            });

        return $rows->toArray();
    }

    public function getRevisionHistoryByDate(int $submissionId, int $implAgency, string $dateCreated): array
    {
        $row = EquipmentRevisionLog::query()
            ->where('submission_id', $submissionId)
            ->where('implementing_agency', $implAgency)
            ->where('date_created', Carbon::parse($dateCreated)->format('Y-m-d H:i:s'))
            ->firstOrFail();

        return (array) json_decode($row->jsondata, true);
    }

    public function exportLEP(int $submissionId, int $libId, int $implAgency, string $fileType = 'excel'): StreamedResponse
    {
        $data = $this->getLibLepData($submissionId, $libId, $implAgency);

        // Put your template here (public/template/...)
        $templatePath = public_path('template/Form 12 List of Equipment Purchased.xlsx');

        $reader = new XlsxReader();
        $reader->setLoadSheetsOnly(["Sheet 1", "LIST OF EQUIPMENT PURCHASED"]);
        $spreadsheet = $reader->load($templatePath);
        $sheet = $spreadsheet->getActiveSheet();

        $submission = $data['submissiondetails'];
        $sublib = $data['sublibdetails'];

        // Title change like your excelinv/excel_uninv
        if ($fileType === 'excelinv') {
            $sheet->getCell('A2')->setValue('INVENTORIED LIST OF EQUIPMENT PURCHASED');
        } elseif ($fileType === 'excel_uninv') {
            $sheet->getCell('A2')->setValue('FOR INVENTORY LIST OF EQUIPMENT PURCHASED');
        }

        $sheet->getCell('B5')->setValue($submission['program_title'] ?? '');
        $sheet->getCell('B7')->setValue($submission['public_title'] ?? '');
        $sheet->getCell('B9')->setValue($submission['leader_label'] ?? '');

        $entries = [];
        foreach (($data['liblep'] ?? []) as $row) {
            if (!empty($row['location']) && !empty($row['co_description'])) {
                $entries[] = [
                    $row['location'],
                    $submission['leader'] ?? '',
                    $row['co_quantity'] ?? 'N/A',
                    $row['co_description'] ?? 'N/A',
                    $row['co_amount'] ?? 'N/A',
                    $row['aep_quantity'] ?? 'N/A',
                    $row['aep_description'] ?? 'N/A',
                    $row['aa_unitcost'] ?? 'N/A',
                    $row['aa_totalcost'] ?? 'N/A',
                    $row['serial_number'] ?? 'N/A',
                    $row['date_acquired'] ?? 'N/A',
                    $row['inv_controlno'] ?? 'N/A',
                    $row['item_condition'] ?? 'N/A',
                    $row['sentinel_value'] ?? '',
                ];
            }
        }

        $sheet->fromArray($entries, null, 'A14');

        $filename = ($submission['public_title'] ?? 'LEP') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new XlsxWriter($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ]);
    }

    public function exportRevisionHistoryList(int $submissionId, int $libId, int $implAgency, string $fileType = 'xlsx'): StreamedResponse
    {
        $submission = $this->getSubmissionDetails($submissionId);
        $sublib = SubmissionLib::where('lib_id', $libId)->first();

        $rev = $this->getRevisionHistory($submissionId, $implAgency);

        $templatePath = public_path('template/Revision History.xlsx');
        $reader = new XlsxReader();
        $reader->setLoadSheetsOnly(["Sheet 1", "Revision History"]);
        $spreadsheet = $reader->load($templatePath);
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->getCell('B5')->setValue($submission['public_title'] ?? '');
        $sheet->getCell('B6')->setValue($submission['program_title'] ?? '');
        $sheet->getCell('B7')->setValue($submission['leader_label'] ?? '');
        $sheet->getCell('C6')->setValue($submission['implementing_agency'] ?? '');
        $sheet->getCell('C8')->setValue('Yr___' . ($sublib?->cyear ?? '') . '___');

        $entries = [];
        $i = 1;
        foreach ($rev as $row) {
            $entries[] = [$i++, $row['description'] ?? '', $row['date_created'] ?? '', $row['name'] ?? ''];
        }
        $sheet->fromArray($entries, null, 'A10');

        $filename = 'Revision History ' . (($submission['public_title'] ?? 'LEP') . '.xlsx');

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new XlsxWriter($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ]);
    }

    // ---- Helpers (mirrors your Joomla internals) ----

    public function getSubEquipStatus(int $submissionId): array
    {
        $row = Submissions::query()
            ->leftJoin('utxvj_pm_statuses as s', 's.status_id', '=', 'utxvj_pm_submissions.equipment_status')
            ->leftJoin('utxvj_pm_statuses as sf', 'sf.status_id', '=', 'utxvj_pm_submissions.fund_released_status')
            ->leftJoin('utxvj_pm_submission_list_equipment_purchased as lep', 'lep.lep_id', '=', 'utxvj_pm_submissions.lep_id')
            ->where('utxvj_pm_submissions.submission_id', $submissionId)
            ->first([
                'utxvj_pm_submissions.equipment_status',
                'utxvj_pm_submissions.fund_released_status',
                'utxvj_pm_submissions.request_for_resubmission',
                'sf.title as status_fund_title',
                'utxvj_pm_submissions.lep_id',
                's.title as status_title',
                's.legend as legend',
                'lep.remarks as remarks',
            ]);

        return $row ? $row->toArray() : [
            'equipment_status' => null,
            'fund_released_status' => null,
            'lep_id' => null,
        ];
    }

    private function insertRevisionHistorySnapshot(int $userId, int $submissionId, int $libId, int $implAgency, int $action, string $description): void
    {
        $snapshot = $this->getLibLepData($submissionId, $libId, $implAgency, true);

        EquipmentRevisionLog::create([
            'submission_id' => $submissionId,
            'lib_id' => $libId,
            'implementing_agency' => $implAgency,
            'action' => $action,
            'description' => $description,
            'user_id' => $userId,
            'jsondata' => json_encode($snapshot),
            'date_created' => now(),
        ]);
    }

    private function getLibLepData(int $submissionId, int $libId, int $implAgency, bool $includeExtra = false): array
    {
        $submission = $this->getSubmissionDetails($submissionId);
        $sublib = SubmissionLib::where('lib_id', $libId)->first();

        $libItems = $this->getLibItemsCo($libId, $implAgency, $submissionId)['libitemlist'] ?? [];

        $liblep = [];
        foreach ($libItems as $item) {
            // In your Joomla, you merged LIB item with AEP list
            $aep = SubmissionLibEquipment::query()
                ->leftJoin('utxvj_pm_agencies as a', 'a.agency_id', '=', 'utxvj_pm_submission_lib_equipments.location_equipment')
                ->where('utxvj_pm_submission_lib_equipments.implementing_agency', $implAgency)
                ->where('utxvj_pm_submission_lib_equipments.lib_id', $libId)
                ->where('utxvj_pm_submission_lib_equipments.lib_item_id', $item->lib_item_id)
                ->get([
                    'utxvj_pm_submission_lib_equipments.*',
                    DB::raw('a.title as location'),
                ]);

            if ($aep->count() > 0) {
                foreach ($aep as $idx => $a) {
                    $liblep[] = [
                        'location' => $a->location,
                        'co_quantity' => $item->co_quantity ?? null,
                        'co_description' => $item->co_description ?? null,
                        'co_amount' => $item->amount ?? null,
                        'aep_quantity' => $a->aep_quantity ?? null,
                        'aep_description' => $a->aep_description ?? null,
                        'aa_unitcost' => $a->aa_unitcost ?? null,
                        'aa_totalcost' => $a->aa_totalcost ?? null,
                        'serial_number' => $a->serial_number ?? null,
                        'date_acquired' => $a->date_acquired ?? null,
                        'inv_controlno' => $a->inv_controlno ?? null,
                        'item_condition' => $a->item_condition ?? null,
                        'sentinel_value' => $idx !== 0 ? '**' : '',
                    ];
                }
            }
        }

        $data = [
            'submissiondetails' => $submission,
            'sublibdetails' => $sublib?->toArray(),
            'liblep' => $liblep,
        ];

        if ($includeExtra) {
            $data['uploaded_list'] = $this->getUploadedSupplementariesByLib($libId, $implAgency, $submissionId)['uploaded_list'] ?? [];
        }

        return $data;
    }

    private function getSubmissionDetails(int $submissionId): array
    {
        // Replace with your real joins (submission_data, user_data, agencies, etc.)
        $sub = Submissions::where('submission_id', $submissionId)->first();
        return [
            'submission_id' => $submissionId,
            'public_title' => $sub?->public_title ?? '',
            'program_title' => $sub?->program_title ?? '',
            'leader' => $sub?->leader ?? '',
            'leader_label' => ($sub?->leader ?? ''),
            'implementing_agency' => $sub?->implementing_agency ?? '',
        ];
    }

    private function verifyIfTotalAmountLEPIsValid(int $libId, int $implAgency): array
    {
        // Replace with your real totals:
        // total_lib = sum(lib items amount) vs total_aep = sum(actual equipment totalcost)
        $totalLib = (float) SubmissionLibItems::where('lib_id', $libId)
            ->where('item', 3)
            ->sum(DB::raw('COALESCE(amount,0)'));

        $totalAep = (float) SubmissionLibEquipment::where('lib_id', $libId)
            ->where('implementing_agency', $implAgency)
            ->sum(DB::raw('COALESCE(aa_totalcost,0)'));

        return [
            'total_lib' => $totalLib,
            'total_aep' => $totalAep,
            'result' => $totalLib >= $totalAep,
        ];
    }

    private function verifyUploadedSuppIfComplete(int $libId, int $implAgency): array
    {
        // Keep your “must have X required supplementaries” rule here.
        // Example: require all supplementaries for form_id=1 except supplementary_id=30
        $required = Supplementary::where('form_id', 1)->where('supplementary_id', '!=', 30)->orderBy('ordering')->get();
        $uploaded = SubmissionEquipmentSupplementary::where('lib_id', $libId)->where('implementing_agency', $implAgency)->get();

        $missing = [];
        foreach ($required as $req) {
            $exists = $uploaded->firstWhere('supplementary_id', $req->supplementary_id);
            // your Joomla special case: supplementary_id 26 auto-pass
            if (!$exists && (int)$req->supplementary_id !== 26) {
                $missing[] = $req->title;
            }
        }

        return [
            'result' => count($missing) === 0,
            'missing' => $missing,
        ];
    }

    private function getImplementingAgencyByLibId(int $libId): array
    {
        return SubmissionLibItems::query()
            ->leftJoin('utxvj_pm_agencies as a', 'a.agency_id', '=', 'utxvj_pm_submission_lib_items.counterpart_dost')
            ->where('utxvj_pm_submission_lib_items.lib_id', $libId)
            ->where('utxvj_pm_submission_lib_items.counterpart_agency_id', 0)
            ->distinct()
            ->get([
                DB::raw('a.title as implementing_agency'),
                'utxvj_pm_submission_lib_items.lib_id',
                'utxvj_pm_submission_lib_items.counterpart_dost',
            ])->toArray();
    }

    private function getRoleId($user): int
    {
        // Replace with YOUR real role relation.
        // Example: utxvj_pm_user_roles pivot table. If you already store role_id directly, just return that.
        return (int) DB::table('utxvj_pm_user_roles')->where('user_id', $user->id)->value('role_id') ?: 0;
    }

    public function getSupplementaryTypes()
    {
        return \DB::table('utxvj_pm_supplementaries')
            ->select('supplementary_id as id', 'title')
            ->where('enabled', 1)
            ->orderBy('ordering')
            ->get();
    }


}
