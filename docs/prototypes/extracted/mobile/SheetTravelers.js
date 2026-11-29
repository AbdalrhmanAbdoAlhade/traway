
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { ad: 2, ch: 1, inf: 0, cls: 0 }; }
  renderVals() {
    const s = this.state, total = s.ad + s.ch + s.inf;
    const btn = (enabled, dark) => 'width: 44px; height: 44px; border-radius: 14px; display: flex; align-items: center; justify-content: center; cursor: ' + (enabled ? 'pointer' : 'not-allowed') + '; ' + (!enabled ? 'border: 1.5px solid #E3E8DF; background: #F2F5EE; color: #A7B5AF' : dark ? 'border: 0; background: #0B4235; color: #F9C443' : 'border: 1.5px solid #D8E2D9; background: #FFFFFF; color: #0B4235');
    const def = [
      { k: 'ad', label: 'بالغين', sub: '12 سنة فأكثر', min: 1, max: 9 },
      { k: 'ch', label: 'أطفال', sub: 'من 2 لـ 11 سنة', min: 0, max: 8 },
      { k: 'inf', label: 'رضّع', sub: 'أقل من سنتين', min: 0, max: s.ad }
    ];
    const rows = def.map(d => {
      const n = s[d.k], canDec = n > d.min, canInc = n < d.max && total < 9;
      return { label: d.label, sub: d.sub, n,
        decA: 'تقليل ' + d.label, incA: 'زيادة ' + d.label,
        decStyle: btn(canDec, false), incStyle: btn(canInc, true),
        dec: () => { if (canDec) { const o = {}; o[d.k] = n - 1; if (d.k === 'ad' && s.inf > n - 1) o.inf = n - 1; this.setState(o); } },
        inc: () => { if (canInc) { const o = {}; o[d.k] = n + 1; this.setState(o); } } };
    });
    const cl = ['اقتصادية', 'اقتصادية مميزة', 'رجال أعمال', 'الدرجة الأولى'];
    return { rows,
      classes: cl.map((l, i) => ({ label: l, on: i === s.cls ? 'true' : 'false', pick: () => this.setState({ cls: i }),
        style: 'height: 48px; border-radius: 14px; font-family: inherit; font-size: 14px; cursor: pointer; ' + (i === s.cls ? 'border: 2px solid #0D766F; background: #E3EFE8; color: #0B4235; font-weight: 800' : 'border: 1.5px solid #D8E2D9; background: #FFFFFF; color: #33463F; font-weight: 600') })),
      cta: 'تأكيد · ' + total + ' مسافرين · ' + cl[s.cls] };
  }
}
