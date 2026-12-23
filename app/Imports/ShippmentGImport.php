<?php

namespace App\Imports;

use App\Models\ShipG;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;

class ShippmentGImport implements ToCollection
{
    public function collection(Collection $rows): void
    {
        $columns = ['unicode', 'pod', 'spec', 'size', 'heat no', 'Attribute', 'so'];
        $header = $rows->first();
        $actual = $header ? $header->take(7)->map(fn ($value) => trim((string) $value))->all() : [];
        if ($actual !== $columns) {
            throw ValidationException::withMessages(['file' => 'Kolom Excel harus: unicode, pod, spec, size, heat no, Attribute, so.']);
        }
        $customerHeader = trim((string) ($header[7] ?? ''));
        if ($customerHeader !== '' && $customerHeader !== 'customer') {
            throw ValidationException::withMessages(['file' => 'Kolom kedelapan Excel harus bernama customer.']);
        }

        $records = [];
        foreach ($rows->skip(1) as $index => $row) {
            $values = [];
            foreach ($columns as $columnIndex => $column) {
                $values[$column] = trim((string) ($row[$columnIndex] ?? ''));
            }
            if ($customerHeader === 'customer') {
                $values['customer'] = trim((string) ($row[7] ?? ''));
            }
            if (implode('', $values) === '') {
                continue;
            }
            $rules = [];
            foreach ($columns as $column) {
                $rules[$column] = ['required', 'string', $column === 'spec' ? 'max:4000' : 'max:255'];
            }
            $rules['customer'] = ['nullable', 'string', 'max:255'];
            if (Validator::make($values, $rules)->fails()) {
                throw ValidationException::withMessages(['file' => 'Data tidak lengkap atau terlalu panjang pada baris '.($index + 1).'.']);
            }
            $records[] = $values;
        }
        if (!$records) {
            throw ValidationException::withMessages(['file' => 'File tidak memiliki data Shipment G.']);
        }
        DB::transaction(function () use ($records) {
            foreach ($records as $record) {
                ShipG::create($record);
            }
        });
    }
}
