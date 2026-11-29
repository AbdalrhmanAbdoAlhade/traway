
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { tab: 0, sel: -1, done: {}, cx: {}, ask: false }; }
  renderVals() {
    const sw = (on, dis) => 'width: 44px; height: 26px; border-radius: 13px; border: 0; padding: 0; position: relative; flex-shrink: 0; transition: background-color .2s ease; cursor: ' + (dis ? 'not-allowed' : 'pointer') + '; background: ' + (on ? (dis ? '#8DBBA6' : '#0D766F') : '#C9D8CF');
    const knob = (on) => 'position: absolute; top: 3px; width: 20px; height: 20px; border-radius: 10px; background: #FFFFFF; box-shadow: 0 1px 3px rgba(0,0,0,.2); transition: left .2s ease; display: block; left: ' + (on ? '3px' : '21px');
    const CH = { green: 'background: #DDF3E6; color: #0B5F3A', gold: 'background: #FFF1CC; color: #6E4A00', red: 'background: #FDE7E5; color: #A21C12', teal: 'background: #E1EFEA; color: #0B5A55', gray: 'background: #ECEFEA; color: #44544E', blue: 'background: #E3ECF8; color: #1D4F91' };
    const chip = (c) => 'display: inline-flex; width: fit-content; align-items: center; height: 24px; padding: 0 10px; border-radius: 12px; font-size: 12px; font-weight: 700; white-space: nowrap; ' + CH[c];
    const I = { lake: '/_blob/8d0591384cadd244a94951d566b33127', kyoto: '/_blob/7ac041dbf20a0d0d23c0bb5d3eaccfd7', venice: '/_blob/550e1fe9b0aeffd4cd2819d3e82c7277', hikers: '/_blob/f6d61f95847e9cd1d6b37aa1c66e4d21', dubai: '/_blob/46310707d7a29e6724e0f7441ad34552' };
    const B = [
      ['TW-48197', 'نور الدين', 'رحلة · جورجيا 7 أيام', '3 ديسمبر', 79800, 'جديد', 'gold', 1, 'lake', 2],
      ['TW-48201', 'خالد مصطفى', 'تأشيرة · الإمارات سياحية 30 يوم', '20 نوفمبر', 4950, 'جديد', 'gold', 1, 'dubai', 1],
      ['TW-48176', 'ريهام عادل', 'رحلة · اليابان 10 أيام', '15 ديسمبر', 236000, 'مؤكد', 'green', 2, 'kyoto', 2],
      ['TW-48160', 'أحمد مراد', 'رحلة · مغامرة سيناء', '28 نوفمبر', 14400, 'مؤكد', 'green', 2, 'hikers', 3],
      ['TW-48152', 'مي سليم', 'رحلة · إيطاليا 8 أيام', '22 ديسمبر', 86500, 'مؤكد', 'green', 2, 'venice', 1],
      ['TW-48133', 'سارة حسن', 'تأشيرة · جورجيا إلكترونية', '12 نوفمبر', 2800, 'مكتمل', 'teal', 3, 'lake', 1],
      ['TW-48101', 'كريم عاطف', 'رحلة · جورجيا 7 أيام', '3 ديسمبر', 39900, 'ملغي · مسترد', 'red', 4, 'lake', 1]
    ];
    const T = [['الكل', 0], ['جديدة', 1], ['مؤكدة', 2], ['مكتملة', 3], ['ملغية', 4]];
    const s = this.state;
    const st = (b) => (s.cx[b[0]] ? ['ملغي · مسترد', 'red', 4] : (s.done[b[0]] ? ['مؤكد', 'green', 2] : [b[5], b[6], b[7]]));
    const f = (v) => Math.round(v).toLocaleString('en-US') + ' ج.م';
    const rows = B.filter(b => T[s.tab][1] === 0 || st(b)[2] === T[s.tab][1]);
    const b = s.sel >= 0 ? B[s.sel] : null;
    const names = [['نور الدين', 'بالغ · جواز A2219843'], ['هدى الدين', 'بالغ · جواز A2219877'], ['آدم نور', 'طفل · 8 سنوات']];
    const isNew = b && st(b)[2] === 1;
    return { exp: () => this.setState({ exported: true }), expLabel: (this.state || {}).exported ? 'تم تجهيز الملف ✓' : 'تصدير',
      tabs: T.map((t, i) => ({ label: t[0], on: i === s.tab ? 'true' : 'false', pick: () => this.setState({ tab: i }),
        style: 'height: 40px; padding: 0 14px; border-radius: 12px; font-family: inherit; font-size: 13px; font-weight: 800; cursor: pointer; ' + (i === s.tab ? 'background: #0B4235; color: #FFFFFF; border: 0' : 'background: #FFFFFF; color: #33463F; border: 1px solid #D8E2D9') })),
      heads: ['رقم الحجز', 'العميل', 'الخدمة', 'التاريخ', 'المبلغ', 'الحالة'],
      rows: rows.map(r => ({ id: r[0], name: r[1], item: r[2], date: r[3], amount: f(r[4]), status: st(r)[0], chip: chip(st(r)[1]), open: () => this.setState({ sel: B.indexOf(r), ask: false }) })),
      hasSel: !!b, close: () => this.setState({ sel: -1, ask: false }),
      askCancel: !!b && s.ask, cancel: () => this.setState({ ask: true }), noCancel: () => this.setState({ ask: false }),
      doCancel: () => { const cx = Object.assign({}, s.cx); cx[b[0]] = true; this.setState({ cx, ask: false }); },
      canAct: !!b && !s.ask && st(b)[2] <= 2,
      sel: b ? { id: b[0], item: b[2], img: I[b[8]], status: st(b)[0], chip: chip(st(b)[1]), amount: f(b[4]), comm: f(b[4] * 0.1), net: f(b[4] * 0.9),
        facts: [['العميل', b[1]], ['تاريخ السفر', b[3]], ['عدد المسافرين', String(b[9])], ['وسيلة الدفع', 'Visa •••• 4821']].map(x => ({ k: x[0], v: x[1] })),
        pax: names.slice(0, b[9]).map(p => ({ i: p[0][0], n: p[0], s: p[1] })) } : { id: '', item: '', img: '', status: '', chip: '', amount: '', comm: '', net: '', facts: [], pax: [] },
      confirm: () => { if (isNew) { const done = Object.assign({}, s.done); done[b[0]] = true; this.setState({ done }); } },
      confirmLabel: isNew ? 'تأكيد الحجز' : 'تم التأكيد ✓',
      confirmStyle: 'flex: 1; height: 48px; border-radius: 12px; border: 0; font-family: inherit; font-size: 15px; font-weight: 800; ' + (isNew ? 'background: #0B4235; color: #FFFFFF; cursor: pointer' : 'background: #DDF3E6; color: #0B5F3A')
    };
  }
}
