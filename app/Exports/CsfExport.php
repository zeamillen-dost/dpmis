<?php
namespace App\Exports;

use App\Models\SubmissionCsf;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;

class CsfExport implements FromView
{
    protected $dateStart, $dateEnd, $type;

    public function __construct($dateStart, $dateEnd, $type)
    {
        $this->dateStart = $dateStart;
        $this->dateEnd   = $dateEnd;
        $this->type      = $type;
    }

    public function view(): View
    {
        $query = SubmissionCsf::query()
            ->whereBetween('date_submitted', [$this->dateStart, $this->dateEnd]);

        if ($this->type === 'quarterly') {
            // Apply your quarterly grouping logic
            $query->whereRaw('QUARTER(date_submitted) = QUARTER(?)', [$this->dateStart]);
        }

        return view('exports.csf', [
            'feedbacks' => $query->get(),
            'type'      => $this->type,
            'dateStart' => $this->dateStart,
            'dateEnd'   => $this->dateEnd,
        ]);
    }
}
