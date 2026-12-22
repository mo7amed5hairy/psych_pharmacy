@extends('layouts.app')

@section('title', 'إضافة الأدوية - إدارة التموين الطبي')
@section('page-title', 'أدوية إدارة التموين الطبي')
@section('page-subtitle', 'إضافة وعرض أصناف التموين الطبي')

@section('content')
    <div class="card p-5 mb-5">
        <form id="msItemForm" method="POST" action="{{ route('medical-supply.items.store') }}">
            @csrf
            <input type="hidden" name="_method" id="msFormMethod" value="POST">

            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <div class="md:col-span-2">
                    <label class="label">الصنف <span class="text-rose-500">*</span></label>
                    <textarea name="item_name" id="msItemName" class="input" rows="3" required
                        placeholder="اكتب اسم الصنف">{{ old('item_name') }}</textarea>
                </div>
                <div>
                    <label class="label">الوحدة</label>
                    <select name="unit" id="msUnit" class="input">
                        <option value="">اختر الوحدة</option>
                        @foreach($unitTypes as $unitType)
                            <option value="{{ $unitType->name }}" {{ old('unit') === $unitType->name ? 'selected' : '' }}>{{ $unitType->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">نوع المخزون</label>
                    <input type="text" name="stock_type" id="msStockType" class="input" value="{{ old('stock_type') }}" placeholder="مثال: أقراص / محاليل">
                </div>

                <div>
                    <label class="label">البيان <span class="text-rose-500">*</span></label>
                    <select name="statement" id="msStatement" class="input" required>
                        <option value="">اختر البيان</option>
                        <option value="محلي" {{ old('statement') === 'محلي' ? 'selected' : '' }}>محلي (5%)</option>
                        <option value="مستورد" {{ old('statement') === 'مستورد' ? 'selected' : '' }}>مستورد (7%)</option>
                    </select>
                </div>
                <div>
                    <label class="label">القيمة المضافة</label>
                    <div class="input flex items-center justify-between bg-slate-100 text-slate-700 font-bold cursor-not-allowed" style="background:#e2e8f0; border-color:#94a3b8;">
                        <span>14%</span>
                        <span class="text-xs text-slate-500">ثابتة</span>
                    </div>
                    <input type="hidden" name="vat_percent" id="msVat" value="14">
                </div>
                <div>
                    <label class="label">سعر الوحدة <span class="text-rose-500">*</span></label>
                    <input type="number" name="unit_price" id="msUnitPrice" class="input" step="0.0001" min="0" value="{{ old('unit_price') }}" required placeholder="0.00">
                </div>
                <div>
                    <label class="label">السعر النهائي</label>
                    <input type="text" id="msFinalPricePreview" class="input bg-emerald-50 font-bold text-emerald-800" readonly placeholder="يتم الحساب تلقائياً">
                </div>

                <div>
                    <label class="label">البونص (اختياري)</label>
                    <input type="text" name="bonus" id="msBonus" class="input" value="{{ old('bonus') }}" placeholder="اختياري">
                </div>
                <div>
                    <label class="label">المكان أو القسم</label>
                    <input type="text" name="department" id="msDepartment" class="input" value="{{ old('department') }}" placeholder="مثال: الأورام">
                </div>
            </div>

            <div class="mt-4 flex gap-2 justify-end">
                <button type="button" onclick="resetMsForm()" class="btn btn-ghost">إلغاء</button>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> حفظ الصنف
                </button>
            </div>
        </form>
    </div>

    <div class="card p-5">
        <div class="flex items-center justify-between mb-3 flex-wrap gap-2">
            <h3 class="font-extrabold text-slate-900">قائمة أصناف التموين الطبي</h3>
            <div class="flex items-center gap-2 flex-wrap">
                <button type="button" onclick="printMedicalSupply(true)" class="btn btn-primary text-sm">
                    <i class="fas fa-file-pdf"></i> تصدير PDF
                </button>
                <button type="button" onclick="printMedicalSupply(false)" class="btn btn-ghost text-sm" style="border:1px solid #cbd5e1;">
                    <i class="fas fa-print"></i> طباعة
                </button>
                <label class="text-sm font-semibold text-slate-600 mr-2">ترتيب:</label>
                <select id="msSort" class="input" style="width:auto; min-width:140px;">
                    <option value="az">أ - ي (A-Z)</option>
                    <option value="za">ي - أ (Z-A)</option>
                </select>
            </div>
        </div>
        <div class="table-wrap">
            <table class="data data-table" id="msItemsTable">
                <thead>
                    <tr>
                        <th>الصنف</th>
                        <th>الوحدة</th>
                        <th>البيان</th>
                        <th>القيمة المضافة</th>
                        <th>سعر الوحدة</th>
                        <th>نوع المخزون</th>
                        <th>السعر النهائي</th>
                        <th>البونص</th>
                        <th>المكان أو القسم</th>
                        <th>الشهر</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $item)
                        <tr data-id="{{ $item->id }}"
                            data-item-name="{{ e($item->item_name) }}"
                            data-unit="{{ e($item->unit) }}"
                            data-statement="{{ e($item->statement) }}"
                            data-vat="{{ $item->vat_percent }}"
                            data-unit-price="{{ $item->unit_price }}"
                            data-final-price="{{ $item->final_price }}"
                            data-stock-type="{{ e($item->stock_type) }}"
                            data-bonus="{{ e($item->bonus) }}"
                            data-department="{{ e($item->department) }}"
                            data-supply-month="{{ e($item->display_supply_month) }}">
                            <td class="font-semibold whitespace-pre-wrap">{{ $item->item_name }}</td>
                            <td>{{ $item->unit ?: '-' }}</td>
                            <td>
                                @if($item->statement === 'مستورد')
                                    <span class="pill pill-amber">مستورد (7%)</span>
                                @elseif($item->statement === 'محلي')
                                    <span class="pill pill-green">محلي (5%)</span>
                                @elseif($item->statement === 'شام-بونص')
                                    <span class="pill pill-violet">شام-بونص</span>
                                @else
                                    <span class="pill pill-blue">{{ $item->statement ?: '-' }}</span>
                                @endif
                            </td>
                            <td>{{ rtrim(rtrim(number_format((float)$item->vat_percent, 2), '0'), '.') }}%</td>
                            <td>{{ rtrim(rtrim(number_format((float)$item->unit_price, 4), '0'), '.') }}</td>
                            <td>{{ $item->stock_type ?: '-' }}</td>
                            <td class="font-bold text-emerald-700">{{ rtrim(rtrim(number_format((float)$item->final_price, 4), '0'), '.') }}</td>
                            <td>{{ $item->bonus ?: '-' }}</td>
                            <td>{{ $item->department ?: '-' }}</td>
                            <td>{{ $item->display_supply_month ?: '-' }}</td>
                            <td>
                                <div class="flex gap-2">
                                    <button type="button" class="btn btn-ghost" onclick="editMsItem(this)" title="تعديل">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form method="POST" action="{{ route('medical-supply.items.destroy', $item) }}" class="inline delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" onclick="confirmDelete(this)" class="btn btn-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function msCommission(statement) {
        if (statement === 'محلي') return 5;
        if (statement === 'مستورد') return 7;
        return 0;
    }

    function calcMsFinal() {
        const unit = parseFloat(document.getElementById('msUnitPrice').value || '0');
        const statement = document.getElementById('msStatement').value;
        const vat = parseFloat(document.getElementById('msVat').value || '14');
        const commission = msCommission(statement);
        if (!unit || !statement) {
            document.getElementById('msFinalPricePreview').value = '';
            return;
        }
        const total = unit + (unit * commission / 100) + (unit * vat / 100);
        document.getElementById('msFinalPricePreview').value = total.toFixed(4).replace(/\.?0+$/, '');
    }

    document.getElementById('msUnitPrice').addEventListener('input', calcMsFinal);
    document.getElementById('msStatement').addEventListener('change', calcMsFinal);

    function editMsItem(btn) {
        const row = btn.closest('tr');
        document.getElementById('msItemName').value = row.dataset.itemName || '';
        const unitSelect = document.getElementById('msUnit');
        const unitVal = row.dataset.unit || '';
        if (unitVal && !Array.from(unitSelect.options).some(o => o.value === unitVal)) {
            const opt = document.createElement('option');
            opt.value = unitVal;
            opt.textContent = unitVal + ' (قيمة حالية)';
            opt.dataset.temp = '1';
            unitSelect.appendChild(opt);
        }
        unitSelect.value = unitVal;
        document.getElementById('msStatement').value = row.dataset.statement || '';
        document.getElementById('msVat').value = row.dataset.vat || '14';
        document.getElementById('msUnitPrice').value = row.dataset.unitPrice || '';
        document.getElementById('msStockType').value = row.dataset.stockType || '';
        document.getElementById('msBonus').value = row.dataset.bonus || '';
        document.getElementById('msDepartment').value = row.dataset.department || '';
        document.getElementById('msItemForm').action = '{{ url('/medical-supply/items') }}/' + row.dataset.id;
        document.getElementById('msFormMethod').value = 'PUT';
        document.querySelector('#msItemForm button[type="submit"]').innerHTML = '<i class="fas fa-save"></i> تحديث الصنف';
        calcMsFinal();
        document.getElementById('msItemForm').scrollIntoView({ behavior: 'smooth' });
        document.getElementById('msItemName').focus();
    }

    function resetMsForm() {
        document.getElementById('msItemForm').reset();
        const unitSelect = document.getElementById('msUnit');
        Array.from(unitSelect.options).forEach(o => { if (o.dataset.temp === '1') o.remove(); });
        document.getElementById('msItemForm').action = '{{ route('medical-supply.items.store') }}';
        document.getElementById('msFormMethod').value = 'POST';
        document.getElementById('msVat').value = '14';
        document.getElementById('msFinalPricePreview').value = '';
        document.querySelector('#msItemForm button[type="submit"]').innerHTML = '<i class="fas fa-save"></i> حفظ الصنف';
    }

    function escHtml(v) {
        return String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
    }
    function fmtNum(v, decimals) {
        const n = parseFloat(v);
        if (isNaN(n)) return '';
        return n.toFixed(decimals).replace(/\.0+$/,'').replace(/(\.\d*?)0+$/,'$1').replace(/\.$/,'');
    }
    function printMedicalSupply(autoPrint) {
        let rowNodes;
        if (window.msItemsDt) {
            rowNodes = window.msItemsDt.rows({ search: 'applied', order: 'applied' }).nodes().toArray();
        } else {
            rowNodes = Array.from(document.querySelectorAll('#msItemsTable tbody tr'));
        }
        const items = rowNodes.map(r => ({
            item_name: r.dataset.itemName || '',
            unit: r.dataset.unit || '',
            statement: r.dataset.statement || '',
            vat_percent: r.dataset.vat || '',
            unit_price: r.dataset.unitPrice || '',
            final_price: r.dataset.finalPrice || '',
            stock_type: r.dataset.stockType || '???? ??? ?????',
            department: r.dataset.department || '',
            supply_month: r.dataset.supplyMonth || '',
        }));

        // group by stock type preserving order of appearance, then by department
        const stockOrder = [];
        const stockMap = {};
        items.forEach(it => {
            const st = it.stock_type || '???? ??? ?????';
            const dept = it.department || '';
            if (!stockMap[st]) { stockMap[st] = { month: it.supply_month || '', depts: [], deptMap: {} }; stockOrder.push(st); }
            if (!stockMap[st].deptMap[dept]) {
                const g = { department: dept, items: [] };
                stockMap[st].deptMap[dept] = g;
                stockMap[st].depts.push(g);
            }
            stockMap[st].deptMap[dept].items.push(it);
            if (!stockMap[st].month && it.supply_month) stockMap[st].month = it.supply_month;
        });

        let html = `<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>????? ????? ??????? ?????</title>
        <style>
            body{font-family:Tahoma,Arial,sans-serif;direction:rtl;margin:16px;color:#111;font-size:12px}
            h1,h2,h3{margin:0}.group{margin-bottom:18px;page-break-inside:avoid}
            .group-head{display:flex;justify-content:space-between;align-items:flex-end;margin:10px 0 6px}
            .stock-type{font-size:22px;font-weight:700}.month{font-size:14px;color:#444}
            .dept{font-size:16px;font-weight:700;margin:6px 0;text-align:right}
            table{width:100%;border-collapse:collapse;table-layout:fixed}
            th,td{border:1px solid #444;padding:4px 6px;vertical-align:middle}
            th{background:#f3f4f6;font-weight:700;text-align:center} td{text-align:center;word-wrap:break-word}
            td.name{text-align:right}.col-m{width:42px}.col-unit{width:85px}.col-statement{width:85px}.col-vat{width:85px}.col-unit-price{width:100px}.col-final{width:100px}
            .toolbar{margin-bottom:12px;display:flex;gap:8px}.btn{padding:8px 14px;border:1px solid #888;background:#f8fafc;cursor:pointer;border-radius:6px;font-size:13px}
            @media print{.toolbar{display:none!important}body{margin:6mm}@page{size:A4 landscape;margin:8mm}}
        </style></head><body>
        <div class="toolbar"><button class="btn" onclick="window.print()">????? / ??? PDF</button><button class="btn" onclick="window.close()">?????</button></div>`;

        stockOrder.forEach(st => {
            const stg = stockMap[st];
            html += `<div class="group"><div class="group-head"><div class="stock-type">${escHtml(st)}</div><div class="month">${escHtml(stg.month||'')}</div></div>`;
            stg.depts.forEach(g => {
                if (g.department) html += `<div class="dept">${escHtml(g.department)}</div>`;
                html += `<table><thead><tr>
                    <th class="col-final">??? ?????<br>?.?</th>
                    <th class="col-unit-price">??? ??????</th>
                    <th class="col-vat">????<br>?????</th>
                    <th class="col-statement">??????</th>
                    <th class="col-unit">??????</th>
                    <th>?????</th>
                    <th class="col-m">?</th>
                </tr></thead><tbody>`;
                g.items.forEach((it, idx) => {
                    const vat = (parseFloat(it.vat_percent) > 0) ? '???' : '';
                    html += `<tr>
                        <td>${escHtml(fmtNum(it.final_price,2))}</td>
                        <td>${escHtml(fmtNum(it.unit_price,4))}</td>
                        <td>${vat}</td>
                        <td>${escHtml(it.statement)}</td>
                        <td>${escHtml(it.unit)}</td>
                        <td class="name">${escHtml(it.item_name)}</td>
                        <td>${idx+1}</td>
                    </tr>`;
                });
                html += `</tbody></table>`;
            });
            html += `</div>`;
        });

        html += `<script>${autoPrint ? "window.addEventListener('load',function(){window.print();});" : ""}<\/script></body></html>`;
        const w = window.open('', '_blank');
        if (!w) { alert('???? ?????? ???? ??????? ???????? ???????.'); return; }
        w.document.open();
        w.document.write(html);
        w.document.close();
    }

    document.addEventListener('DOMContentLoaded', function () {
        calcMsFinal();
        if (!window.$ || !$.fn.DataTable) return;
        var tableEl = document.getElementById('msItemsTable');
        if ($.fn.DataTable.isDataTable(tableEl)) return;
        window.msItemsDt = $(tableEl).DataTable({
            responsive: false,
            pageLength: 25,
            order: [[0, 'asc']],
            columnDefs: [
                { orderable: false, targets: [10] }
            ],
            language: {
                search: "بحث:",
                lengthMenu: "عرض _MENU_",
                info: "عرض _START_ إلى _END_ من _TOTAL_",
                paginate: { first: "الأول", last: "الأخير", next: "التالي", previous: "السابق" },
                zeroRecords: "لا توجد نتائج"
            }
        });

        var sort = document.getElementById('msSort');
        sort.addEventListener('change', function () {
            window.msItemsDt.order([0, this.value === 'za' ? 'desc' : 'asc']).draw();
        });
    });
</script>
@endpush