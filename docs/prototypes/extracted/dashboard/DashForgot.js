
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { email: 'mona@nile-trips.com', sent: false, re: false }; }
  renderVals() {
    const s = this.state;
    return { email: s.email, onEmail: (e) => this.setState({ email: e.target.value }), sent: s.sent, notSent: !s.sent,
      send: () => this.setState({ sent: true }), resend: () => this.setState({ re: true }), resendLabel: s.re ? 'اتبعت تاني ✓' : 'إعادة الإرسال' };
  }
}
