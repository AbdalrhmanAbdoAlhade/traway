
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { sel: 0 }; }
  renderVals() {
    const list = [
      { title: 'بطاقة بنكية', sub: 'Visa · Mastercard · Meeza' },
      { title: 'محفظة إلكترونية', sub: 'ادفع من محفظة موبايلك' },
      { title: 'Apple Pay', sub: 'دفع سريع بلمسة' }
    ];
    const sel = this.state.sel;
    const methods = list.map((m, i) => {
      const on = i === sel;
      return Object.assign({}, m, {
        checked: on ? 'true' : 'false',
        pick: () => this.setState({ sel: i }),
        style: 'width: 100%; min-height: 60px; border-radius: 16px; background: #FFFFFF; padding: 10px 14px; display: flex; align-items: center; gap: 12px; font-family: inherit; cursor: pointer; box-sizing: border-box; border: ' + (on ? '2px solid #0D766F; box-shadow: 0 6px 16px rgba(13,118,111,0.12)' : '1.5px solid #E3E8DF'),
        dot: 'width: 22px; height: 22px; border-radius: 11px; box-sizing: border-box; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border: 2px solid ' + (on ? '#0D766F' : '#B8C7BE'),
        inner: 'width: 10px; height: 10px; border-radius: 5px; display: block; background: ' + (on ? '#0D766F' : 'transparent')
      });
    });
    return { methods, isCard: sel === 0 };
  }
}
