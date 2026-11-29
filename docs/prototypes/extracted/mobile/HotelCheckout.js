
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { sel: 0, req: { 1: true } }; }
  renderVals() {
    const list = [
      { title: 'ادفع الآن', sub: 'بطاقة بنكية أو محفظة · خصم 5%' },
      { title: 'ادفع في الفندق', sub: 'تأكيد بالبطاقة بدون خصم مبلغ' }
    ];
    const totals = ['47,880', '50,400'];
    const sel = this.state.sel;
    const reqLabels = ['دور عالي', 'سرير كبير', 'وصول متأخر', 'غرفة هادئة'];
    const req = this.state.req;
    return {
      methods: list.map((m, i) => {
        const on = i === sel;
        return Object.assign({}, m, {
          checked: on ? 'true' : 'false',
          pick: () => this.setState({ sel: i }),
          style: 'width: 100%; min-height: 60px; border-radius: 16px; background: #FFFFFF; padding: 10px 14px; display: flex; align-items: center; gap: 12px; font-family: inherit; cursor: pointer; box-sizing: border-box; border: ' + (on ? '2px solid #0D766F; box-shadow: 0 6px 16px rgba(13,118,111,0.12)' : '1.5px solid #E3E8DF'),
          dot: 'width: 22px; height: 22px; border-radius: 11px; box-sizing: border-box; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border: 2px solid ' + (on ? '#0D766F' : '#B8C7BE'),
          inner: 'width: 10px; height: 10px; border-radius: 5px; display: block; background: ' + (on ? '#0D766F' : 'transparent')
        });
      }),
      reqs: reqLabels.map((l, i) => {
        const on = !!req[i];
        return {
          label: l, on: on ? 'true' : 'false',
          toggle: () => { const n = Object.assign({}, req); n[i] = !on; this.setState({ req: n }); },
          style: 'height: 40px; padding: 0 14px; border-radius: 20px; font-family: inherit; font-size: 13px; cursor: pointer; ' + (on ? 'border: 1.5px solid #0D766F; background: #E3EFE8; color: #0B4235; font-weight: 700' : 'border: 1.5px solid #D8E2D9; background: #FFFFFF; color: #33463F; font-weight: 600')
        };
      }),
      total: totals[sel],
      cta: sel === 0 ? 'ادفع ' + totals[0] + ' ج.م' : 'تأكيد الحجز'
    };
  }
}
