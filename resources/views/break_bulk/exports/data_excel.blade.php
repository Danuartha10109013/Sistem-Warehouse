<table>
    <thead>
        @if(!empty($tittleName))
        <tr>
            <th colspan="6" style="font-size: 13pt; font-weight: bold; text-align: left; background-color: #f1f5f9; color: #1e293b; border: 1px solid #000000;">
                DAFTAR DATA BREAK BULK - {{ $tittleName }}
            </th>
        </tr>
        @endif
        <tr>
            <th style="background-color: #135b9f; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">NO</th>
            <th style="background-color: #135b9f; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">Atribut</th>
            <th style="background-color: #135b9f; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">Weight (Kg)</th>
            <th style="background-color: #135b9f; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">Product</th>
            <th style="background-color: #135b9f; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">NO SO</th>
            <th style="background-color: #135b9f; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">Status</th>
        </tr>
    </thead>
    <tbody>
        @foreach($data as $index => $item)
        <tr>
            <td style="border: 1px solid #000000; text-align: center;">{{ $item->no_urut ?: ($index + 1) }}</td>
            <td style="border: 1px solid #000000;">{{ $item->atribut }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ (float) $item->weight }}</td>
            <td style="border: 1px solid #000000;">{{ $item->product }}</td>
            <td style="border: 1px solid #000000; text-align: center;">{{ $item->no_so ?: '-' }}</td>
            <td style="border: 1px solid #000000; text-align: center;">{{ ucfirst($item->status ?? 'pending') }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="2" style="background-color: #f1f5f9; font-weight: bold; border: 1px solid #000000;">Total ({{ number_format($totalItems) }} Atribut)</td>
            <td style="background-color: #f1f5f9; font-weight: bold; text-align: right; border: 1px solid #000000;">{{ (float) $totalWeight }}</td>
            <td colspan="3" style="background-color: #f1f5f9; font-weight: bold; border: 1px solid #000000;">({{ number_format($totalWeight / 1000, 2, ',', '.') }} Ton)</td>
        </tr>
    </tfoot>
</table>
