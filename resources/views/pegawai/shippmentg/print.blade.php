<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shipping Mark G</title>
    <style>
        @page { size: 23.95cm 10.19cm; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 0; font-family: Arial, sans-serif; }
        .page { width: 23.95cm; height: 10.19cm; padding: .45cm 1.1cm 0; break-after: page; page-break-after: always; }
        .page:last-child { break-after: auto; page-break-after: auto; }
        .mark { width: 100%; height: 8.8cm; border: 2px solid #000; }
        .header { height: 1.05cm; border-bottom: 2px solid #000; text-align: center; font-size: 25px; font-weight: bold; line-height: 1cm; }
        .details { height: calc(100% - 1.05cm); display: flex; flex-direction: column; justify-content: space-between; padding: .13cm .16cm .25cm; font-size: 18px; }
        .details > div { overflow-wrap: anywhere; }
        .details--long { font-size: 11px; }
        .code { display: flex; justify-content: flex-end; text-align: right; margin-right: calc(20px - 0.3cm); overflow-wrap: anywhere; }
    </style>
</head>
<body>
    @foreach ($data as $item)
        <div class="page">
            <div class="mark">
                <div class="header">SHIPPING MARK</div>
                <div class="details{{ mb_strlen($item->spec) > 250 ? ' details--long' : '' }}">
                    <div class="unicode">{{ $item->unicode }}</div>
                    <div class="pod">{{ $item->pod }}</div>
                    <div class="spec">{{ $item->spec }}</div>
                    <div class="size">{{ $item->size }}</div>
                    <div class="heat-no">{{ $item->getAttribute('heat no') }}</div>
                    <div>{{ trim($item->customer ?? '') !== '' ? $item->customer : 'PT TATAMETAL LESTARI' }}</div>
                    <div>MADE IN INDONESIA</div>
                </div>
            </div>
            <small class="code" >{{ $item->getAttribute('Attribute') }} | {{ $item->so }}</small>
        </div>
    @endforeach
</body>
</html>
