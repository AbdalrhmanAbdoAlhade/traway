
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { open: false, role: 1, name: 'أحمد طه', email: 'ahmed@nile-trips.com', added: [] }; }
  renderVals() {
    const sw = (on, dis) => 'width: 44px; height: 26px; border-radius: 13px; border: 0; padding: 0; position: relative; flex-shrink: 0; transition: background-color .2s ease; cursor: ' + (dis ? 'not-allowed' : 'pointer') + '; background: ' + (on ? (dis ? '#8DBBA6' : '#0D766F') : '#C9D8CF');
    const knob = (on) => 'position: absolute; top: 3px; width: 20px; height: 20px; border-radius: 10px; background: #FFFFFF; box-shadow: 0 1px 3px rgba(0,0,0,.2); transition: left .2s ease; display: block; left: ' + (on ? '3px' : '21px');
    const CH = { green: 'background: #DDF3E6; color: #0B5F3A', gold: 'background: #FFF1CC; color: #6E4A00', red: 'background: #FDE7E5; color: #A21C12', teal: 'background: #E1EFEA; color: #0B5A55', gray: 'background: #ECEFEA; color: #44544E', blue: 'background: #E3ECF8; color: #1D4F91' };
    const chip = (c) => 'display: inline-flex; width: fit-content; align-items: center; height: 24px; padding: 0 10px; border-radius: 12px; font-size: 12px; font-weight: 700; white-space: nowrap; ' + CH[c];
    const ROLES = [['مالك الحساب', 'كل الصلاحيات · مش ممكن يتعدل', 'كل حاجة'], ['موظف حجوزات', 'الرحلات والحجوزات بدون حذف أو استرداد', 'يشوف ويعدل الرحلات · يأكد الحجوزات'], ['موظف تأشيرات', 'مراجعة مستندات التأشيرات فقط', 'يراجع ويقبل ويرفض المستندات'], ['محاسب', 'التقارير المالية والتصدير', 'يشوف المبيعات ويصدّر التقارير'], ['مسوّق المحتوى (مخصص)', 'إضافة رحلات كمسودة بدون نشر', 'يضيف ويعدّل الرحلات كمسودات']];
    const RC = ['background: #0B4235; color: #F9C443', 'background: #E1EFEA; color: #0B5A55', 'background: #FFF1CC; color: #6E4A00', 'background: #E3ECF8; color: #1D4F91', 'background: #F3E8FB; color: #6B2B91'];
    const M = [['منى عادل', 'mona@nile-trips.com', 0, 'الآن', 'نشط', 'green'], ['ليلى مجدي', 'laila@nile-trips.com', 1, 'منذ 35 دقيقة', 'نشط', 'green'], ['عمر حسني', 'omar@nile-trips.com', 2, 'منذ 10 دقائق', 'نشط', 'green'], ['يوسف رامي', 'youssef@nile-trips.com', 3, 'منذ 3 ساعات', 'نشط', 'green'], ['نادين سمير', 'nadine@nile-trips.com', 4, 'أمس', 'نشط', 'green'], ['حسام وليد', 'hossam@nile-trips.com', 1, '—', 'موقوف', 'gray']];
    const s = this.state;
    const all = M.concat(s.added);
    const counts = ROLES.map((_, i) => all.filter(m => m[2] === i).length);
    return {
      count: String(all.length), heads: ['الموظف', 'الدور', 'آخر نشاط', 'الحالة', ''],
      members: all.map(m => ({ ini: m[0][0], name: m[0], email: m[1], role: ROLES[m[2]][0], roleChip: 'display: inline-flex; align-items: center; height: 26px; padding: 0 10px; border-radius: 13px; font-size: 12px; font-weight: 800; white-space: nowrap; ' + RC[m[2]], last: m[3], status: m[4], chip: chip(m[5]),
        av: 'width: 36px; height: 36px; border-radius: 18px; font-weight: 800; font-size: 13px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; ' + RC[m[2]],
        href: m[2] === 0 ? '#' : (m[2] === 2 ? 'EmployeeView.dc.html' : 'AgencyRoleEditor.dc.html'), action: m[2] === 0 ? '' : (m[2] === 2 ? 'معاينة' : 'تعديل') })),
      roles: ROLES.map((r, i) => ({ name: r[0], desc: r[1], n: counts[i] + ' عضو' })),
      openInvite: () => this.setState({ open: true, invited: false }), closeInvite: () => this.setState({ open: false, invited: false }),
      inviteOpen: s.open, invited: !!s.invited, invName: s.name, invEmail: s.email,
      onName: (e) => this.setState({ name: e.target.value }), onEmail: (e) => this.setState({ email: e.target.value }),
      pickRoles: ROLES.slice(1).map((r, j) => { const i = j + 1, on = i === s.role; return { name: r[0], can: r[2], on: on ? 'true' : 'false', pick: () => this.setState({ role: i }),
        style: 'display: flex; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 14px; font-family: inherit; color: #0B4235; cursor: pointer; ' + (on ? 'background: #E3EFE8; border: 2px solid #0D766F' : 'background: #FFFFFF; border: 1.5px solid #D8E2D9'),
        dot: 'width: 20px; height: 20px; border-radius: 10px; box-sizing: border-box; flex-shrink: 0; ' + (on ? 'border: 6px solid #0D766F; background: #FFFFFF' : 'border: 2px solid #B9CBBF; background: #FFFFFF') }; }),
      send: () => { if (s.invited) return; this.setState({ invited: true, added: s.added.concat([[s.name, s.email, s.role, '—', 'دعوة معلّقة', 'gold']]) }); }
    };
  }
}
