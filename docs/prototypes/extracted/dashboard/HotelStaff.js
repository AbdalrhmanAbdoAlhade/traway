
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { form: false, fname: 'هالة منصور', pr: 0, rt: 0, off: {}, added: [], perm: [[1, 1, 1, 0, 0, 0, 0], [1, 1, 1, 1, 1, 0, 0], [1, 0, 0, 0, 0, 1, 1]] }; }
  renderVals() {
    const sw = (on, dis) => 'width: 44px; height: 26px; border-radius: 13px; border: 0; padding: 0; position: relative; flex-shrink: 0; transition: background-color .2s ease; cursor: ' + (dis ? 'not-allowed' : 'pointer') + '; background: ' + (on ? (dis ? '#8DBBA6' : '#0D766F') : '#C9D8CF');
    const knob = (on) => 'position: absolute; top: 3px; width: 20px; height: 20px; border-radius: 10px; background: #FFFFFF; box-shadow: 0 1px 3px rgba(0,0,0,.2); transition: left .2s ease; display: block; left: ' + (on ? '3px' : '21px');
    const CH = { green: 'background: #DDF3E6; color: #0B5F3A', gold: 'background: #FFF1CC; color: #6E4A00', red: 'background: #FDE7E5; color: #A21C12', teal: 'background: #E1EFEA; color: #0B5A55', gray: 'background: #ECEFEA; color: #44544E', blue: 'background: #E3ECF8; color: #1D4F91' };
    const chip = (c) => 'display: inline-flex; width: fit-content; align-items: center; height: 24px; padding: 0 10px; border-radius: 12px; font-size: 12px; font-weight: 700; white-space: nowrap; ' + CH[c];
    const RL = ['استقبال', 'مدير حجوزات', 'محاسب'];
    const RC = ['background: #E1EFEA; color: #0B5A55', 'background: #FFF1CC; color: #6E4A00', 'background: #E3ECF8; color: #1D4F91'];
    const PL = ['عرض الحجوزات', 'تسجيل وصول ومغادرة', 'عرض وصول اليوم', 'تعديل الأسعار والإتاحة', 'قفل / فتح البيع', 'التقارير المالية', 'تصدير التقارير'];
    const M = [['سلمى عاطف', 'شيفت صباحي · 7ص - 3م', 0, 'نشط'], ['مصطفى حمدي', 'شيفت مسائي · 3م - 11م', 0, 'نشط'], ['دعاء رشاد', 'شيفت ليلي · 11م - 7ص', 0, 'نشط'], ['إسلام فتحي', 'مكتب الحجوزات', 1, 'نشط'], ['منار السيد', 'الإدارة المالية', 2, 'نشط']];
    const s = this.state;
    const all = M.concat(s.added);
    const role = (i) => 'display: inline-flex; align-items: center; height: 26px; padding: 0 10px; border-radius: 13px; font-size: 12px; font-weight: 800; ' + RC[i];
    const tab = (on) => 'flex: 1; height: 38px; border-radius: 10px; font-family: inherit; font-size: 12px; font-weight: 800; cursor: pointer; ' + (on ? 'background: #0B4235; color: #FFFFFF; border: 0' : 'background: #FFFFFF; color: #33463F; border: 1px solid #D8E2D9');
    return {
      toggleForm: () => this.setState({ form: !s.form }), formOpen: s.form, fname: s.fname, onName: (e) => this.setState({ fname: e.target.value }), noop: () => {},
      rolePick: RL.map((r, i) => ({ name: r, on: i === s.pr ? 'true' : 'false', pick: () => this.setState({ pr: i }), style: 'height: 40px; padding: 0 14px; border-radius: 10px; font-family: inherit; font-size: 13px; font-weight: 800; cursor: pointer; ' + (i === s.pr ? 'background: #E3EFE8; border: 2px solid #0D766F; color: #0B4235' : 'background: #FFFFFF; border: 1px solid #D8E2D9; color: #33463F') })),
      add: () => this.setState({ form: false, added: s.added.concat([[s.fname, 'دعوة اتبعتت الآن', s.pr, 'دعوة معلّقة']]) }),
      staff: all.map((m, i) => { const on = !s.off[i]; const pend = m[3] === 'دعوة معلّقة'; return { ini: m[0][0], name: m[0], shift: m[1], role: RL[m[2]], roleChip: role(m[2]),
        status: pend ? m[3] : (on ? 'نشط' : 'موقوف'), chip: chip(pend ? 'gold' : (on ? 'green' : 'gray')), on: on ? 'true' : 'false', sw: sw(on), knob: knob(on),
        toggle: () => { const off = Object.assign({}, s.off); off[i] = on; this.setState({ off }); } }; }),
      roleTabs: RL.map((r, i) => ({ name: r, on: i === s.rt ? 'true' : 'false', pick: () => this.setState({ rt: i }), style: tab(i === s.rt) })),
      perms: PL.map((l, i) => { const on = s.perm[s.rt][i] === 1; return { label: l, on: on ? 'true' : 'false', sw: sw(on), knob: knob(on),
        toggle: () => { const perm = s.perm.map(r => r.slice()); perm[s.rt][i] = on ? 0 : 1; this.setState({ perm }); } }; })
    };
  }
}
