<?php

namespace App\Services\Equipment;

use Illuminate\Support\Facades\DB;
use App\Models\SubmissionData;
use App\Models\BudgetObligation;
use App\Models\BudgetRelease;

class OrsDvService
{
    public function getLibYears(int $submissionId): array
    {
        return DB::table('utxvj_pm_submission_lib')
            ->where('submission_id', $submissionId)
            ->select('lib_id', 'cyear')
            ->orderBy('lib_id')
            ->get()
            ->toArray();
    }

    public function getAgencies(int $submissionId): array
    {
        $sd = SubmissionData::where('submission_id', $submissionId)
            ->select('implementing_agency_id', 'co_implementing_agency_ids')
            ->first();

        if (!$sd) {
            return [['id' => 0, 'title' => 'DOST']];
        }

        $ids = [];

        if (!empty($sd->implementing_agency_id)) {
            $ids[] = (int)$sd->implementing_agency_id;
        }

        if (!empty($sd->co_implementing_agency_ids)) {
            $more = collect(explode(',', $sd->co_implementing_agency_ids))
                ->map(fn($v) => (int)trim($v))
                ->filter(fn($v) => $v > 0)
                ->values()
                ->all();
            $ids = array_merge($ids, $more);
        }

        $ids = array_values(array_unique($ids));

        $agencies = DB::table('utxvj_pm_agencies')
            ->whereIn('agency_id', $ids)
            ->selectRaw('agency_id as id, title')
            ->orderBy('title')
            ->get()
            ->toArray();

        return collect([['id' => 0, 'title' => 'DOST']])
            ->concat($agencies)
            ->values()
            ->all();
    }

    /**
     * SUMMARY: per agency totals
     * Approved = sum LIB items (or your approved budget source)
     * Obligated = sum ORS obligations
     * Unobligated = Approved - Obligated
     */
    public function getOrsSummaryByYear(int $submissionId, int $libId, int $agencyId): array
    {
        // Approved budget (adjust query if your approved budget source is different)
        $approvedByAgency = DB::table('utxvj_pm_submission_lib_items as li')
            ->join('utxvj_pm_submission_lib as l', 'l.lib_id', '=', 'li.lib_id')
            ->where('l.submission_id', $submissionId)
            ->where('li.lib_id', $libId)
            ->when($agencyId > 0, fn($q) => $q->where('li.agency_id', $agencyId))
            ->groupBy('li.agency_id')
            ->selectRaw('li.agency_id, SUM(COALESCE(li.amount,0) + COALESCE(li.co_amount,0)) as approved')
            ->get();

        $obligatedByAgency = BudgetObligation::query()
            ->where('submission_id', $submissionId)
            ->where('lib_id', $libId)
            ->when($agencyId > 0, fn($q) => $q->where('agency_id', $agencyId))
            ->groupBy('agency_id')
            ->selectRaw('agency_id, SUM(amount) as obligated')
            ->get();

       $agencyIds = collect($approvedByAgency)->pluck('agency_id')
        ->merge(collect($obligatedByAgency)->pluck('agency_id'))
        ->unique()
        ->values()
        ->all();

        $agencies = DB::table('utxvj_pm_agencies')
        ->whereIn('agency_id', $agencyIds)
        ->select('agency_id', 'title')
        ->get()
        ->keyBy('agency_id');

        $mapApproved = $approvedByAgency->keyBy('agency_id');
        $mapObligated = $obligatedByAgency->keyBy('agency_id');

        $rows = [];
        foreach ($mapApproved as $aid => $aRow) {
            $approved = (float)($aRow->approved ?? 0);
            $obligated = (float)($mapObligated[$aid]->obligated ?? 0);
            $unobligated = max(0, $approved - $obligated);

            $rows[] = [
                'agency_id' => (int)$aid,
                'agency' => ((int)$aid === 0) ? 'DOST' : ($agencies[$aid]->title ?? ('Agency ' . $aid)),
                'approved' => $approved,
                'obligated' => $obligated,
                'unobligated' => $unobligated,
            ];
        }

        // sort by agency title
        usort($rows, fn($x,$y) => strcmp($x['agency'], $y['agency']));

        return ['summary' => $rows];
    }

