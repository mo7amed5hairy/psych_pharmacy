import pdfplumber, re, json, sys, argparse, unicodedata

_parser = argparse.ArgumentParser()
_parser.add_argument('pdf', nargs='?', default='novv26.pdf')
_parser.add_argument('out', nargs='?', default='medical_supply_items.json')
args = _parser.parse_args()

CID = {'5677':'ي','6269':'','6349':'','6301':'','6355':'س','5611':'و','5524':'ي','5947':'ز','65010':'','65166':''}

def fix_ar(s):
    if s is None: return ''
    s=str(s)
    had_cid = bool(re.search(r'\(cid:\d+\)', s))
    def repl(m):
        return CID.get(m.group(1), '')
    s=re.sub(r'\(cid:(\d+)\)', repl, s)
    # Reverse when text looks like broken PDF visual-order Arabic (cid, presentation forms, or Arabic letters).
    if had_cid or re.search(r'[\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF\uFB50-\uFDFF\uFE70-\uFEFF]', s):
        s=s[::-1]
        s=re.sub(r'\d[\d.,/:%\-]*\d|\d', lambda m: m.group(0)[::-1], s)
        s=re.sub(r"[A-Za-z][A-Za-z0-9'.%/\-]*", lambda m: m.group(0)[::-1], s)
        s=s.replace('(','\x00').replace(')','(').replace('\x00',')')
        s=s.replace('[','\x00').replace(']','[').replace('\x00',']')
        s=s.replace('{','\x00').replace('}','{').replace('\x00','}')
    s = unicodedata.normalize('NFKC', s)
    return ' '.join(s.split()).strip()

def norm(s):
    # expects already-fixed text
    s = str(s or '')
    s = s.replace('أ','ا').replace('إ','ا').replace('آ','ا').replace('ة','ه').replace('ى','ي')
    s = ' '.join(s.split())
    return s.strip()

def classify_heading(raw_fixed):
    n = norm(raw_fixed)
    if 'اورام' in n or 'الاورام' in n:
        return ('department', 'الأورام')
    if n == 'النفس' or n == 'نفس' or 'النفس' in n:
        return ('department', 'النفس')
    if 'متنوعات' in n and 'اقراص' in n:
        return ('stock_type', 'متنوعات أقراص')
    if n == 'اقراص 2' or ('اقراص' in n and '2' in raw_fixed):
        return ('stock_type', 'أقراص 2')
    if n == 'اقراص' or n.startswith('اقراص'):
        if 'متنوعات' not in n:
            return ('stock_type', 'أقراص')
    if 'امبول' in n:
        return ('stock_type', 'أمبولات')
    if 'محال' in n:
        return ('stock_type', 'محاليل')
    if 'مضادات' in n:
        return ('stock_type', 'مضادات حيوية')
    if 'غيارات' in n:
        return ('stock_type', 'الغيارات الطبية')
    if 'مستلزمات' in n or 'الماوات' in n or 'الزيماووات' in n or 'لوازم' in n:
        return ('stock_type', 'المستلزمات')
    return (None, raw_fixed)

def parse_price(s):
    if not s: return None
    s = str(s)
    s = s.replace('ج.م','').replace('جم','').replace(',','').strip()
    s = s.replace('٫','.').replace('٬','')
    m = re.search(r'-?\d+(?:\.\d+)?', s)
    if not m: return None
    try:
        return float(m.group(0))
    except:
        return None

def clean_statement(s):
    s = str(s or '')
    s = ' '.join(s.split())
    s = s.replace('ﻣﺤﻠﻲ','محلي').replace('ﻣستورد','مستورد').replace('محلى','محلي')
    s = s.replace('ﻟﺔ','').strip()
    s = ' '.join(s.split())
    return s

def is_header_row(cells):
    joined = ' '.join(norm(c) for c in cells if c)
    return ('صنف' in joined and 'وحد' in joined) or ('سعر' in joined and 'بيان' in joined) or joined.strip() in ('م','')

def row_is_data(cells):
    # expects already-fixed cells
    if len(cells) < 7: return False
    serial = (cells[6] or '').strip()
    name = (cells[5] or '').strip()
    return bool(re.match(r'^\d+$', serial) and name)

items = []
current_stock_type = None
current_department = None
current_month = None

