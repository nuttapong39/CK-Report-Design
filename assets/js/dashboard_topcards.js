/**
 * Shared Top-N card renderer for OPD/Drug/IPD/Income dashboards.
 * Provides ckTopCards.render(container, rows, opts).
 */
window.ckTopCards = (function () {

  // Icon/color mapping for DEPARTMENT names (kskdepartment, ward, clinic)
  const DEPT_MAP = [
    { re: /ตึกผู้ป่วยใน|IPD|admit|หอผู้ป่วย|ward/i,  ic: 'bed',              c: '#7c3aed', c2: '#5b21b6' },
    { re: /อุบัติเหตุ|ฉุกเฉิน|\bER\b|Emergency/i,    ic: 'emergency',        c: '#dc2626', c2: '#991b1b' },
    { re: /ผ่าตัด|\bOR\b|surgery|Operat/i,           ic: 'medical_services', c: '#4f46e5', c2: '#3730a3' },
    { re: /\bICU\b|วิกฤต|Intensive/i,                ic: 'monitor_heart',    c: '#dc2626', c2: '#7f1d1d' },
    { re: /\bCCU\b|โรคหัวใจ/i,                       ic: 'favorite',         c: '#e11d48', c2: '#9f1239' },
    { re: /ห้องคลอด|สูติ|LR|Labor/i,                 ic: 'pregnant_woman',   c: '#ec4899', c2: '#be185d' },
    { re: /เด็ก|กุมาร|Child|Ped/i,                   ic: 'child_care',       c: '#f59e0b', c2: '#b45309' },
    { re: /ทันตกรรม|dental|ฟัน/i,                    ic: 'dentistry',        c: '#06b6d4', c2: '#0e7490' },
    { re: /จิตเวช|Psych/i,                           ic: 'psychology',       c: '#8b5cf6', c2: '#6d28d9' },
    { re: /กายภาพ|Physical|PT/i,                     ic: 'accessibility_new',c: '#0891b2', c2: '#155e75' },
    { re: /Lab|LAB|ปฏิบัติการ|เจาะเลือด/i,           ic: 'biotech',          c: '#0d9488', c2: '#115e59' },
    { re: /รังสี|เอกซเรย์|เอ็กซ์เรย์|X-?ray/i,        ic: 'radiology',        c: '#ea580c', c2: '#9a3412' },
    { re: /เภสัช|Pharmacy|ห้องยา/i,                   ic: 'medication',       c: '#f97316', c2: '#c2410c' },
    { re: /การเงิน|เก็บเงิน|cashier|เงิน/i,           ic: 'payments',         c: '#059669', c2: '#047857' },
    { re: /เวชกรรม|อายุรกรรม|Med/i,                  ic: 'monitor_heart',    c: '#e11d48', c2: '#9f1239' },
    { re: /คัดกรอง|screen|ตรวจสุขภาพ|ประเมิน/i,      ic: 'health_and_safety',c: '#10b981', c2: '#047857' },
    { re: /ไต|ฟอกไต|Dialy/i,                         ic: 'water_drop',       c: '#0ea5e9', c2: '#075985' },
    { re: /ศัลย|Surgery/i,                            ic: 'healing',          c: '#4f46e5', c2: '#3730a3' },
    { re: /OPD|ผู้ป่วยนอก/i,                         ic: 'stethoscope',      c: '#22c55e', c2: '#15803d' },
  ];

  // Icon/color mapping for DRUG names / categories
  const DRUG_MAP = [
    { re: /Paracet|พาราเซตา|Acetamin|ปวด/i,          ic: 'healing',          c: '#22c55e', c2: '#15803d' },
    { re: /Amox|Cefa|Cipro|เพนิ|Antibio|ปฏิชีวนะ/i,   ic: 'vaccines',         c: '#0d9488', c2: '#115e59' },
    { re: /Insulin|เบาหวาน|Diabet|Metformin/i,       ic: 'water_drop',       c: '#0ea5e9', c2: '#075985' },
    { re: /Vitamin|วิตามิน|Multivit/i,                ic: 'nutrition',        c: '#f59e0b', c2: '#b45309' },
    { re: /Amlod|Losar|Enala|ความดัน|Hyperten/i,     ic: 'favorite',         c: '#e11d48', c2: '#9f1239' },
    { re: /Simva|Ator|Statin|ไขมัน|cholesterol/i,    ic: 'water_drop',       c: '#a855f7', c2: '#6b21a8' },
    { re: /Omeprazol|กระเพาะ|Ranitidine|antacid/i,   ic: 'medication_liquid',c: '#f97316', c2: '#c2410c' },
    { re: /Salbut|Asthma|หืด|Inhaler/i,              ic: 'air',              c: '#06b6d4', c2: '#0e7490' },
    { re: /Warfarin|Aspirin|เลือด|Anti-?coag/i,      ic: 'bloodtype',        c: '#dc2626', c2: '#7f1d1d' },
    { re: /น้ำเกลือ|IV|Saline|NSS/i,                  ic: 'water_full',       c: '#0891b2', c2: '#155e75' },
    { re: /ฉีด|Injection|Syringe/i,                   ic: 'vaccines',         c: '#8b5cf6', c2: '#6d28d9' },
    { re: /Cream|ขี้ผึ้ง|ointment|topical/i,          ic: 'sanitizer',        c: '#10b981', c2: '#047857' },
  ];

  // Icon/color mapping for PATIENT RIGHTS (pttype)
  const PTTYPE_MAP = [
    { re: /บัตรทอง|UC|สปสช|30\s*บาท|30b|universal/i,            ic: 'credit_card',    c: '#059669', c2: '#047857' },
    { re: /ข้าราชการ|ราชการ|เบิกได้|ตรงไม่เบิก|Civil\s*serv/i,   ic: 'badge',          c: '#4f46e5', c2: '#3730a3' },
    { re: /ประกันสังคม|ม\.33|ม\.39|ม\.40|SSO|Social\s*Sec/i,     ic: 'security',       c: '#0891b2', c2: '#0e7490' },
    { re: /เงินสด|ชำระเอง|ชำระเงิน|จ่ายเอง|Cash|Self.?pay/i,     ic: 'payments',       c: '#f59e0b', c2: '#b45309' },
    { re: /อุบัติเหตุ|ประกัน\s*อุบัติ|Accident/i,                 ic: 'emergency',      c: '#dc2626', c2: '#991b1b' },
    { re: /ต่างด้าว|ต่างชาติ|Foreign|Alien|Myanmar|ลาว|กัมพูชา/i, ic: 'public',         c: '#64748b', c2: '#334155' },
    { re: /รัฐวิสาหกิจ|SOE|EGAT|PTT|MEA|PEA/i,                   ic: 'domain',         c: '#8b5cf6', c2: '#6d28d9' },
    { re: /ประกัน|Insurance|บริษัท|Company|เอกชน/i,               ic: 'business_center',c: '#0ea5e9', c2: '#075985' },
    { re: /พนักงาน|Employee|Staff|ลูกจ้าง/i,                       ic: 'work',           c: '#10b981', c2: '#047857' },
  ];

  // Icon/color mapping for INCOME categories
  const INCOME_MAP = [
    { re: /ยา|Drug|Pharm/i,                          ic: 'medication',       c: '#f97316', c2: '#c2410c' },
    { re: /ห้อง|Room|ward|เตียง|bed/i,               ic: 'bed',              c: '#7c3aed', c2: '#5b21b6' },
    { re: /แพทย์|Doctor|ค่าตรวจ|Consult/i,           ic: 'medical_information', c: '#4f46e5', c2: '#3730a3' },
    { re: /Lab|ตรวจ.*เลือด|ปฏิบัติการ/i,             ic: 'biotech',          c: '#0d9488', c2: '#115e59' },
    { re: /รังสี|เอกซเรย์|X-?ray|CT|MRI/i,            ic: 'radiology',        c: '#ea580c', c2: '#9a3412' },
    { re: /อาหาร|Food|Meal/i,                        ic: 'restaurant',       c: '#f59e0b', c2: '#b45309' },
    { re: /ผ่าตัด|OR|surgery/i,                       ic: 'medical_services', c: '#dc2626', c2: '#7f1d1d' },
    { re: /กายภาพ|Physical|PT/i,                     ic: 'accessibility_new',c: '#0891b2', c2: '#155e75' },
    { re: /อุปกรณ์|Equip|Suppl|เวชภัณฑ์/i,           ic: 'inventory_2',      c: '#64748b', c2: '#334155' },
    { re: /คลอด|Deliver|สูติ/i,                       ic: 'pregnant_woman',   c: '#ec4899', c2: '#be185d' },
    { re: /ทันตกรรม|Dental|ฟัน/i,                    ic: 'dentistry',        c: '#06b6d4', c2: '#0e7490' },
    { re: /บริการ|Service|Fee/i,                     ic: 'receipt_long',     c: '#059669', c2: '#047857' },
  ];

  const MAPS = { dept: DEPT_MAP, drug: DRUG_MAP, income: INCOME_MAP, pttype: PTTYPE_MAP };

  function style(name, kind) {
    const map = MAPS[kind] || DEPT_MAP;
    const n = String(name || '');
    for (const m of map) if (m.re.test(n)) return m;
    // Sensible default per kind
    if (kind === 'drug')   return { ic: 'medication',   c: '#f97316', c2: '#c2410c' };
    if (kind === 'income') return { ic: 'payments',     c: '#059669', c2: '#047857' };
    if (kind === 'pttype') return { ic: 'verified_user',c: '#6366f1', c2: '#4338ca' };
    return { ic: 'domain', c: '#64748b', c2: '#334155' };
  }

  function isAdmitDept(name) {
    const n = String(name || '');
    return /^\s*012\s*ตึกผู้ป่วยใน/.test(n) || /ตึกผู้ป่วยใน|IPD|หอผู้ป่วย/i.test(n);
  }

  function fmtNumber(n) {
    return Number(n || 0).toLocaleString('th-TH');
  }
  function fmtMoney(n) {
    const v = Number(n || 0);
    const abs = Math.abs(v);
    if (abs >= 1e6) return (v / 1e6).toFixed(2) + ' ล้าน';
    if (abs >= 1e3) return (v / 1e3).toFixed(1) + 'K';
    return Math.round(v).toLocaleString('th-TH');
  }
  function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g,
      c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
  }

  /**
   * @param container HTMLElement — will be filled with 4 cards
   * @param rows Array — each row: { name, patients, visits/amount/qty/admissions, pct }
   * @param opts { kind: 'dept'|'drug'|'income', metric: 'visits'|'amount'|'qty'|'admissions', metricLabel: str, subFn: (row)=>str }
   */
  function render(container, rows, opts) {
    const kind = opts?.kind || 'dept';
    const metric = opts?.metric || 'visits';
    const metricLabel = opts?.metricLabel || 'visits';
    const subFn = opts?.subFn || (r => `${fmtNumber(r.patients)} คน · <span class="dep-pct">${r.pct || 0}%</span>`);
    const showAdmit = !!opts?.showAdmit; // OPD only

    if (!Array.isArray(rows) || !rows.length) {
      container.innerHTML = '<div class="text-muted text-center small py-3" style="grid-column:1/-1">ไม่มีข้อมูลในช่วงที่เลือก</div>';
      return;
    }
    const parts = [];
    for (let i = 0; i < 4; i++) {
      const r = rows[i];
      if (!r) {
        parts.push(`<div class="dep-card" style="opacity:.4">
          <div class="dep-ic" style="background:linear-gradient(135deg,#cbd5e1,#94a3b8)"><span class="msi">remove</span></div>
          <div class="dep-body"><div class="dep-name">—</div><div class="dep-meta">ไม่มีข้อมูล</div></div>
        </div>`);
        continue;
      }
      const st = style(r.name, kind);
      const badge = showAdmit && isAdmitDept(r.name)
        ? '<span class="badge-warn red ms-1"><span class="msi">warning</span>ADMIT</span>'
        : '';
      const metricValue = (metric === 'amount') ? '฿ ' + fmtMoney(r[metric]) : fmtNumber(r[metric]);

      parts.push(`<div class="dep-card" style="--dep-c:${st.c}; --dep-c2:${st.c2}" data-code="${esc(r.code || '')}">
        <div class="dep-rank">#${i+1}</div>
        <div class="dep-ic"><span class="msi">${st.ic}</span></div>
        <div class="dep-body">
          <div class="dep-name" title="${esc(r.name)}">${esc(r.name)}${badge}</div>
          <div class="dep-meta">${subFn(r)}</div>
          <div class="dep-value">${metricValue} <small>${esc(metricLabel)}</small></div>
        </div>
      </div>`);
    }
    container.innerHTML = parts.join('');
  }

  return { render, style, isAdmitDept, fmtNumber, fmtMoney, esc };
})();
