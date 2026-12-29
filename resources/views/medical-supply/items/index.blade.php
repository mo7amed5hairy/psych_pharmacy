@extends('layouts.app')

@section('title', 'إضافة الأدوية - إدارة التموين الطبي')
@section('page-title', 'أدوية إدارة التموين الطبي')
@section('page-subtitle', 'إضافة وعرض أصناف التموين الطبي')

@section('content')
@php
    $msMonths = $items->pluck('display_supply_month')->filter()->unique()->values();
@endphp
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
                <div class="relative">
                    <label class="label">نوع الوحدة <span class="text-rose-500">*</span></label>
                    <input type="text" id="msUnitSearch" class="input" autocomplete="off" required
                        placeholder="ابحث أو أضف وحدة جديدة" value="{{ old('unit') }}" style="cursor:pointer;">
                    <input type="hidden" name="unit" id="msUnit" value="{{ old('unit') }}">
                    <div id="msUnitList"
                        class="absolute z-50 bg-white border rounded mt-1 max-h-48 overflow-auto hidden"
                        style="width:100%; box-shadow:0 4px 12px rgba(0,0,0,.15);"></div>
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
                    <label class="label">القيمة المضافة (اختياري)</label>
                    <input type="number" name="vat_percent" id="msVat" class="input" step="0.01" min="0"
                        value="{{ old('vat_percent') }}" placeholder="مثال: 14 (يعني 14%)">
                </div>
                <div>
                    <label class="label">سعر الوحدة <span class="text-rose-500">*</span></label>
                    <input type="number" name="unit_price" id="msUnitPrice" class="input" step="0.0001" min="0"
                        value="{{ old('unit_price') }}" required placeholder="0.00">
                </div>
                <div>
                    <label class="label">السعر النهائي</label>
                    <input type="text" id="msFinalPricePreview" class="input bg-emerald-50 font-bold text-emerald-800"
                        readonly placeholder="يتم الحساب تلقائياً">
                </div>

                <div>
                    <label class="label">البونص (اختياري)</label>
                    <input type="text" name="bonus" id="msBonus" class="input" value="{{ old('bonus') }}"
                        placeholder="اختياري">
                </div>
                <div class="relative">
                    <label class="label">المكان أو القسم</label>
                    <input type="text" id="msDepartmentSearch" class="input" autocomplete="off"
                        placeholder="ابحث أو أضف مخزن جديد" value="{{ old('department') }}" style="cursor:pointer;">
                    <input type="hidden" name="department" id="msDepartment" value="{{ old('department') }}">
                    <div id="msDepartmentList"
                        class="absolute z-50 bg-white border rounded mt-1 max-h-48 overflow-auto hidden"
                        style="width:100%; box-shadow:0 4px 12px rgba(0,0,0,.15);"></div>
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
                <button type="button" onclick="exportMedicalSupplyPdf()" class="btn btn-primary text-sm">
                    <i class="fas fa-file-pdf"></i> تصدير PDF
                </button>
                <button type="button" onclick="printMedicalSupply()" class="btn btn-ghost text-sm"
                    style="border:1px solid #cbd5e1;">
                    <i class="fas fa-print"></i> طباعة
                </button>
                <div class="relative" style="min-width:170px;">
                    <input type="text" id="msMonthSearch" class="input" placeholder="فلترة حسب الشهر (الكل)"
                        autocomplete="off" style="cursor:pointer;">
                    <div id="msMonthList" class="absolute z-50 bg-white border rounded mt-1 max-h-48 overflow-auto hidden"
                        style="width:100%; box-shadow:0 4px 12px rgba(0,0,0,.15);">
                        <div class="ms-month-option px-3 py-2 cursor-pointer hover:bg-slate-100 font-semibold" data-value="" style="cursor:pointer;">الكل</div>
                        @foreach($msMonths as $mth)
                            <div class="ms-month-option px-3 py-2 cursor-pointer hover:bg-slate-100" data-value="{{ $mth }}" style="cursor:pointer;">{{ $mth }}</div>
                        @endforeach
                    </div>
                </div>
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
                        <tr data-id="{{ $item->id }}" data-item-name="{{ e($item->item_name) }}"
                            data-unit="{{ e($item->unit) }}" data-statement="{{ e($item->statement) }}"
                            data-vat="{{ $item->vat_percent }}" data-unit-price="{{ $item->unit_price }}"
                            data-final-price="{{ $item->final_price }}" data-stock-type="{{ e($item->derived_stock_type) }}"
                            data-bonus="{{ e($item->bonus) }}" data-department="{{ e($item->department) }}"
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
                            <td>{{ rtrim(rtrim(number_format((float) $item->vat_percent, 2), '0'), '.') }}%</td>
                            <td>{{ rtrim(rtrim(number_format((float) $item->unit_price, 4), '0'), '.') }}</td>
                            <td>{{ $item->derived_stock_type ?: '-' }}</td>
                            <td class="font-bold text-emerald-700">
                                {{ rtrim(rtrim(number_format((float) $item->final_price, 4), '0'), '.') }}
                            </td>
                            <td>{{ $item->bonus ?: '-' }}</td>
                            <td>{{ $item->department ?: '-' }}</td>
                            <td>{{ $item->display_supply_month ?: '-' }}</td>
                            <td>
                                <div class="flex gap-2">
                                    <button type="button" class="btn btn-ghost" onclick="editMsItem(this)" title="تعديل">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form method="POST" action="{{ route('medical-supply.items.destroy', $item) }}"
                                        class="inline delete-form">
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
        function confirmDelete(btn) {
            if (confirm('هل أنت متأكد من حذف هذا الصنف؟')) {
                showLoader();
                btn.closest('form').submit();
            }
        }

        var msStores = @json($stores);
        var msUnits = @json($unitTypes->pluck('name')->values());

        function escHtml(value) {
            return String(value).replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        }

        function renderMsDepartmentOptions(query) {
            var list = document.getElementById('msDepartmentList');
            var search = document.getElementById('msDepartmentSearch');
            if (!list || !search) return;
            var q = (query || '').trim();
            var qLower = q.toLowerCase();
            var html = '';
            msStores.forEach(function (name) {
                if (qLower === '' || String(name).toLowerCase().indexOf(qLower) !== -1) {
                    html += '<div class="ms-dept-option px-3 py-2 cursor-pointer hover:bg-slate-100" data-value="' + escHtml(name) + '" style="cursor:pointer;">' + escHtml(name) + '</div>';
                }
            });
            var exact = msStores.some(function (name) { return String(name).toLowerCase() === qLower; });
            if (q !== '' && !exact) {
                html += '<div class="ms-dept-add px-3 py-2 cursor-pointer bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-semibold" data-name="' + escHtml(q) + '" style="cursor:pointer;">+ إضافة «' + escHtml(q) + '» كمخزن جديد</div>';
            }
            if (!html) html = '<div class="px-3 py-2 text-slate-400 text-sm">لا توجد نتائج</div>';
            list.innerHTML = html;
            list.classList.remove('hidden');
        }

        function selectMsDepartment(name) {
            var list = document.getElementById('msDepartmentList');
            document.getElementById('msDepartment').value = name;
            document.getElementById('msDepartmentSearch').value = name;
            if (list) list.classList.add('hidden');
        }

        function setMsDepartmentValue(name) {
            if (name && !msStores.some(function (s) { return s === name; })) {
                msStores.push(name);
            }
            selectMsDepartment(name || '');
        }

        var msDeptAdding = false;

        async function addMsDepartment(name) {
            if (!name || msDeptAdding) return;
            msDeptAdding = true;
            try {
                var res = await fetch('{{ route('medical-supply.stores.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ name: name })
                });
                var data = await res.json();
                if (!res.ok) {
                    alert(data.message || 'تعذر إضافة المخزن.');
                    return;
                }
                if (!msStores.some(function (s) { return s === data.name; })) {
                    msStores.push(data.name);
                }
                selectMsDepartment(data.name);
            } catch (e) {
                alert('تعذر إضافة المخزن. حاول مرة أخرى.');
            } finally {
                msDeptAdding = false;
            }
        }

        function renderMsUnitOptions(query) {
            var list = document.getElementById('msUnitList');
            var search = document.getElementById('msUnitSearch');
            if (!list || !search) return;
            var q = (query || '').trim();
            var qLower = q.toLowerCase();
            var html = '';
            msUnits.forEach(function (name) {
                if (qLower === '' || String(name).toLowerCase().indexOf(qLower) !== -1) {
                    html += '<div class="ms-unit-option px-3 py-2 cursor-pointer hover:bg-slate-100" data-value="' + escHtml(name) + '" style="cursor:pointer;">' + escHtml(name) + '</div>';
                }
            });
            var exact = msUnits.some(function (name) { return String(name).toLowerCase() === qLower; });
            if (q !== '' && !exact) {
                html += '<div class="ms-unit-add px-3 py-2 cursor-pointer bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-semibold" data-name="' + escHtml(q) + '" style="cursor:pointer;">+ إضافة «' + escHtml(q) + '» كوحدة جديدة</div>';
            }
            if (!html) html = '<div class="px-3 py-2 text-slate-400 text-sm">لا توجد نتائج</div>';
            list.innerHTML = html;
            list.classList.remove('hidden');
        }

        function selectMsUnit(name) {
            var list = document.getElementById('msUnitList');
            document.getElementById('msUnit').value = name;
            document.getElementById('msUnitSearch').value = name;
            if (list) list.classList.add('hidden');
        }

        function setMsUnitValue(name) {
            if (name && !msUnits.some(function (u) { return u === name; })) {
                msUnits.push(name);
            }
            selectMsUnit(name || '');
        }

        var msUnitAdding = false;

        async function addMsUnit(name) {
            if (!name || msUnitAdding) return;
            msUnitAdding = true;
            try {
                var res = await fetch('{{ route('medical-supply.units.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ name: name })
                });
                var data = await res.json();
                if (!res.ok) {
                    alert(data.message || 'تعذر إضافة الوحدة.');
                    return;
                }
                if (!msUnits.some(function (u) { return u === data.name; })) {
                    msUnits.push(data.name);
                }
                selectMsUnit(data.name);
            } catch (e) {
                alert('تعذر إضافة الوحدة. حاول مرة أخرى.');
            } finally {
                msUnitAdding = false;
            }
        }

        function msCommission(statement) {
            if (statement === 'محلي') return 5;
            if (statement === 'مستورد') return 7;
            return 0;
        }

        function calcMsFinal() {
            const unit = parseFloat(document.getElementById('msUnitPrice').value || '0');
            const statement = document.getElementById('msStatement').value;
            const vat = parseFloat(document.getElementById('msVat').value || '0');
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
        document.getElementById('msVat').addEventListener('input', calcMsFinal);

        function editMsItem(btn) {
            const row = btn.closest('tr');
            document.getElementById('msItemName').value = row.dataset.itemName || '';
            setMsUnitValue(row.dataset.unit || '');
            document.getElementById('msStatement').value = row.dataset.statement || '';
            document.getElementById('msVat').value = row.dataset.vat || '';
            document.getElementById('msUnitPrice').value = row.dataset.unitPrice || '';
            document.getElementById('msBonus').value = row.dataset.bonus || '';
            setMsDepartmentValue(row.dataset.department || '');
            document.getElementById('msItemForm').action = '{{ url('/medical-supply/items') }}/' + row.dataset.id;
            document.getElementById('msFormMethod').value = 'PUT';
            document.querySelector('#msItemForm button[type="submit"]').innerHTML = '<i class="fas fa-save"></i> تحديث الصنف';
            calcMsFinal();
            document.getElementById('msItemForm').scrollIntoView({ behavior: 'smooth' });
            document.getElementById('msItemName').focus();
        }

        function resetMsForm() {
            document.getElementById('msItemForm').reset();
            document.getElementById('msUnit').value = '';
            document.getElementById('msUnitSearch').value = '';
            document.getElementById('msUnitList').classList.add('hidden');
            document.getElementById('msItemForm').action = '{{ route('medical-supply.items.store') }}';
            document.getElementById('msFormMethod').value = 'POST';
            document.getElementById('msVat').value = '';
            document.getElementById('msFinalPricePreview').value = '';
            document.getElementById('msDepartment').value = '';
            document.getElementById('msDepartmentSearch').value = '';
            document.getElementById('msDepartmentList').classList.add('hidden');
            document.querySelector('#msItemForm button[type="submit"]').innerHTML = '<i class="fas fa-save"></i> حفظ الصنف';
        }

        const MS_FALLBACK_STOCK = '----';

        function fmtNum(v, decimals) {
            const n = parseFloat(v);
            if (isNaN(n)) return '';
            return n.toFixed(decimals).replace(/\.0+$/, '').replace(/(\.\d*?)0+$/, '$1').replace(/\.$/, '');
        }

        function collectMedicalSupplyGroups() {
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
                stock_type: (r.dataset.stockType || '').trim() || MS_FALLBACK_STOCK,
                department: (r.dataset.department || '').trim(),
                supply_month: r.dataset.supplyMonth || '',
            }));

            // Department/store title first, then the stock type (unit) under it.
            const deptOrder = [];
            const deptMap = {};
            items.forEach(it => {
                const dept = it.department;
                const st = it.stock_type;
                if (!deptMap[dept]) {
                    deptMap[dept] = { department: dept, stocks: [], stockMap: {} };
                    deptOrder.push(deptMap[dept]);
                }
                const d = deptMap[dept];
                if (!d.stockMap[st]) {
                    d.stockMap[st] = { stockType: st, month: it.supply_month || '', items: [] };
                    d.stocks.push(d.stockMap[st]);
                }
                const g = d.stockMap[st];
                g.items.push(it);
                if (!g.month && it.supply_month) g.month = it.supply_month;
            });
            return deptOrder;
        }

        function escapeMsHtml(value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }

        function buildMedicalSupplyPrintHtml(forPdf) {
            const deptGroups = collectMedicalSupplyGroups();
            if (!deptGroups.length) return '';

            const userName = @json(auth()->user()->name);
            const now = new Date();
            const dateStr = now.getDate() + '/' + (now.getMonth() + 1) + '/' + now.getFullYear();
            const monthNames = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
            const fileName = monthNames[now.getMonth()] + String(now.getFullYear()).slice(-2);

            let body = '';
            deptGroups.forEach(deptGroup => {
                body += '<section class="group">';
                if (deptGroup.department) {
                    body += '<div class="dept-title">' + escapeMsHtml(deptGroup.department) + '</div>';
                }
                deptGroup.stocks.forEach(stock => {
                    body += '<div class="group-head">'
                        + '<div class="stock-type">' + escapeMsHtml(stock.stockType) + '</div>'
                        + '<div class="month">' + escapeMsHtml(stock.month || '') + '</div>'
                        + '<div class="month">-------</div>'
                        + '</div>';
                    body += '<table><thead><tr>'
                        + '<th class="col-m">م</th>'
                        + '<th>الصنف</th>'
                        + '<th class="col-unit">الوحدة</th>'
                        + '<th class="col-statement">البيان</th>'
                        + '<th class="col-vat">قيمة<br>مضافة</th>'
                        + '<th class="col-unit-price">سعر الوحدة</th>'
                        + '<th class="col-final">سعر نهائى<br>ج.م</th>'
                        + '</tr></thead><tbody>';
                    stock.items.forEach((it, idx) => {
                        body += '<tr>'
                            + '<td>' + (idx + 1) + '</td>'
                            + '<td class="name">' + escapeMsHtml(it.item_name) + '</td>'
                            + '<td>' + escapeMsHtml(it.unit || '') + '</td>'
                            + '<td>' + escapeMsHtml(it.statement || '') + '</td>'
                            + '<td>' + ((parseFloat(it.vat_percent) > 0) ? 'نعم' : '') + '</td>'
                            + '<td>' + escapeMsHtml(fmtNum(it.unit_price, 4)) + '</td>'
                            + '<td>' + escapeMsHtml(fmtNum(it.final_price, 2)) + '</td>'
                            + '</tr>';
                    });
                    body += '</tbody></table>';
                });
                body += '</section>';
            });

            const css = '@page { size: A4 landscape; margin: 8mm 8mm 16mm 8mm; }'
                + ' * { box-sizing: border-box; }'
                + ' body { font-family: Tahoma, Arial, sans-serif; direction: rtl; margin: 0; color: #111; font-size: 16px; font-weight: 600; }'
                + ' .toolbar { margin-bottom: 10px; display: flex; gap: 8px; }'
                + ' .btn { padding: 8px 14px; border: 1px solid #888; background: #f8fafc; cursor: pointer; border-radius: 6px; font-size: 13px; font-family: inherit; }'
                + ' .group { margin-bottom: 18px; }'
                + ' .dept-title { font-size: 22px; font-weight: 700; text-align: center; margin: 12px 0 2px; break-after: avoid; page-break-after: avoid; }'
                + ' .group-head { text-align: center; margin: 6px 0 6px; break-after: avoid; page-break-after: avoid; }'
                + ' .stock-type { font-size: 17px; font-weight: 700; }'
                + ' .month { font-size: 14px; color: #444; margin-top: 4px; }'
                + ' table { width: 100%; border-collapse: collapse; table-layout: fixed; }'
                + ' thead { display: table-header-group; }'
                + ' tr { break-inside: avoid; page-break-inside: avoid; }'
                + ' th, td { border: 1px solid #444; padding: 4px 6px; vertical-align: middle; }'
                + ' th { background: #f3f4f6; font-weight: 700; text-align: center; font-size: 16px; }'
                + ' td { text-align: center; word-wrap: break-word; overflow-wrap: anywhere; }'
                + ' td.name { text-align: right; white-space: pre-wrap; }'
                + ' .col-m { width: 42px; }'
                + ' .col-unit { width: 85px; }'
                + ' .col-statement { width: 85px; }'
                + ' .col-vat { width: 85px; }'
                + ' .col-unit-price { width: 100px; }'
                + ' .col-final { width: 100px; }'
                + ' .print-footer { position: fixed; left: 0; right: 0; bottom: 0; height: 10mm; font-size: 12px; color: #111; }'
                + ' .print-footer .date { position: absolute; left: 0; bottom: 0; }'
                + ' .print-footer .preparer { position: absolute; left: 64.5%; transform: translateX(-50%); bottom: 0; font-weight: 700; }'
                + ' @media print { .toolbar { display: none !important; } body { margin: 0; } }';

            const autoPrint = '<' + 'script>window.addEventListener("load", function () { setTimeout(function () { window.print(); }, 250); });<' + '/script>';
            let html = '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>' + escapeMsHtml(fileName) + '</title><style>' + css + '</style></head><body>';
            if (!forPdf) {
                html += '<div class="toolbar"><button class="btn" type="button" onclick="window.print()">طباعة</button></div>';
            }
            html += body
                + '<div class="print-footer"><span class="date">' + escapeMsHtml(dateStr) + '</span><span class="preparer">' + escapeMsHtml('معد البيان / ' + userName) + '</span></div>';
            if (!forPdf) html += autoPrint;
            html += '</body></html>';
            return html;
        }

        function openMedicalSupplyPrint() {
            if (typeof showLoader === 'function') showLoader();
            try {
                const html = buildMedicalSupplyPrintHtml(false);
                if (!html) {
                    alert('لا توجد أصناف لتصديرها.');
                    return;
                }
                const w = window.open('', '_blank');
                if (!w) {
                    alert('من فضلك اسمح بالنوافذ المنبثقة لهذا الموقع.');
                    return;
                }
                w.document.open();
                w.document.write(html);
                w.document.close();
            } catch (e) {
                console.error(e);
                alert('تعذر تجهيز الطباعة. حاول مرة أخرى.');
            } finally {
                if (typeof hideLoader === 'function') hideLoader();
            }
        }

        function printMedicalSupply() {
            openMedicalSupplyPrint();
        }

        async function exportMedicalSupplyPdf() {
            if (typeof showLoader === 'function') showLoader();
            try {
                const html = buildMedicalSupplyPrintHtml(true);
                if (!html) {
                    alert('لا توجد أصناف لتصديرها.');
                    return;
                }
                const now = new Date();
                const monthNames = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                const fileName = monthNames[now.getMonth()] + String(now.getFullYear()).slice(-2) + '.pdf';
                const token = document.querySelector('meta[name="csrf-token"]');
                const res = await fetch(@json(route('medical-supply.items.export-pdf')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/pdf, application/json',
                        'X-CSRF-TOKEN': token ? token.content : '',
                    },
                    body: JSON.stringify({ html: html, filename: fileName }),
                });
                if (!res.ok) {
                    let msg = '';
                    try {
                        const j = await res.json();
                        if (j && j.error) msg = j.error;
                    } catch (parseError) { /* ignore */ }
                    throw new Error(msg || ('HTTP ' + res.status));
                }
                const blob = await res.blob();
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = fileName;
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(() => URL.revokeObjectURL(url), 15000);
            } catch (e) {
                console.error(e);
                alert('تعذر إنشاء ملف PDF. ' + (e && e.message ? e.message : 'حاول مرة أخرى.'));
            } finally {
                if (typeof hideLoader === 'function') hideLoader();
            }
        }

        function applyMonthFilter(month) {
            if (!window.msItemsDt) return;
            if (month) {
                var esc = month.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                window.msItemsDt.column(9).search('^' + esc + '$', true, false).draw();
            } else {
                window.msItemsDt.column(9).search('').draw();
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            calcMsFinal();

            // Unit type combobox (searchable + instant add)
            var unitSearch = document.getElementById('msUnitSearch');
            var unitHidden = document.getElementById('msUnit');
            var unitList = document.getElementById('msUnitList');
            if (unitSearch && unitHidden && unitList) {
                if (unitHidden.value) unitSearch.value = unitHidden.value;
                unitSearch.addEventListener('focus', function () { renderMsUnitOptions(unitSearch.value); });
                unitSearch.addEventListener('click', function () { renderMsUnitOptions(unitSearch.value); });
                unitSearch.addEventListener('input', function () {
                    unitHidden.value = '';
                    renderMsUnitOptions(unitSearch.value);
                });
                unitList.addEventListener('click', function (e) {
                    var opt = e.target.closest('.ms-unit-option');
                    if (opt) { selectMsUnit(opt.getAttribute('data-value') || ''); return; }
                    var add = e.target.closest('.ms-unit-add');
                    if (add) { addMsUnit(add.getAttribute('data-name') || ''); }
                });
                document.addEventListener('click', function (e) {
                    if (!unitList.contains(e.target) && e.target !== unitSearch) {
                        unitList.classList.add('hidden');
                    }
                });
                var msItemForm = document.getElementById('msItemForm');
                if (msItemForm) {
                    msItemForm.addEventListener('submit', function (e) {
                        if (!unitHidden.value.trim()) {
                            e.preventDefault();
                            alert('من فضلك اختر نوع الوحدة من القائمة أو أضف وحدة جديدة.');
                            unitSearch.focus();
                            renderMsUnitOptions(unitSearch.value);
                        }
                    });
                }
            }

            // Department combobox (stores)
            var deptSearch = document.getElementById('msDepartmentSearch');
            var deptHidden = document.getElementById('msDepartment');
            var deptList = document.getElementById('msDepartmentList');
            if (deptSearch && deptHidden && deptList) {
                if (deptHidden.value) deptSearch.value = deptHidden.value;
                deptSearch.addEventListener('focus', function () { renderMsDepartmentOptions(deptSearch.value); });
                deptSearch.addEventListener('click', function () { renderMsDepartmentOptions(deptSearch.value); });
                deptSearch.addEventListener('input', function () { renderMsDepartmentOptions(deptSearch.value); });
                deptList.addEventListener('click', function (e) {
                    var opt = e.target.closest('.ms-dept-option');
                    if (opt) { selectMsDepartment(opt.getAttribute('data-value') || ''); return; }
                    var add = e.target.closest('.ms-dept-add');
                    if (add) { addMsDepartment(add.getAttribute('data-name') || ''); }
                });
                document.addEventListener('click', function (e) {
                    if (!deptList.contains(e.target) && e.target !== deptSearch) {
                        deptList.classList.add('hidden');
                    }
                });
            }

            // Month filter combobox
            var monthSearch = document.getElementById('msMonthSearch');
            var monthList = document.getElementById('msMonthList');
            if (monthSearch && monthList) {
                monthSearch.addEventListener('focus', function () { monthList.classList.remove('hidden'); });
                monthSearch.addEventListener('click', function () { monthList.classList.remove('hidden'); });
                monthSearch.addEventListener('input', function () {
                    var q = monthSearch.value.toLowerCase();
                    monthList.querySelectorAll('.ms-month-option').forEach(function (o) {
                        o.style.display = o.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
                    });
                    monthList.classList.remove('hidden');
                });
                monthList.addEventListener('click', function (e) {
                    var opt = e.target.closest('.ms-month-option');
                    if (!opt) return;
                    var val = opt.getAttribute('data-value') || '';
                    monthSearch.value = val === '' ? '' : opt.textContent;
                    monthSearch.setAttribute('data-value', val);
                    monthList.classList.add('hidden');
                    applyMonthFilter(val);
                });
                document.addEventListener('click', function (e) {
                    if (!monthList.contains(e.target) && e.target !== monthSearch) {
                        monthList.classList.add('hidden');
                    }
                });
            }
            if (!window.$ || !$.fn.DataTable) return;
            var tableEl = document.getElementById('msItemsTable');
            if ($.fn.DataTable.isDataTable(tableEl)) return;
            window.msItemsDt = $(tableEl).DataTable({
                responsive: false,
                pageLength: 25,
                order: [],
                columnDefs: [
                    { orderable: false, targets: [10] }
                ],
                language: {
                    search: "بحث:",
                    lengthMenu: "عرض _MENU_",
                    info: "عرض _START_ إلى _END_ من _TOTAL_",
                    paginate: {
                        first: "الأول",
                        last: "الأخير",
                        next: "التالي",
                        previous: "السابق"
                    },
                    zeroRecords: "لا توجد نتائج"
                }
            });
            var sort = document.getElementById('msSort');
            sort.addEventListener('change', function () {
                window.msItemsDt.order([0, this.value === 'za' ? 'desc' : 'asc']).draw();
            });
            if (window.ResizeObserver && tableEl.parentElement) {
                var msWrap = tableEl.parentElement;
                var msLastWidth = msWrap.clientWidth;
                new ResizeObserver(function () {
                    var w = msWrap.clientWidth;
                    if (w === msLastWidth) return;
                    msLastWidth = w;
                    if (typeof adjustMsTableWidth === 'function') adjustMsTableWidth();
                }).observe(msWrap);
            }
            if (monthSearch) applyMonthFilter(monthSearch.getAttribute('data-value') || '');
        });
    </script>
@endpush