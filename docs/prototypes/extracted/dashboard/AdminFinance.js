
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { paid: {} }; }
  renderVals() {
    const s = this.state;
    const CH = { green: 'background: #DDF3E6; color: #0B5F3A', gold: 'background: #FFF1CC; color: #6E4A00', red: 'background: #FDE7E5; color: #A21C12' };
    const chip = (c) => 'display: inline-flex; align-items: center; height: 24px; padding: 0 10px; border-radius: 12px; font-size: 12px; font-weight: 700; white-space: nowrap; ' + CH[c];
    const P = [['رحلات النيل', 'شركة سياحة', 842000, 0.10, 0], ['منتجع شاطئ النخلة', 'فندق', 1120500, 0.15, 0], ['فندق النيل جراند', 'فندق', 690300, 0.13, 1], ['وجهات الشرق', 'شركة سياحة', 214800, 0.10, 1], ['جولدن تورز', 'شركة سياحة', 301200, 0.12, 2]];
    const f = (v) => Math.round(v).toLocaleString('en-US') + ' ج.م';
    return { exp: () => this.setState({ exported: true }), expLabel: (this.state || {}).exported ? 'تم تجهيز الملف ✓' : 'تقرير ضريبي',
      payHeads: ['الشريك', 'الفترة', 'إجمالي المبيعات', 'عمولة Traway', 'صافي المستحق', 'الحالة', ''],
      pays: P.map((p, i) => { const st = s.paid[i] ? 1 : p[4]; return { name: p[0], kind: p[1], gross: f(p[2]), comm: f(p[2] * p[3]), net: f(p[2] * (1 - p[3])),
        status: ['جاهز للتحويل', 'تم التحويل', 'معلّق · مستند منتهي'][st], chip: chip(['gold', 'green', 'red'][st]), canPay: st === 0, isHold: st === 2, isDone: st === 1, date: s.paid[i] ? 'الآن' : '16 نوفمبر',
        pay: () => { const paid = Object.assign({}, s.paid); paid[i] = true; this.setState({ paid }); } }; })
    };
  }
}
