
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { a: 4, b: 11 }; }
  renderVals() {
    const a = this.state.a, b = this.state.b;
    const prices = { 2: '9.8', 3: '9.4', 4: '8.9', 5: '10.2', 6: '11', 8: '8.7', 9: '8.6', 10: '9.1', 11: '9.3', 15: '8.5', 16: '8.4', 18: '12.6', 19: '13.1', 22: '14.8', 23: '15.2' };
    const wd = ['السبت', 'الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة'];
    const lbl = (d) => d ? (wd[(d + 2) % 7] + '، ' + d + ' ديسمبر') : 'اختار التاريخ';
    const cells = [];
    for (let i = 0; i < 3; i++) cells.push({ blank: true, day: false });
    for (let d = 1; d <= 31; d++) {
      const isA = d === a, isB = d === b, inR = a && b && d > a && d < b, on = isA || isB;
      const p = prices[d] || '';
      const cheap = p && parseFloat(p) < 8.8;
      const past = false;
      let band = 'height: 48px; display: flex; ';
      if (inR) band += 'background: #E3EFE8;';
      if (isA && b) band += 'background: linear-gradient(to left, transparent 50%, #E3EFE8 50%);';
      if (isB && a) band += 'background: linear-gradient(to right, transparent 50%, #E3EFE8 50%);';
      cells.push({ blank: false, day: true, n: d, price: p, on: on ? 'true' : 'false', aria: lbl(d),
        band: band,
        style: 'width: 100%; height: 48px; border: 0; padding: 0; border-radius: 14px; font-family: inherit; display: flex; flex-direction: column; align-items: center; justify-content: center; line-height: 1.15; cursor: pointer; ' + (on ? 'background: #0B4235; color: #FFFFFF' : 'background: transparent; color: #0B4235'),
        priceStyle: 'font-size: 9px; font-weight: 700; color: ' + (on ? '#F9C443' : cheap ? '#0B5F3A' : '#5B6B65'),
        pick: () => {
          if (!a || (a && b)) this.setState({ a: d, b: null });
          else if (d > a) this.setState({ b: d });
          else this.setState({ a: d, b: null });
        } });
    }
    const box = (on) => 'border-radius: 16px; padding: 8px 12px; display: flex; flex-direction: column; line-height: 1.35; background: #FFFFFF; border: ' + (on ? '2px solid #0D766F' : '1.5px solid #E3E8DF');
    const nights = a && b ? (b - a) : 0;
    return { cells, goLabel: lbl(a), backLabel: lbl(b), goBox: box(!b), backBox: box(a && !b ? true : false),
      cta: nights ? 'تأكيد الموعد الجديد · فرق 650 ج.م' : 'اختار تاريخ العودة' };
  }
}
