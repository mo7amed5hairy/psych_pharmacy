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
                            <option value="{{ $unitType->name }}" {{ old('unit') === $unitType->name ? 'selected' : '' }}>
                                {{ $unitType->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">نوع المخزون</label>
                    <input type="text" name="stock_type" id="msStockType" class="input" value="{{ old('stock_type') }}"
                        placeholder="مثال: أقراص / محاليل">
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
                    <div class="input flex items-center justify-between bg-slate-100 text-slate-700 font-bold cursor-not-allowed"
                        style="background:#e2e8f0; border-color:#94a3b8;">
                        <span>14%</span>
                        <span class="text-xs text-slate-500">ثابتة</span>
                    </div>
                    <input type="hidden" name="vat_percent" id="msVat" value="14">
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
                <div>
                    <label class="label">المكان أو القسم</label>
                    <input type="text" name="department" id="msDepartment" class="input" value="{{ old('department') }}"
                        placeholder="مثال: الأورام">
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
                            data-final-price="{{ $item->final_price }}" data-stock-type="{{ e($item->stock_type) }}"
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
                            <td>{{ $item->stock_type ?: '-' }}</td>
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

            const stockOrder = [];
            const stockMap = {};
            items.forEach(it => {
                const st = it.stock_type;
                const dept = it.department;
                if (!stockMap[st]) { stockMap[st] = { month: it.supply_month || '', depts: [], deptMap: {} }; stockOrder.push(st); }
                if (!stockMap[st].deptMap[dept]) {
                    const g = { department: dept, items: [] };
                    stockMap[st].deptMap[dept] = g;
                    stockMap[st].depts.push(g);
                }
                stockMap[st].deptMap[dept].items.push(it);
                if (!stockMap[st].month && it.supply_month) stockMap[st].month = it.supply_month;
            });
            return stockOrder.map(st => ({ stockType: st, month: stockMap[st].month, depts: stockMap[st].depts }));
        }

        function wrapCanvasText(ctx, text, maxWidth) {
            const lines = [];
            String(text ?? '').split(/\r?\n/).forEach(paragraph => {
                const words = paragraph.split(/\s+/).filter(Boolean);
                if (!words.length) { lines.push(''); return; }
                let line = '';
                words.forEach(word => {
                    const candidate = line ? line + ' ' + word : word;
                    if (line && ctx.measureText(candidate).width > maxWidth) {
                        lines.push(line);
                        line = word;
                    } else {
                        line = candidate;
                    }
                });
                if (line) lines.push(line);
            });
            return lines.length ? lines : [''];
        }

        function drawCellText(ctx, lines, xLeft, xRight, top, height, align, lineHeight) {
            ctx.fillStyle = '#111111';
            const blockHeight = lines.length * lineHeight;
            let y = top + (height - blockHeight) / 2;
            ctx.textBaseline = 'top';
            lines.forEach(line => {
                if (align === 'right') {
                    ctx.textAlign = 'right';
                    ctx.fillText(line, xRight - 6, y);
                } else {
                    ctx.textAlign = 'center';
                    ctx.fillText(line, (xLeft + xRight) / 2, y);
                }
                y += lineHeight;
            });
        }

        function buildMedicalSupplyPages() {
            const groups = collectMedicalSupplyGroups();
            const PAGE_W = 1123, PAGE_H = 794, MARGIN = 28, SCALE = 1.6;
            const bottom = PAGE_H - MARGIN - 18;
            const usableW = PAGE_W - MARGIN * 2;
            const FONT = 'Tahoma, Arial, sans-serif';

            const widths = { m: 40, item: usableW - (40 + 80 + 80 + 80 + 95 + 95), unit: 80, statement: 80, vat: 80, unit_price: 95, final_price: 95 };
            const columns = [
                { key: 'm', label: ['م'], width: widths.m, align: 'center' },
                { key: 'item', label: ['الصنف'], width: widths.item, align: 'right' },
                { key: 'unit', label: ['الوحدة'], width: widths.unit, align: 'center' },
                { key: 'statement', label: ['البيان'], width: widths.statement, align: 'center' },
                { key: 'vat', label: ['قيمة', 'مضافة'], width: widths.vat, align: 'center' },
                { key: 'unit_price', label: ['سعر الوحدة'], width: widths.unit_price, align: 'center' },
                { key: 'final_price', label: ['سعر نهائى', 'ج.م'], width: widths.final_price, align: 'center' },
            ];
            let cursor = PAGE_W - MARGIN;
            columns.forEach(col => { col.xRight = cursor; col.xLeft = cursor - col.width; cursor = col.xLeft; });

            const canvases = [];
            let canvas, ctx, y;

            function newPage() {
                canvas = document.createElement('canvas');
                canvas.width = Math.round(PAGE_W * SCALE);
                canvas.height = Math.round(PAGE_H * SCALE);
                ctx = canvas.getContext('2d');
                ctx.setTransform(SCALE, 0, 0, SCALE, 0, 0);
                ctx.direction = 'rtl';
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, PAGE_W, PAGE_H);
                canvases.push(canvas);
                y = MARGIN;
            }

            function drawTableHeader() {
                const h = 38;
                ctx.fillStyle = '#f3f4f6';
                ctx.fillRect(MARGIN, y, usableW, h);
                ctx.strokeStyle = '#444444';
                ctx.lineWidth = 1;
                ctx.strokeRect(MARGIN, y, usableW, h);
                ctx.font = 'bold 12px ' + FONT;
                columns.forEach(col => {
                    if (col.key !== 'final_price') {
                        ctx.beginPath();
                        ctx.moveTo(col.xLeft, y);
                        ctx.lineTo(col.xLeft, y + h);
                        ctx.stroke();
                    }
                    drawCellText(ctx, col.label, col.xLeft, col.xRight, y, h, 'center', 16);
                });
                y += h;
            }

            function drawGroupTitle(stockType, month) {
                ctx.fillStyle = '#111111';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'top';
                ctx.font = 'bold 22px ' + FONT;
                ctx.fillText(stockType || '', PAGE_W / 2, y + 4);
                y += 32;
                ctx.font = '14px ' + FONT;
                ctx.fillStyle = '#444444';
                ctx.fillText(month || '', PAGE_W / 2, y + 2);
                y += 24;
                ctx.font = '14px ' + FONT;
                ctx.fillStyle = '#444444';
                ctx.fillText('-------', PAGE_W / 2, y + 2);
                y += 20;
            }

            function drawDeptTitle(dept) {
                if (!dept) return;
                ctx.fillStyle = '#111111';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'top';
                ctx.font = 'bold 16px ' + FONT;
                ctx.fillText(dept, PAGE_W / 2, y + 4);
                y += 28;
            }

            newPage();
            groups.forEach(group => {
                group.depts.forEach(deptGroup => {
                    const headerHeight = 76 + (deptGroup.department ? 28 : 0) + 38 + 28;
                    if (y > MARGIN && y + headerHeight > bottom) newPage();
                    drawGroupTitle(group.stockType, group.month);
                    drawDeptTitle(deptGroup.department);
                    drawTableHeader();

                    deptGroup.items.forEach((it, idx) => {
                        ctx.font = '12px ' + FONT;
                        const nameLines = wrapCanvasText(ctx, it.item_name, widths.item - 14);
                        const rowH = Math.max(28, nameLines.length * 17 + 10);
                        if (y + rowH > bottom) {
                            newPage();
                            drawGroupTitle(group.stockType, group.month);
                            drawDeptTitle(deptGroup.department);
                            drawTableHeader();
                        }
                        const top = y;
                        ctx.fillStyle = '#ffffff';
                        ctx.fillRect(MARGIN, top, usableW, rowH);
                        ctx.strokeStyle = '#444444';
                        ctx.strokeRect(MARGIN, top, usableW, rowH);
                        columns.forEach(col => {
                            if (col.key !== 'final_price') {
                                ctx.beginPath();
                                ctx.moveTo(col.xLeft, top);
                                ctx.lineTo(col.xLeft, top + rowH);
                                ctx.stroke();
                            }
                        });

                        const values = {
                            m: [String(idx + 1)],
                            item: nameLines,
                            unit: [it.unit || ''],
                            statement: [it.statement || ''],
                            vat: [(parseFloat(it.vat_percent) > 0) ? 'نعم' : ''],
                            unit_price: [fmtNum(it.unit_price, 4)],
                            final_price: [fmtNum(it.final_price, 2)],
                        };
                        columns.forEach(col => {
                            drawCellText(ctx, values[col.key], col.xLeft, col.xRight, top, rowH, col.align, 17);
                        });
                        y += rowH;
                    });
                });
            });

            // Footer on every page: export date on the left, "معد البيان / user name" in bold (same style as novv26.pdf).
            const userName = @json(auth()->user()->name);
            const now = new Date();
            const dateStr = now.getDate() + '/' + (now.getMonth() + 1) + '/' + now.getFullYear();
            canvases.forEach(canvasEl => {
                const fctx = canvasEl.getContext('2d');
                fctx.setTransform(SCALE, 0, 0, SCALE, 0, 0);
                fctx.fillStyle = '#111111';
                fctx.textBaseline = 'alphabetic';
                fctx.font = '12px ' + FONT;
                fctx.textAlign = 'left';
                fctx.direction = 'ltr';
                fctx.fillText(dateStr, MARGIN, PAGE_H - 18);
                fctx.font = 'bold 13px ' + FONT;
                fctx.textAlign = 'center';
                fctx.direction = 'rtl';
                fctx.fillText('معد البيان / ' + userName, PAGE_W * 0.645, PAGE_H - 18);
            });

            return canvases;
        }

        function dataUrlToBytes(dataUrl) {
            const binary = atob(dataUrl.split(',')[1]);
            const bytes = new Uint8Array(binary.length);
            for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
            return bytes;
        }

        function buildPdfFromCanvases(canvases) {
            const encoder = new TextEncoder();
            const chunks = [];
            const offsets = [0];
            let length = 0;
            const push = part => {
                const bytes = (typeof part === 'string') ? encoder.encode(part) : part;
                chunks.push(bytes);
                length += bytes.length;
            };
            const beginObj = num => { offsets[num] = length; push(num + ' 0 obj\n'); };
            const endObj = () => push('\nendobj\n');

            const images = canvases.map(c => ({
                bytes: dataUrlToBytes(c.toDataURL('image/jpeg', 0.9)),
                width: c.width,
                height: c.height,
            }));
            const pageCount = images.length;
            const totalObjects = 2 + pageCount * 3;

            push('%PDF-1.4\n');
            beginObj(1);
            push('<< /Type /Catalog /Pages 2 0 R >>');
            endObj();

            const kids = [];
            for (let i = 0; i < pageCount; i++) kids.push((3 + i * 3) + ' 0 R');
            beginObj(2);
            push('<< /Type /Pages /Kids [ ' + kids.join(' ') + ' ] /Count ' + pageCount + ' >>');
            endObj();

            const ptW = 841.89, ptH = 595.28;
            for (let i = 0; i < pageCount; i++) {
                const pageNum = 3 + i * 3;
                const contentNum = pageNum + 1;
                const imageNum = pageNum + 2;
                const img = images[i];
                const content = 'q ' + ptW + ' 0 0 ' + ptH + ' 0 0 cm /Im0 Do Q';

                beginObj(pageNum);
                push('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' + ptW + ' ' + ptH + '] /Resources << /XObject << /Im0 ' + imageNum + ' 0 R >> >> /Contents ' + contentNum + ' 0 R >>');
                endObj();

                beginObj(contentNum);
                push('<< /Length ' + content.length + ' >>\nstream\n' + content + '\nendstream');
                endObj();

                beginObj(imageNum);
                push('<< /Type /XObject /Subtype /Image /Width ' + img.width + ' /Height ' + img.height + ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' + img.bytes.length + ' >>\nstream\n');
                push(img.bytes);
                push('\nendstream');
                endObj();
            }

            const xrefOffset = length;
            let xref = 'xref\n0 ' + (totalObjects + 1) + '\n0000000000 65535 f \n';
            for (let i = 1; i <= totalObjects; i++) {
                xref += String(offsets[i]).padStart(10, '0') + ' 00000 n \n';
            }
            push(xref);
            push('trailer\n<< /Size ' + (totalObjects + 1) + ' /Root 1 0 R >>\nstartxref\n' + xrefOffset + '\n%%EOF');

            return new Blob(chunks, { type: 'application/pdf' });
        }

        async function exportMedicalSupplyPdf() {
            if (typeof showLoader === 'function') showLoader();
            await new Promise(resolve => setTimeout(resolve, 30));
            try {
                const canvases = buildMedicalSupplyPages();
                if (!canvases.length) {
                    alert('لا توجد أصناف لتصديرها.');
                    return;
                }
                const blob = buildPdfFromCanvases(canvases);
                const url = URL.createObjectURL(blob);
                const monthNames = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                const now = new Date();
                const fileName = monthNames[now.getMonth()] + String(now.getFullYear()).slice(-2) + '.pdf';
                const link = document.createElement('a');
                link.href = url;
                link.download = fileName;
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(() => URL.revokeObjectURL(url), 10000);
            } catch (e) {
                console.error(e);
                alert('تعذر إنشاء ملف PDF. حاول مرة أخرى.');
            } finally {
                if (typeof hideLoader === 'function') hideLoader();
            }
        }

        async function printMedicalSupply() {
            if (typeof showLoader === 'function') showLoader();
            await new Promise(resolve => setTimeout(resolve, 30));
            try {
                const canvases = buildMedicalSupplyPages();
                if (!canvases.length) {
                    alert('لا توجد أصناف لطباعتها.');
                    return;
                }
                const images = canvases.map(c => c.toDataURL('image/jpeg', 0.92));
                const w = window.open('', '_blank');
                if (!w) {
                    alert('من فضلك اسمح بالنوافذ المنبثقة لهذا الموقع.');
                    return;
                }
                const head = '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>أصناف التموين الطبي</title>'
                    + '<style>body{margin:0;background:#fff}img{display:block;width:100%;page-break-after:always;break-after:page}'
                    + '@page{size:A4 landscape;margin:0}@media print{img{width:100%}}</style></head><body>';
                const body = images.map(src => '<img src="' + src + '" alt="">').join('');
                const script = '<' + 'script>window.addEventListener("load",function(){window.print();});<' + '/script>';
                w.document.open();
                w.document.write(head + body + script + '</body></html>');
                w.document.close();
            } catch (e) {
                console.error(e);
                alert('تعذر تجهيز الطباعة. حاول مرة أخرى.');
            } finally {
                if (typeof hideLoader === 'function') hideLoader();
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            calcMsFinal();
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
        });
    </script>
@endpush