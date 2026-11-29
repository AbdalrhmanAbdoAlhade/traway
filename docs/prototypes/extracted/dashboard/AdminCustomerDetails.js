
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { off: false, ask: false }; }
  renderVals() {
    const s = this.state;
    return {
      stLabel: s.off ? 'موقوف' : 'نشط', stChip: 'height: 26px; padding: 0 12px; border-radius: 13px; font-size: 12px; font-weight: 800; display: inline-flex; align-items: center; ' + (s.off ? 'background: #ECEFEA; color: #44544E' : 'background: #DDF3E6; color: #0B5F3A'),
      ask: s.ask, toggle: () => (s.off ? this.setState({ off: false }) : this.setState({ ask: true })), doSuspend: () => this.setState({ off: true, ask: false }), noSuspend: () => this.setState({ ask: false }),
      toggleLabel: s.off ? 'إعادة تفعيل الحساب' : 'إيقاف الحساب',
      toggleStyle: 'height: 46px; border-radius: 12px; font-family: inherit; font-size: 14px; font-weight: 800; cursor: pointer; ' + (s.off ? 'border: 0; background: #0B4235; color: #FFFFFF' : 'border: 1px solid #F1C4BF; background: #FFFFFF; color: #B42318')
    };
  }
}
