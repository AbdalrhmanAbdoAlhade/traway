
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { comm: 15, off: false, ask: false }; }
  renderVals() {
    const s = this.state;
    return {
      comm: String(s.comm), dec: () => this.setState({ comm: Math.max(5, s.comm - 1) }), inc: () => this.setState({ comm: Math.min(25, s.comm + 1) }),
      stLabel: s.off ? 'موقوف' : 'نشط', stChip: 'height: 30px; padding: 0 14px; border-radius: 15px; font-size: 13px; font-weight: 800; display: inline-flex; align-items: center; ' + (s.off ? 'background: #ECEFEA; color: #44544E' : 'background: #2FA36B; color: #FFFFFF'),
      ask: s.ask, toggle: () => (s.off ? this.setState({ off: false }) : this.setState({ ask: true })), doSuspend: () => this.setState({ off: true, ask: false }), noSuspend: () => this.setState({ ask: false }),
      toggleLabel: s.off ? 'إعادة تفعيل الحساب' : 'إيقاف الحساب مؤقتًا',
      toggleStyle: 'height: 46px; border-radius: 12px; font-family: inherit; font-size: 14px; font-weight: 800; cursor: pointer; ' + (s.off ? 'border: 0; background: #0B4235; color: #FFFFFF' : 'border: 1px solid #F1C4BF; background: #FFFFFF; color: #B42318')
    };
  }
}
