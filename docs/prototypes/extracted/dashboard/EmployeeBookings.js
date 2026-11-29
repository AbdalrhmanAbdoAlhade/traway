
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { sel: -1, req: false }; }
  renderVals() {
    const sw = (on, dis) => 'width: 44px; height: 26px; border-radius: 13px; border: 0; padding: 0; position: relative; flex-shrink: 0; transition: background-color .2s ease; cursor: ' + (dis ? 'not-allowed' : 'pointer') + '; background: ' + (on ? (dis ? '#8DBBA6' : '#0D766F') : '#C9D8CF');
    const knob = (on) => 'position: absolute; top: 3px; width: 20px; height: 20px; border-radius: 10px; background: #FFFFFF; box-shadow: 0 1px 3px rgba(0,0,0,.2); transition: left .2s ease; display: block; left: ' + (on ? '3px' : '21px');
    const CH = { green: 'background: #DDF3E6; color: #0B5F3A', gold: 'background: #FFF1CC; color: #6E4A00', red: 'background: #FDE7E5; color: #A21C12', teal: 'background: #E1EFEA; color: #0B5A55', gray: 'background: #ECEFEA; color: #44544E', blue: 'background: #E3ECF8; color: #1D4F91' };
    const chip = (c) => 'display: inline-flex; width: fit-content; align-items: center; height: 24px; padding: 0 10px; border-radius: 12px; font-size: 12px; font-weight: 700; white-space: nowrap; ' + CH[c];
    const B = [['TW-48201', 'خالد مصطفى', 'تأشيرة · الإمارات سياحية 30 يوم', '20 نوفمبر', 'جديد', 'gold', 1], ['TW-48214', 'سارة حسن', 'تأشيرة · تركيا سياحية', '21 نوفمبر', 'مستندات ناقصة', 'red', 1],
      ['TW-48197', 'نور الدين', 'رحلة · جورجيا 7 أيام', '3 ديسمبر', 'جديد', 'gold', 0], ['TW-48176', 'ريهام عادل', 'رحلة · اليابان 10 أيام', '15 ديسمبر', 'مؤكد', 'green', 0],
      ['TW-48160', 'أحمد مراد', 'رحلة · مغامرة سيناء', '28 نوفمبر', 'مؤكد', 'green', 0], ['TW-48133', 'سارة حسن', 'تأشيرة · جورجيا إلكترونية', '12 نوفمبر', 'مكتمل', 'teal', 1]];
    const s = this.state, b = s.sel >= 0 ? B[s.sel] : null;
    return {
      reqAccess: () => this.setState({ req: true }), reqLabel: s.req ? 'اتبعت الطلب لمالك الحساب ✓' : 'طلب صلاحية إضافية',
      heads: ['رقم الحجز', 'العميل', 'الخدمة', 'التاريخ', 'الحالة'],
      rows: B.map((x, i) => ({ id: x[0], name: x[1], item: x[2], date: x[3], status: x[4], chip: chip(x[5]), open: () => this.setState({ sel: i }) })),
      hasSel: !!b, close: () => this.setState({ sel: -1 }),
      sel: b ? { id: b[0], isVisa: b[6] === 1, facts: [['العميل', b[1]], ['الخدمة', b[2]], ['التاريخ', b[3]], ['الحالة', b[4]], ['المبلغ', 'مخفي · صلاحية المالية']].map(x => ({ k: x[0], v: x[1] })) } : { id: '', isVisa: false, facts: [] }
    };
  }
}
