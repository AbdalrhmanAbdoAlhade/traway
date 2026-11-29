
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { tab: 0 }; }
  renderVals() {
    const sw = (on, dis) => 'width: 44px; height: 26px; border-radius: 13px; border: 0; padding: 0; position: relative; flex-shrink: 0; transition: background-color .2s ease; cursor: ' + (dis ? 'not-allowed' : 'pointer') + '; background: ' + (on ? (dis ? '#8DBBA6' : '#0D766F') : '#C9D8CF');
    const knob = (on) => 'position: absolute; top: 3px; width: 20px; height: 20px; border-radius: 10px; background: #FFFFFF; box-shadow: 0 1px 3px rgba(0,0,0,.2); transition: left .2s ease; display: block; left: ' + (on ? '3px' : '21px');
    const CH = { green: 'background: #DDF3E6; color: #0B5F3A', gold: 'background: #FFF1CC; color: #6E4A00', red: 'background: #FDE7E5; color: #A21C12', teal: 'background: #E1EFEA; color: #0B5A55', gray: 'background: #ECEFEA; color: #44544E', blue: 'background: #E3ECF8; color: #1D4F91' };
    const chip = (c) => 'display: inline-flex; width: fit-content; align-items: center; height: 24px; padding: 0 10px; border-radius: 12px; font-size: 12px; font-weight: 700; white-space: nowrap; ' + CH[c];
    const I = { lake: '/_blob/8d0591384cadd244a94951d566b33127', kyoto: '/_blob/7ac041dbf20a0d0d23c0bb5d3eaccfd7', venice: '/_blob/550e1fe9b0aeffd4cd2819d3e82c7277', hikers: '/_blob/f6d61f95847e9cd1d6b37aa1c66e4d21', santorini: '/_blob/53708a690094a52ca8d030f7230ba328', maldives: '/_blob/f0a4fd69e32abbe8e6eaa5dfd661680b', dubai: '/_blob/46310707d7a29e6724e0f7441ad34552' };
    const L = [
      ['lake', 'جورجيا 7 أيام · تبليسي وباتومي', 'برنامج متكامل · 3 ديسمبر · 25 مقعد', '39,900 ج.م', '22 / 25 محجوز', 'منشورة', 'green', 1],
      ['kyoto', 'اليابان 10 أيام · طوكيو وكيوتو', 'برنامج متكامل · 15 ديسمبر · 20 مقعد', '118,000 ج.م', '11 / 20 محجوز', 'منشورة', 'green', 1],
      ['venice', 'إيطاليا 8 أيام · روما وفينيسيا', 'برنامج متكامل · 22 ديسمبر · 25 مقعد', '86,500 ج.م', '16 / 25 محجوز', 'منشورة', 'green', 1],
      ['hikers', 'مغامرة سيناء · سانت كاترين', 'مغامرات · 28 نوفمبر · 30 مقعد', '4,800 ج.م', '28 / 30 محجوز', 'منشورة', 'green', 1],
      ['santorini', 'اليونان 6 أيام · أثينا وسانتوريني', 'برنامج متكامل · يناير 2027', '72,000 ج.م', 'لسه متنشرتش', 'بمراجعة Traway', 'gold', 2],
      ['dubai', 'جولة دبي ليوم واحد', 'جولة يومية · يوميًا', '2,950 ج.م', 'مسودة', 'مسودة', 'gray', 3],
      ['maldives', 'المالديف 5 ليالي · شهر العسل', 'برنامج متكامل · انتهت', '96,000 ج.م', '18 / 18 محجوز', 'منتهية', 'gray', 4]
    ];
    const T = [['الكل', 0], ['منشورة', 1], ['بالمراجعة', 2], ['مسودات', 3], ['منتهية', 4]];
    const s = this.state.tab;
    const list = L.filter(x => T[s][1] === 0 || x[7] === T[s][1]);
    return {
      tabs: T.map((t, i) => ({ label: t[0], n: String(L.filter(x => t[1] === 0 || x[7] === t[1]).length), on: i === s ? 'true' : 'false', pick: () => this.setState({ tab: i }),
        style: 'height: 40px; padding: 0 14px; border-radius: 12px; font-family: inherit; font-size: 13px; font-weight: 800; cursor: pointer; ' + (i === s ? 'background: #0B4235; color: #FFFFFF; border: 0' : 'background: #FFFFFF; color: #33463F; border: 1px solid #D8E2D9') })),
      list: list.map(x => ({ img: I[x[0]], name: x[1], meta: x[2], price: x[3], booked: x[4], status: x[5], chip: chip(x[6]), chipPos: '' }))
    };
  }
}
