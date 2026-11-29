
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { kind: 0, name: 'رواد الصعيد للسياحة', email: 'rami@rowad-travel.com', comm: 10, sc: { 0: [1, 1, 0, 0, 0], 1: [1, 1, 1, 0, 0] }, done: false }; }
  renderVals() {
    const s = this.state;
    const SC = [['رحلات وبرامج', 'تأشيرة الإمارات', 'تأشيرة السعودية', 'تأشيرة تركيا', 'تأشيرة جورجيا'], ['حجوزات غرف', 'باقات مع الرحلات', 'عروض موسمية', 'إلغاء مرن', 'دفع عند الوصول']][s.kind];
    const cur = s.sc[s.kind];
    return {
      kinds: [['شركة سياحة', 'رحلات + معالجة تأشيرات'], ['فندق', 'غرف وأسعار']].map((k, i) => ({ label: k[0], sub: k[1], on: i === s.kind ? 'true' : 'false', pick: () => this.setState({ kind: i, comm: i ? 15 : 10, name: i ? 'فندق جراند سيناء' : 'رواد الصعيد للسياحة' }),
        style: 'min-height: 68px; border-radius: 14px; display: flex; flex-direction: column; align-items: flex-start; justify-content: center; gap: 3px; padding: 0 14px; font-family: inherit; color: #0B4235; cursor: pointer; ' + (i === s.kind ? 'background: #E3EFE8; border: 2px solid #0D766F' : 'background: #FFFFFF; border: 1.5px solid #D8E2D9') })),
      nameLabel: s.kind ? 'اسم الفندق' : 'اسم الشركة', name: s.name, email: s.email,
      onName: (e) => this.setState({ name: e.target.value }), onEmail: (e) => this.setState({ email: e.target.value }),
      scopeTitle: s.kind ? 'خيارات الفندق المسموحة' : 'الخدمات ودول التأشيرات المسندة',
      scope: SC.map((l, i) => ({ label: (cur[i] ? '✓ ' : '+ ') + l, on: cur[i] ? 'true' : 'false',
        style: 'height: 40px; padding: 0 14px; border-radius: 20px; font-family: inherit; font-size: 13px; font-weight: 800; cursor: pointer; ' + (cur[i] ? 'background: #0D766F; color: #FFFFFF; border: 0' : 'background: #FFFFFF; color: #33463F; border: 1px dashed #8DBBA6'),
        toggle: () => { const sc = Object.assign({}, s.sc); sc[s.kind] = cur.map((v, j) => (j === i ? (v ? 0 : 1) : v)); this.setState({ sc }); } })),
      comm: String(s.comm), dec: () => this.setState({ comm: Math.max(5, s.comm - 1) }), inc: () => this.setState({ comm: Math.min(25, s.comm + 1) }),
      save: () => this.setState({ done: true }), done: s.done, saveLabel: s.done ? 'اتبعتت الدعوة ✓' : 'إضافة وإرسال دعوة للمالك'
    };
  }
}
