
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { tab: 0 }; }
  renderVals() {
    const CH = { green: 'background: #DDF3E6; color: #0B5F3A', gold: 'background: #FFF1CC; color: #6E4A00', red: 'background: #FDE7E5; color: #A21C12', gray: 'background: #ECEFEA; color: #44544E' };
    const chip = (c) => 'display: inline-flex; align-items: center; height: 24px; padding: 0 10px; border-radius: 12px; font-size: 12px; font-weight: 700; white-space: nowrap; ' + CH[c];
    const I = { a: '/_blob/46310707d7a29e6724e0f7441ad34552', b: '/_blob/6a32a5fccb1f394f066c0478a584bf0d', c: '/_blob/550e1fe9b0aeffd4cd2819d3e82c7277', d: '/_blob/7ac041dbf20a0d0d23c0bb5d3eaccfd7',
      h1: '/_blob/e74153906981cd2b03e7dbc7a6b9329f', h2: '/_blob/dae404f891fe81e2d4edba8a063af8ad', h3: '/_blob/f91e6d12c854487011dac5a5666bd5a6', h4: '/_blob/9e273f420599dff8c0f7a8397dabc65b' };
    const T = [
      { label: 'شركات السياحة', heads: ['الشركة', 'رحلات نشطة', 'تأشيرات / شهر', 'الفريق', 'العمولة', 'الحالة', ''], rows: [
        ['a', 'رحلات النيل', 'القاهرة', '18', '142', '9 موظفين', '10%', 'نشط', 'green', 'إدارة'],
        ['b', 'جولدن تورز', 'الإسكندرية', '11', '64', '5 موظفين', '12%', 'مستند منتهي', 'red', 'مراجعة'],
        ['c', 'سفريات الأفق', 'القاهرة', '—', '—', '—', '—', 'بانتظار الموافقة', 'gold', 'مراجعة الطلب'],
        ['d', 'وجهات الشرق', 'المنصورة', '7', '38', '3 موظفين', '10%', 'نشط', 'green', 'إدارة'],
        ['a', 'سما ترافل', 'الجيزة', '0', '0', '2 موظفين', '10%', 'موقوف', 'gray', 'إدارة']] },
      { label: 'الفنادق', heads: ['الفندق', 'أنواع الغرف', 'نسبة الإشغال', 'الفريق', 'العمولة', 'الحالة', ''], rows: [
        ['h1', 'منتجع شاطئ النخلة', 'الغردقة · 5 نجوم', '6', '82%', '7 موظفين', '15%', 'نشط', 'green', 'إدارة'],
        ['h2', 'فندق النيل جراند', 'القاهرة · 5 نجوم', '9', '74%', '12 موظف', '13%', 'نشط', 'green', 'إدارة'],
        ['h3', 'فندق مرسى البحر', 'الغردقة · 4 نجوم', '—', '—', '—', '—', 'بانتظار الموافقة', 'gold', 'مراجعة الطلب'],
        ['h4', 'لاونج سويتس', 'شرم الشيخ · 4 نجوم', '4', '61%', '4 موظفين', '15%', 'نشط', 'green', 'إدارة']] },
      { label: 'طلبات الانضمام', heads: ['المتقدم', 'النوع', 'تاريخ الطلب', 'المستندات', 'العمولة المقترحة', 'الحالة', ''], rows: [
        ['c', 'سفريات الأفق', 'القاهرة', 'شركة سياحة', '18 نوفمبر', '3 / 3', '10%', 'بانتظار الموافقة', 'gold', 'مراجعة الطلب'],
        ['h3', 'فندق مرسى البحر', 'الغردقة', 'فندق', '17 نوفمبر', '2 / 3', '15%', 'مستندات ناقصة', 'red', 'مراجعة الطلب'],
        ['d', 'رواد الرحلات', 'أسيوط', 'شركة سياحة', '15 نوفمبر', '3 / 3', '10%', 'بانتظار الموافقة', 'gold', 'مراجعة الطلب']] }
    ];
    const s = this.state.tab, t = T[s];
    return {
      tabs: T.map((x, i) => ({ label: x.label, count: String(x.rows.length), on: i === s ? 'true' : 'false', pick: () => this.setState({ tab: i }),
        style: 'height: 38px; padding: 0 14px; border-radius: 10px; border: 0; font-family: inherit; font-size: 13px; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; ' + (i === s ? 'background: #0B4235; color: #FFFFFF' : 'background: transparent; color: #33463F'),
        badge: 'min-width: 22px; height: 20px; border-radius: 10px; font-size: 11px; display: inline-flex; align-items: center; justify-content: center; ' + (i === s ? 'background: #F9C443; color: #0B4235' : 'background: #ECEFEA; color: #33463F') })),
      heads: t.heads,
      rows: t.rows.map(r => ({ img: I[r[0]], name: r[1], city: r[2], c1: r[3], c2: r[4], team: r[5], comm: r[6], status: r[7], chip: chip(r[8]), action: r[9], href: r[9] === 'إدارة' ? (s === 1 ? 'AdminHotelPartner.dc.html' : 'AdminPartnerDetails.dc.html') : 'AdminPartnerReview.dc.html' }))
    };
  }
}
