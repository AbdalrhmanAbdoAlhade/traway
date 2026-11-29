
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { tab: 0, st: {} }; }
  renderVals() {
    const sw = (on, dis) => 'width: 44px; height: 26px; border-radius: 13px; border: 0; padding: 0; position: relative; flex-shrink: 0; transition: background-color .2s ease; cursor: ' + (dis ? 'not-allowed' : 'pointer') + '; background: ' + (on ? (dis ? '#8DBBA6' : '#0D766F') : '#C9D8CF');
    const knob = (on) => 'position: absolute; top: 3px; width: 20px; height: 20px; border-radius: 10px; background: #FFFFFF; box-shadow: 0 1px 3px rgba(0,0,0,.2); transition: left .2s ease; display: block; left: ' + (on ? '3px' : '21px');
    const CH = { green: 'background: #DDF3E6; color: #0B5F3A', gold: 'background: #FFF1CC; color: #6E4A00', red: 'background: #FDE7E5; color: #A21C12', teal: 'background: #E1EFEA; color: #0B5A55', gray: 'background: #ECEFEA; color: #44544E', blue: 'background: #E3ECF8; color: #1D4F91' };
    const chip = (c) => 'display: inline-flex; width: fit-content; align-items: center; height: 24px; padding: 0 10px; border-radius: 12px; font-size: 12px; font-weight: 700; white-space: nowrap; ' + CH[c];
    const R = [
      ['TW-48209', 'سارة حسن', '2 بالغين', 'ديلوكس إطلالة بحر', '22 ← 29 نوفمبر', 40600, 1],
      ['TW-48211', 'مارك هوفمان', '2 بالغين + طفل', 'جناح عائلي', '22 ← 27 نوفمبر', 47000, 0],
      ['TW-48215', 'رنا أشرف', 'بالغ', 'سوبيريور حديقة', '22 ← 25 نوفمبر', 12600, 0],
      ['TW-48188', 'عائلة الشناوي', '4 بالغين', 'جناح ملكي', '19 ← 24 نوفمبر', 92500, 1],
      ['TW-48230', 'أمير جلال', '2 بالغين', 'ديلوكس إطلالة بحر', '3 ← 7 ديسمبر', 23200, 3],
      ['TW-48241', 'لينا عمرو', '2 بالغين', 'سوبيريور حديقة', '12 ← 15 ديسمبر', 12600, 3],
      ['TW-48184', 'عمر شريف', 'بالغ', 'سوبيريور حديقة', '18 ← 20 نوفمبر', 9800, 4]
    ];
    const S = [['وصول اليوم', 'gold', 'تسجيل وصول'], ['مقيم حالياً', 'green', 'تسجيل مغادرة'], ['غادر', 'gray', ''], ['قادم', 'blue', ''], ['ملغي · مسترد', 'red', '']];
    const T = [['الكل', -1], ['وصول اليوم', 0], ['مقيمين', 1], ['قادمة', 3], ['ملغية', 4]];
    const s = this.state;
    const cur = (r) => (s.st[r[0]] !== undefined ? s.st[r[0]] : r[6]);
    const f = (v) => Math.round(v).toLocaleString('en-US') + ' ج.م';
    return { exp: () => this.setState({ exported: true }), expLabel: (this.state || {}).exported ? 'تم تجهيز الملف ✓' : 'تصدير',
      tabs: T.map((t, i) => ({ label: t[0], n: String(R.filter(r => t[1] < 0 || cur(r) === t[1]).length), on: i === s.tab ? 'true' : 'false', pick: () => this.setState({ tab: i }),
        style: 'height: 40px; padding: 0 14px; border-radius: 12px; font-family: inherit; font-size: 13px; font-weight: 800; cursor: pointer; ' + (i === s.tab ? 'background: #0B4235; color: #FFFFFF; border: 0' : 'background: #FFFFFF; color: #33463F; border: 1px solid #D8E2D9') })),
      heads: ['رقم الحجز', 'الضيف', 'نوع الغرفة', 'التواريخ', 'المبلغ', 'الحالة', ''],
      rows: R.filter(r => T[s.tab][1] < 0 || cur(r) === T[s.tab][1]).map(r => { const c = cur(r); return { id: r[0], name: r[1], pax: r[2], room: r[3], dates: r[4], amount: f(r[5]), status: S[c][0], chip: chip(S[c][1]),
        canAct: !!S[c][2], actLabel: S[c][2], act: () => { const st = Object.assign({}, s.st); st[r[0]] = c === 0 ? 1 : 2; this.setState({ st }); } }; })
    };
  }
}
