<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class FinancialReportController extends Controller
{
    public function index(Request $request)
    {
        // TODO: replace these with real queries based on your submission / project
        $projectYears = [
            ['value' => 1, 'label' => 'Project Year 1'],
            ['value' => 2, 'label' => 'Project Year 2'],
            ['value' => 3, 'label' => 'Project Year 3'],
        ];

        $agencies = [
            ['value' => 1, 'label' => 'Batangas State University - Main'],
            ['value' => 2, 'label' => 'Batangas State University - Nasugbu'],
            // add more…
        ];

        // Budget Allocation - Itemized (view only)
        $budgetAllocationSummary = [
            'totalReleased'  => 1200000.00,
            'totalAllocated' => 900000.00,
            'items'          => [
                [
                    'id'             => 1,
                    'lddap_no'       => 'LDDAP-2025-01',
                    'particular'     => 'Supplies and Materials',
                    'amount'         => 150000.00,
                    'date_allocated' => '2025-01-20',
                ],
                [
                    'id'             => 2,
                    'lddap_no'       => 'LDDAP-2025-02',
                    'particular'     => 'Travel Expenses',
                    'amount'         => 80000.00,
                    'date_allocated' => '2025-03-15',
                ],
            ],
        ];

        // Project Expenses (history only – no add/edit)
        $projectExpenses = [
            [
                'id'               => 1,
                'expense_item'     => 'Travel Expenses',
                'total_obligation' => 30000.00,
                'amount'           => 15000.00,
                'date_from'        => '2025-01-01',
                'date_to'          => '2025-03-31',
                'status'           => 'Disbursement',
                'remarks'          => '1st quarter travel',
                'cost_type'        => 'Direct Cost',
                'created_at'       => '2025-04-01',
            ],
            [
                'id'               => 2,
                'expense_item'     => 'Supplies and Materials',
                'total_obligation' => 50000.00,
                'amount'           => 25000.00,
                'date_from'        => '2025-02-01',
                'date_to'          => '2025-04-30',
                'status'           => 'Accounts Payable',
                'remarks'          => 'Office supplies',
                'cost_type'        => 'Direct Cost',
                'created_at'       => '2025-05-10',
            ],
        ];

        // Financial Report (Form 8) – view only, single generated version
        $financialReport = [
            'type'      => 'Quarterly',      // from your FR type (Semester / Annual / Quarterly)
            'yearLabel' => 'Year 1',
            'rows'      => [
                [
                    'particulars'          => 'PERSONAL SERVICES (PS)',
                    'approved_budget'      => 200000.00,
                    'reprogrammed_budget'  => 0.00,
                    'releases_prev'        => 100000.00,
                    'releases_this'        => 50000.00,
                    'releases_to_date'     => 150000.00,
                    'disb_prev'            => 80000.00,
                    'disb_this'            => 20000.00,
                    'disb_to_date'         => 100000.00,
                    'accounts_payable'     => 20000.00,
                    'total_expenditures'   => 120000.00,
                    'unreleased_budget'    => 50000.00,
                    'unexpended_budget'    => 80000.00,
                ],
                [
                    'particulars'          => 'MAINTENANCE AND OTHER OPERATING EXPENSES (MOOE)',
                    'approved_budget'      => 300000.00,
                    'reprogrammed_budget'  => 0.00,
                    'releases_prev'        => 150000.00,
                    'releases_this'        => 50000.00,
                    'releases_to_date'     => 200000.00,
                    'disb_prev'            => 120000.00,
                    'disb_this'            => 30000.00,
                    'disb_to_date'         => 150000.00,
                    'accounts_payable'     => 20000.00,
                    'total_expenditures'   => 170000.00,
                    'unreleased_budget'    => 100000.00,
                    'unexpended_budget'    => 130000.00,
                ],
            ],
        ];

        return Inertia::render('Reports/FinanceReleases', [
            'projectYears'            => $projectYears,
            'agencies'                => $agencies,
            'budgetAllocationSummary' => $budgetAllocationSummary,
            'projectExpenses'         => $projectExpenses,
            'financialReport'         => $financialReport,
        ]);
    }
}
