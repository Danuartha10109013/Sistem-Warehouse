<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class ShippmentGTemplate implements FromArray, WithColumnFormatting
{
    public function array(): array
    {
        return [['unicode', 'pod', 'spec', 'size', 'heat no', 'Attribute', 'so', 'customer']];
    }

    public function columnFormats(): array
    {
        return array_fill_keys(['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'], NumberFormat::FORMAT_TEXT);
    }
}
