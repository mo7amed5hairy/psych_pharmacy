<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تصدير أصناف التموين الطبي</title>
    <style>
        body {
            font-family: Tahoma, Arial, sans-serif;
            direction: rtl;
            margin: 16px;
            color: #111;
            font-size: 12px;
        }

        h1,
        h2,
        h3 {
            margin: 0;
        }

        .page-title {
            text-align: center;
            margin-bottom: 8px;
            font-size: 20px;
            font-weight: 700;
        }

        .group {
            margin-bottom: 18px;
            page-break-inside: avoid;
        }

        .group-head {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            margin: 10px 0 6px;
            text-align: center;
        }

        .dept-title {
            font-size: 22px;
            font-weight: 700;
            text-align: center;
            margin: 10px 0 2px;
            page-break-after: avoid;
        }

        .stock-type {
            font-size: 17px;
            font-weight: 700;
            text-align: center;
        }

        .month {
            font-size: 14px;
            color: #444;
            margin-top: 4px;
            text-align: center;
        }

        .dept {
            font-size: 16px;
            font-weight: 700;
            margin: 10px 0 6px;
            text-align: center;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        th,
        td {
            border: 1px solid #444;
            padding: 4px 6px;
            vertical-align: middle;
        }

        th {
            background: #f3f4f6;
            font-weight: 700;
            text-align: center;
        }

        td {
            text-align: center;
            word-wrap: break-word;
        }

        td.name {
            text-align: right;
        }

        .col-m {
            width: 42px;
        }

        .col-unit {
            width: 85px;
        }

        .col-statement {
            width: 85px;
        }

        .col-vat {
            width: 85px;
        }

        .col-unit-price {
            width: 100px;
        }

        .col-final {
            width: 100px;
        }

        .toolbar {
            margin-bottom: 12px;
            display: flex;
            gap: 8px;
        }

        .btn {
            padding: 8px 14px;
            border: 1px solid #888;
            background: #f8fafc;
            cursor: pointer;
            border-radius: 6px;
            font-size: 13px;
        }

        @media print {
            .toolbar {
                display: none !important;
            }

            body {
                margin: 6mm;
            }

            @page {
                size: A4 landscape;
                margin: 8mm;
            }
        }
    </style>
</head>

<body>
    <div class="toolbar">
        <button class="btn" onclick="window.print()">طباعة / حفظ PDF</button>
        <a class="btn" href="{{ route('medical-supply.items.index') }}"
            style="text-decoration:none;color:inherit;">رجوع</a>
    </div>

    @php
        // Department/store title first, then the stock type (unit) under it.
        $byDeptFirst = $items->groupBy(function ($item) {
            return trim((string) $item->department);
        });
    @endphp

    @foreach($byDeptFirst as $dept => $deptItems)
        <div class="group">
            @if($dept !== '')
                <div class="dept-title">{{ $dept }}</div>
            @endif

            @foreach($deptItems->groupBy(fn ($item) => $item->derived_stock_type ?: '----') as $stockType => $stockItems)
                @php $month = $stockItems->first()?->display_supply_month ?: ''; @endphp
                <div class="group-head">
                    <div class="stock-type">{{ $stockType }}</div>
                    <div class="month">{{ $month }}</div>
                    <div class="month">-------</div>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th class="col-final">سعر نهائى<br>ج.م</th>
                            <th class="col-unit-price">سعر الوحدة</th>
                            <th class="col-vat">قيمة<br>مضافة</th>
                            <th class="col-statement">البيان</th>
                            <th class="col-unit">الوحدة</th>
                            <th>الصنف</th>
                            <th class="col-m">م</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stockItems as $i => $item)
                            <tr>
                                <td>{{ rtrim(rtrim(number_format((float) $item->final_price, 2), '0'), '.') }}</td>
                                <td>{{ rtrim(rtrim(number_format((float) $item->unit_price, 4), '0'), '.') }}</td>
                                <td>{{ ((float) $item->vat_percent > 0) ? 'نعم' : '' }}</td>
                                <td>{{ $item->statement ?: '' }}</td>
                                <td>{{ $item->unit ?: '' }}</td>
                                <td class="name">{{ $item->item_name }}</td>
                                <td>{{ $i + 1 }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endforeach
        </div>
    @endforeach

    <script>
        @if($autoPrint)
            window.addEventListener('load', function () { window.print(); });
        @endif
    </script>
</body>

</html>