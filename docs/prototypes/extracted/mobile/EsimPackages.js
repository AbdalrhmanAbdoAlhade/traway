
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { sel: 1 }; }
  renderVals() {
    const base = [
      { data: '3GB', days: 7, price: '450', popular: false },
      { data: '5GB', days: 15, price: '690', popular: true },
      { data: '10GB', days: 30, price: '1,150', popular: false }
    ];
    const sel = this.state.sel;
    const plans = base.map((p, i) => {
      const on = i === sel;
      return Object.assign({}, p, {
        checked: on ? 'true' : 'false',
        pick: () => this.setState({ sel: i }),
        cardStyle: 'width: 100%; min-height: 76px; border-radius: 20px; background: #FFFFFF; padding: 12px 16px; display: flex; align-items: center; gap: 14px; font-family: inherit; text-align: right; cursor: pointer; box-sizing: border-box; border: ' + (on ? '2px solid #0D766F; box-shadow: 0 6px 18px rgba(13,118,111,0.14)' : '1.5px solid #E3E8DF'),
        dotStyle: 'width: 24px; height: 24px; border-radius: 12px; box-sizing: border-box; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border: 2px solid ' + (on ? '#0D766F' : '#B8C7BE'),
        dotInner: 'width: 12px; height: 12px; border-radius: 6px; display: block; background: ' + (on ? '#0D766F' : 'transparent')
      });
    });
    return { plans, selData: base[sel].data + ' / ' + base[sel].days + ' يوم', selPrice: base[sel].price };
  }
}
