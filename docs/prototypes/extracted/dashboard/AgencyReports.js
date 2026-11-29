
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { p: 1 }; }
  renderVals() {
    const tabSt = (on) => 'height: 40px; padding: 0 14px; border-radius: 12px; font-family: inherit; font-size: 13px; font-weight: 800; cursor: pointer; ' + (on ? 'background: #0B4235; color: #FFFFFF; border: 0' : 'background: #FFFFFF; color: #33463F; border: 1px solid #D8E2D9');
    const S = [{"name": "آخر 7 أيام", "k": [["المبيعات", "214K ج.م", "↑ 9%"], ["الحجوزات", "41", "↑ 6"], ["عمولة Traway", "21.4K ج.م", "10%"], ["صافي المستحق", "192.6K ج.م", "↑ 9%"]], "v": [24, 31, 28, 35, 22, 41, 33], "l": ["الأحد", "الاثنين", "الثلاثاء", "الأربعاء", "الخميس", "الجمعة", "السبت"]}, {"name": "هذا الشهر", "k": [["المبيعات", "842K ج.م", "↑ 14%"], ["الحجوزات", "186", "↑ 9%"], ["عمولة Traway", "84.2K ج.م", "10%"], ["صافي المستحق", "757.8K ج.م", "↑ 14%"]], "v": [142, 168, 151, 196, 185], "l": ["أسبوع 1", "أسبوع 2", "أسبوع 3", "أسبوع 4", "الحالي"]}, {"name": "هذه السنة", "k": [["المبيعات", "8.4M ج.م", "↑ 31%"], ["الحجوزات", "1,904", "↑ 22%"], ["عمولة Traway", "840K ج.م", "10%"], ["صافي المستحق", "7.56M ج.م", "↑ 31%"]], "v": [520, 480, 610, 690, 740, 580, 910, 980, 760, 720, 842], "l": ["ينا", "فبر", "مار", "أبر", "ماي", "يون", "يول", "أغس", "سبت", "أكت", "نوف"]}];
    const s = this.state, cur = S[s.p], mx = Math.max.apply(null, cur.v);
    return { exp: () => this.setState({ exported: true }), expLabel: (this.state || {}).exported ? 'تم تجهيز الملف ✓' : 'تصدير Excel',
      periods: S.map((x, i) => ({ label: x.name, on: i === s.p ? 'true' : 'false', pick: () => this.setState({ p: i }), style: tabSt(i === s.p) })),
      kpis: cur.k.map(k => ({ label: k[0], value: k[1], delta: k[2] })),
      bars: cur.v.map((v, i) => ({ v: String(v), l: cur.l[i], style: 'width: 70%; max-width: 34px; border-radius: 8px 8px 3px 3px; display: block; transition: height .35s ease; height: ' + Math.round(v / mx * 160) + 'px; background: ' + (i === cur.v.length - 1 ? '#F9C443' : '#0D766F') }))
    };
  }
}