    public function getObligationsByYear(int $submissionId, int $libId, int $agencyId): array
    {
        $orsRows = BudgetObligation::query()
            ->where('submission_id', $submissionId)
            ->where('lib_id', $libId)
            ->when($agencyId > 0, fn($q) => $q->where('agency_id', $agencyId))
            ->orderBy('ors_id', 'desc')
            ->get();

        $orsIds = $orsRows->pluck('ors_id')->map(fn($v) => (int)$v)->all();

        $releasedMap = BudgetRelease::query()
            ->whereIn('ors_id', $orsIds)
            ->groupBy('ors_id')
            ->selectRaw('ors_id, SUM(amount) as released')
            ->pluck('released', 'ors_id'); // [ors_id => released]

        return $orsRows->map(function ($o) use ($releasedMap) {
            $released = (float)($releasedMap[(int)$o->ors_id] ?? 0);
            $unreleased = max(0, (float)$o->amount - $released);

            return [
                'ors_id' => (int)$o->ors_id,
                'ors_no' => $o->ors_no,
                'agency_id' => (int)$o->agency_id,
                'payee' => $o->payee,
                'obligated_amount' => (float)$o->amount,
                'unreleased' => $unreleased,
                'released' => $released,
            ];
        })->values()->all();
    }


    public function getAgencyDetails(int $submissionId, int $libId, int $agencyId): array
    {
        $agency = DB::table('utxvj_pm_agencies')
            ->where('agency_id', $agencyId)
            ->select('title')
            ->first();

        $sum = $this->getOrsSummaryByYear($submissionId, $libId, $agencyId);
        $row = $sum['summary'][0] ?? ['approved'=>0,'obligated'=>0,'unobligated'=>0];

        return [
            'agency_name' => $agency?->title ?? '',
            'unobligated' => (float)$row['unobligated'],
            'unobligated_text' => 'Unobligated: ' . number_format((float)$row['unobligated'], 2),
            'unobligated_formatted' => number_format((float)$row['unobligated'], 2),
        ];
    }

    public function createObligation(array $data): array
    {
        // Validate unobligated vs requested amount
        $details = $this->getAgencyDetails((int)$data['submission_id'], (int)$data['lib_id'], (int)$data['agency_id']);
        $unobligated = (float)$details['unobligated'];
        $amount = (float)$data['amount'];

        if ($amount > $unobligated) {
            return ['ok' => false, 'message' => 'Amount cannot be more than the unobligated amount.'];
        }

        // Create ORS No. (you can replace with your own format)
        $orsNo = 'ORS-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));

        $ors = BudgetObligation::create([
            'submission_id' => (int)$data['submission_id'],
            'lib_id' => (int)$data['lib_id'],
            'agency_id' => (int)$data['agency_id'],
            'ors_no' => $orsNo,
            'payee' => $data['payee'] ?? '',
            'office' => $data['office'] ?? '',
            'address' => $data['address'] ?? '',
            'particular' => $data['particular'] ?? '',
            'amount' => $amount,
        ]);

        return ['ok' => true, 'ors_id' => (int)$ors->ors_id];
    }

    public function getObligationDetails(int $orsId): array
    {
        $o = BudgetObligation::where('ors_id', $orsId)->first();

        if (!$o) return ['ok' => false, 'message' => 'ORS not found'];

        return [
            'ok' => true,
            'ors_id' => (int)$o->ors_id,
            'ors_no' => $o->ors_no,
            'payee' => $o->payee,
            'address' => $o->address,
            'particular' => $o->particular,
            'obligated_amount' => number_format((float)$o->amount, 2),
            'obligated_amount_raw' => (float)$o->amount,
        ];
    }

    public function createDisbursement(array $data): array
    {
        $o = BudgetObligation::where('ors_id', (int)$data['ors_id'])->first();
        if (!$o) return ['ok' => false, 'message' => 'ORS not found'];

        // ✅ released = SUM(DV.amount) for this ors_id
        $released = (float) BudgetRelease::where('ors_id', (int)$data['ors_id'])->sum('amount');

        $maxRelease = max(0, (float)$o->amount - $released);
        $amount = (float)$data['amount'];

        // ✅ optional epsilon to avoid floating issues
        $epsilon = 0.01;
        if ($amount - $maxRelease > $epsilon) {
            return ['ok' => false, 'message' => 'Amount cannot be more than the unreleased amount.'];
        }

        $dvNo = 'DV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));

        $dv = BudgetRelease::create([
            'submission_id' => (int)$data['submission_id'],
            'ors_id' => (int)$data['ors_id'],
            'dv_no' => $dvNo,
            'payee' => $data['payee'] ?? $o->payee,
            'address' => $data['address'] ?? $o->address,
            'particular' => $data['particular'] ?? $o->particular,
            'amount' => $amount,
        ]);

        // ✅ DO NOT update ORS amount (ORS amount is obligated amount!)
        return ['ok' => true, 'dv_id' => (int)$dv->dv_id];
    }


    public function getDvDetails(int $dvId): array
    {
        $dv = BudgetRelease::where('dv_id', $dvId)->first();
        if (!$dv) return ['ok' => false, 'message' => 'DV not found'];
        return $dv->toArray();
    }
}
