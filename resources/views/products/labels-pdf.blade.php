@php
    // Ukuran per preset kolom (mm): tinggi label, tinggi barcode, ukuran font nama & harga.
    $preset = [
        3 => ['height' => 38, 'barcode' => 13, 'name' => 8, 'price' => 11, 'code' => 7],
        4 => ['height' => 30, 'barcode' => 10, 'name' => 7, 'price' => 9.5, 'code' => 6.5],
        5 => ['height' => 25, 'barcode' => 8, 'name' => 6, 'price' => 8, 'code' => 5.5],
    ][$columns];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Label Barcode</title>
    <style>
        @page { margin: 8mm; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #0f172a; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        td {
            height: {{ $preset['height'] }}mm;
            border: 0.2mm dashed #cbd5e1;
            padding: 1.2mm 1.5mm;
            text-align: center;
            vertical-align: middle;
            overflow: hidden;
        }
        tr { page-break-inside: avoid; }
        .store { font-size: 5.5pt; color: #64748b; text-transform: uppercase; letter-spacing: 0.3pt; }
        .name { font-size: {{ $preset['name'] }}pt; font-weight: bold; line-height: 1.15; max-height: 2.4em; overflow: hidden; margin: 0.5mm 0; }
        .barcode { height: {{ $preset['barcode'] }}mm; width: 92%; }
        .code { font-size: {{ $preset['code'] }}pt; letter-spacing: 1pt; font-family: DejaVu Sans Mono, monospace; }
        .price { font-size: {{ $preset['price'] }}pt; font-weight: bold; color: #1e40af; margin-top: 0.5mm; }
    </style>
</head>
<body>
    <table>
        @foreach ($rows as $row)
            <tr>
                @foreach ($row as $label)
                    <td>
                        @if ($columns < 5)
                            <div class="store">{{ $storeName }}</div>
                        @endif
                        @if ($showName)
                            <div class="name">{{ \Illuminate\Support\Str::limit($label['product']->name, $columns === 3 ? 48 : 36) }}</div>
                        @endif
                        <img class="barcode" src="{{ $label['image'] }}" alt="">
                        <div class="code">{{ $label['product']->barcode }}</div>
                        @if ($showPrice)
                            <div class="price">{{ rupiah($label['product']->selling_price) }}</div>
                        @endif
                    </td>
                @endforeach
                @for ($i = count($row); $i < $columns; $i++)
                    <td style="border: none;"></td>
                @endfor
            </tr>
        @endforeach
    </table>
</body>
</html>
