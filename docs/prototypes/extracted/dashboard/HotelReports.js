
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { p: 1 }; }
  renderVals() {
    const tabSt = (on) => 'height: 40px; padding: 0 14px; border-radius: 12px; font-family: inherit; font-size: 13px; font-weight: 800; cursor: pointer; ' + (on ? 'background: #0B4235; color: #FFFFFF; border: 0' : 'background: #FFFFFF; color: #33463F; border: 1px solid #D8E2D9');
    const S = [{"name": "آخر 7 أيام", "k": [["الإيرادات", "286K ج.م", "↑ 7%"], ["نسبة الإشغال", "84%", "↑ 3%"], ["متوسط سعر الليلة", "5,720 ج.م", "↑ 2%"], ["نسبة الإلغاء", "4%", "↓ 1%"]], "v": [36, 38, 41, 39, 46, 48, 38], "l": ["الأحد", "الاثنين", "الثلاثاء", "الأربعاء", "الخميس", "الجمعة", "السبت"]}, {"name": "هذا الشهر", "k": [["الإيرادات", "1.12M ج.م", "↑ 11%"], ["نسبة الإشغال", "82%", "↑ 6%"], ["متوسط سعر الليلة", "5,640 ج.م", "↑ 2.3%"], ["نسبة الإلغاء", "5%", "↓ 0.5%"]], "v": [248, 271, 292, 309], "l": ["أسبوع 1", "أسبوع 2", "أسبوع 3", "الحالي"]}, {"name": "هذه السنة", "k": [["الإيرادات", "11.8M ج.م", "↑ 24%"], ["نسبة الإشغال", "76%", "↑ 8%"], ["متوسط سعر الليلة", "5,210 ج.م", "↑ 6%"], ["نسبة الإلغاء", "6%", "↓ 1%"]], "v": [820, 790, 1010, 1180, 1090, 880, 1240, 1310, 1020, 1050, 1120], "l": ["ينا", "فبر", "مار", "أبر", "ماي", "يون", "يول", "أغس", "سبت", "أكت", "نوف"]}];
    const s = this.state, cur = S[s.p], mx = Math.max.apply(null, cur.v);
    return { exp: () => this.setState({ exported: true }), expLabel: (this.state || {}).exported ? 'تم تجهيز الملف ✓' : 'تصدير Excel',
      periods: S.map((x, i) => ({ label: x.name, on: i === s.p ? 'true' : 'false', pick: () => this.setState({ p: i }), style: tabSt(i === s.p) })),
      kpis: cur.k.map(k => ({ label: k[0], value: k[1], delta: k[2] })),
      bars: cur.v.map((v, i) => ({ v: String(v), l: cur.l[i], style: 'width: 70%; max-width: 34px; border-radius: 8px 8px 3px 3px; display: block; transition: height .35s ease; height: ' + Math.round(v / mx * 160) + 'px; background: ' + (i === cur.v.length - 1 ? '#F9C443' : '#0D766F') }))
    };
  }
}
