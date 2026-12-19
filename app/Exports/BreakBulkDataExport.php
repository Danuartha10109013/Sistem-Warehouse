<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;

class BreakBulkDataExport implements FromView, ShouldAutoSize, WithColumnFormatting
{
    protected $data;
    protected $totalItems;
    protected $totalWeight;
    protected $search;
    protected $tittleName;

    public function __construct($data, $totalItems, $totalWeight, $search = null, $tittleName = null)
    {
        $this->data        = $data;
        $this->totalItems  = $totalItems;
        $this->totalWeight = $totalWeight;
        $this->search      = $search;
        $this->tittleName  = $tittleName;
    }

    public function view(): View
    {
        return view('break_bulk.exports.data_excel', [
            'data'        => $this->data,
            'totalItems'  => $this->totalItems,
            'totalWeight' => $this->totalWeight,
            'search'      => $this->search,
            'tittleName'  => $this->tittleName,
        ]);
    }

    public function columnFormats(): array
    {
        return [
            'C' => '#,##0.00',
        ];
    }
}