with pdfplumber.open(args.pdf) as pdf:
    for page_idx, page in enumerate(pdf.pages):
        words = page.extract_words()
        lines = {}
        for w in words:
            key = round(w['top']/2)*2
            lines.setdefault(key,[]).append(w)
        for key in sorted(lines.keys()):
            line = sorted(lines[key], key=lambda x:x['x0'])
            raw = ' '.join(w['text'] for w in line).strip()
            txt = fix_ar(raw).strip()
            if re.match(r'^(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)\s*\d{4}$', txt, re.I):
                m = re.match(r'^([A-Za-z]{3})[a-z]*\s*(\d{4})$', txt, re.I)
                current_month = (m.group(1).capitalize() + ' ' + m.group(2)) if m else txt
                continue
            if key < 160 and len(txt) <= 40 and txt and not re.match(r'^\d+\s', txt) and 'ج.م' not in txt:
                if any(h in txt for h in ['الصنف','الوحدة','البان','قمة','سعر','نها','مضافة','ﻣﻀاﻓة']): continue
                if txt in ('م',''): continue
                kind, name = classify_heading(txt)
                if kind == 'stock_type':
                    current_stock_type = name
                elif kind == 'department':
                    current_department = name

        tables = page.extract_tables() or []
        for table in tables:
            for row in table:
                if row is None: continue
                cells = list(row)
                while len(cells) < 7:
                    cells.append(None)
                fixed = [fix_ar(c) for c in cells]

                non_empty = [c for c in fixed if c and c.strip()]
                if len(non_empty) == 1:
                    kind, name = classify_heading(non_empty[0])
                    if kind == 'stock_type':
                        current_stock_type = name
                    elif kind == 'department':
                        current_department = name
                    continue

                if is_header_row(fixed):
                    continue
                if not row_is_data(fixed):
                    serial = fixed[6].strip() if fixed[6] else ''
                    name = fixed[5].strip() if fixed[5] else ''
                    if not serial and name and items:
                        if not any(h in norm(name) for h in ['صنف','وحده','بيان','سعر','قيمه','مضافه']):
                            items[-1]['item_name'] = (items[-1]['item_name'] + ' ' + name).strip()
                    continue

                final_price = parse_price(fixed[0])
                unit_price = parse_price(fixed[1])
                vat_raw = fixed[2].strip() if fixed[2] else ''
                statement_raw = clean_statement(fixed[3])
                unit = (fixed[4] or '').strip()
                name = (fixed[5] or '').strip()
                serial = (fixed[6] or '').strip()

                vat_percent = 14.0 if ('نعم' in vat_raw or '14' in vat_raw) else 0.0

                st_norm = norm(statement_raw)
                bonus = None
                if 'بونص' in st_norm or 'شام' in st_norm:
                    bonus = 'شام-بونص'
                    statement = 'شام-بونص'
                elif 'محلي' in st_norm or 'محلى' in statement_raw:
                    statement = 'محلي'
                elif 'مستورد' in st_norm:
                    statement = 'مستورد'
                else:
                    statement = statement_raw or ''

                if final_price is None and unit_price is not None:
                    comm = 5.0 if statement == 'محلي' else (7.0 if statement in ('مستورد','شام-بونص') else 0.0)
                    final_price = round(unit_price + (unit_price*comm/100) + (unit_price*vat_percent/100), 4)

                items.append({
                    'serial': serial,
                    'item_name': name,
                    'unit': unit,
                    'statement': statement,
                    'vat_percent': vat_percent,
                    'unit_price': unit_price,
                    'final_price': final_price,
                    'stock_type': current_stock_type,
                    'bonus': bonus,
                    'department': current_department,
                    'supply_month': current_month,
                    'page': page_idx + 1,
                })

clean = []
for it in items:
    if not it['item_name']:
        continue
    if it['unit_price'] is None and it['final_price'] is None:
        continue
    if it['unit_price'] is None:
        it['unit_price'] = 0
    if it['final_price'] is None:
        comm = 5.0 if it['statement'] == 'محلي' else (7.0 if it['statement'] in ('مستورد','شام-بونص') else 0.0)
        it['final_price'] = round(it['unit_price'] + (it['unit_price']*comm/100) + (it['unit_price']*it['vat_percent']/100), 4)
    clean.append(it)

out = args.out
open(out, 'w', encoding='utf-8').write(json.dumps({'count': len(clean), 'items': clean}, ensure_ascii=False))
print('count=', len(clean))
