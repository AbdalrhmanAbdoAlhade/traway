
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { pw: 'Traway2026' }; }
  renderVals() {
    const pw = this.state.pw || '';
    const checks = [
      { label: '8 حروف على الأقل', ok: pw.length >= 8 },
      { label: 'حرف كبير (A-Z)', ok: /[A-Z]/.test(pw) },
      { label: 'رقم واحد على الأقل', ok: /[0-9]/.test(pw) },
      { label: 'رمز (!@#)', ok: /[^A-Za-z0-9]/.test(pw) }
    ];
    const score = checks.filter(c => c.ok).length;
    const levels = [
      { label: '', color: '#B42318', w: 0 },
      { label: 'ضعيفة', color: '#B42318', w: 25 },
      { label: 'متوسطة', color: '#9A6B00', w: 50 },
      { label: 'جيدة', color: '#0D766F', w: 75 },
      { label: 'قوية', color: '#0B5F3A', w: 100 }
    ];
    const lv = levels[score];
    return {
      pw,
      onPw: (e) => this.setState({ pw: e.target.value }),
      meterStyle: 'height: 6px; border-radius: 3px; width: ' + lv.w + '%; background-color: ' + lv.color,
      meterColor: lv.color,
      meterLabel: lv.label,
      rules: checks.map(c => ({
        label: c.label, ok: c.ok,
        color: c.ok ? '#0B4235' : '#5B6B65',
        dot: 'width: 16px; height: 16px; border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-sizing: border-box; ' + (c.ok ? 'background: #0D766F' : 'border: 1.5px solid #B8C7BE')
      }))
    };
  }
}
