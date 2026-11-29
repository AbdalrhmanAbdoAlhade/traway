
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { tab: 0, sel: -1, rf: {} }; }
  renderVals() {
    const sw = (on, dis) => 'width: 44px; height: 26px; border-radius: 13px; border: 0; padding: 0; position: relative; flex-shrink: 0; transition: background-color .2s ease; cursor: ' + (dis ? 'not-allowed' : 'pointer') + '; background: ' + (on ? (dis ? '#8DBBA6' : '#0D766F') : '#C9D8CF');
    const knob = (on) => 'position: absolute; top: 3px; width: 20px; height: 20px; border-radius: 10px; background: #FFFFFF; box-shadow: 0 1px 3px rgba(0,0,0,.2); transition: left .2s ease; display: block; left: ' + (on ? '3px' : '21px');
    const CH = { green: 'background: #DDF3E6; color: #0B5F3A', gold: 'background: #FFF1CC; color: #6E4A00', red: 'background: #FDE7E5; color: #A21C12', teal: 'background: #E1EFEA; color: #0B5A55', gray: 'background: #ECEFEA; color: #44544E', blue: 'background: #E3ECF8; color: #1D4F91' };
    const chip = (c) => 'display: inline-flex; width: fit-content; align-items: center; height: 24px; padding: 0 10px; border-radius: 12px; font-size: 12px; font-weight: 700; white-space: nowrap; ' + CH[c];const tabSt = (on) => 'height: 40px; padding: 0 14px; border-radius: 12px; font-family: inherit; font-size: 13px; font-weight: 800; cursor: pointer; ' + (on ? 'background: #0B4235; color: #FFFFFF; border: 0' : 'background: #FFFFFF; color: #33463F; border: 1px solid #D8E2D9');
    const B = [['TW-48213', 'محمد علي', 'طيران · القاهرة ← دبي · مصر للطيران', '—', 18450, 1, 'مؤكد', 'green'], ['TW-48211', 'مارك هوفمان', 'فندق · جناح عائلي · 5 ليالي', 'منتجع شاطئ النخلة', 47000, 2, 'مؤكد', 'green'],
      ['TW-48209', 'سارة حسن', 'فندق · ديلوكس إطلالة بحر · 7 ليالي', 'منتجع شاطئ النخلة', 40600, 2, 'مقيم', 'teal'], ['TW-48201', 'خالد مصطفى', 'تأشيرة · الإمارات سياحية 30 يوم', 'رحلات النيل', 4950, 4, 'قيد المراجعة', 'gold'],
      ['TW-48197', 'نور الدين', 'رحلة · جورجيا 7 أيام · 2 أفراد', 'رحلات النيل', 79800, 3, 'جديد', 'gold'], ['TW-48190', 'ياسمين فاروق', 'eSIM · تركيا 10GB · 15 يوم', '—', 650, 5, 'مفعّلة', 'green'],
      ['TW-48186', 'رامي حسين', 'طيران · القاهرة ← إسطنبول · التركية', '—', 15200, 1, 'مؤكد', 'green'], ['TW-48184', 'عمر شريف', 'فندق · سوبيريور حديقة', 'فندق النيل جراند', 9800, 2, 'ملغي · مسترد', 'red']];
    const T = ['الكل', 'طيران', 'فنادق', 'رحلات', 'تأشيرات', 'eSIM'];
    const s = this.state, f = (v) => Math.round(v).toLocaleString('en-US') + ' ج.م';
    const st = (b) => (s.rf[b[0]] ? ['ملغي · مسترد', 'red'] : [b[6], b[7]]);
    const b = s.sel >= 0 ? B[s.sel] : null;
    return { exp: () => this.setState({ exported: true }), expLabel: (this.state || {}).exported ? 'تم تجهيز الملف ✓' : 'تصدير',
      tabs: T.map((t, i) => ({ label: t, n: String(B.filter(x => i === 0 || x[5] === i).length), on: i === s.tab ? 'true' : 'false', pick: () => this.setState({ tab: i }), style: tabSt(i === s.tab) })),
      heads: ['رقم الحجز', 'العميل', 'الخدمة', 'الشريك', 'المبلغ', 'الحالة'],
      rows: B.filter(x => s.tab === 0 || x[5] === s.tab).map(x => ({ id: x[0], name: x[1], item: x[2], partner: x[3], amount: f(x[4]), status: st(x)[0], chip: chip(st(x)[1]), open: () => this.setState({ sel: B.indexOf(x) }) })),
      hasSel: !!b, close: () => this.setState({ sel: -1 }),
      sel: b ? { id: b[0], status: st(b)[0], chip: chip(st(b)[1]), facts: [['العميل', b[1]], ['الخدمة', b[2]], ['الشريك', b[3]], ['المبلغ', f(b[4])], ['عمولة Traway', b[3] === '—' ? 'هامش المنصة' : f(b[4] * 0.12)], ['وسيلة الدفع', 'Visa •••• 4821']].map(x => ({ k: x[0], v: x[1] })) } : { id: '', status: '', chip: '', facts: [] },
      canRefund: !!b && st(b)[1] !== 'red', refund: () => { const rf = Object.assign({}, s.rf); rf[b[0]] = true; this.setState({ rf }); }
    };
  }
}
