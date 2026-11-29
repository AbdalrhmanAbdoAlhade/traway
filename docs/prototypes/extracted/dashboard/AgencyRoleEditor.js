
class Component extends DCLogic {
  constructor(props) {
    super(props);
    this.state = { name: 'مسوّق المحتوى', p: { 0: [1, 1, 1, 0, 0], 1: [1, 0, 0, 0], 2: [0, 0, 0, 0], 3: [0, 0, 0], 4: [0, 0], 5: [0, 0] } };
  }
  renderVals() {
    const sw = (on, dis) => 'width: 44px; height: 26px; border-radius: 13px; border: 0; padding: 0; position: relative; flex-shrink: 0; transition: background-color .2s ease; cursor: ' + (dis ? 'not-allowed' : 'pointer') + '; background: ' + (on ? (dis ? '#8DBBA6' : '#0D766F') : '#C9D8CF');
    const knob = (on) => 'position: absolute; top: 3px; width: 20px; height: 20px; border-radius: 10px; background: #FFFFFF; box-shadow: 0 1px 3px rgba(0,0,0,.2); transition: left .2s ease; display: block; left: ' + (on ? '3px' : '21px');
    const CH = { green: 'background: #DDF3E6; color: #0B5F3A', gold: 'background: #FFF1CC; color: #6E4A00', red: 'background: #FDE7E5; color: #A21C12', teal: 'background: #E1EFEA; color: #0B5A55', gray: 'background: #ECEFEA; color: #44544E', blue: 'background: #E3ECF8; color: #1D4F91' };
    const chip = (c) => 'display: inline-flex; width: fit-content; align-items: center; height: 24px; padding: 0 10px; border-radius: 12px; font-size: 12px; font-weight: 700; white-space: nowrap; ' + CH[c];
    const M = [['الرحلات والبرامج', 'ر', ['عرض', 'إضافة', 'تعديل', 'نشر', 'حذف']], ['الحجوزات', 'ح', ['عرض', 'تأكيد', 'إلغاء', 'استرداد']], ['طلبات التأشيرات', 'ت', ['عرض', 'مراجعة المستندات', 'قبول / رفض', 'مراسلة العميل']], ['الفريق والصلاحيات', 'ف', ['عرض', 'دعوة موظفين', 'تعديل الأدوار']], ['التقارير المالية', 'م', ['عرض', 'تصدير']], ['إعدادات الشركة', 'إ', ['عرض', 'تعديل']]];
    const PRE = [['موظف حجوزات', { 0: [1, 0, 1, 0, 0], 1: [1, 1, 1, 0], 2: [0, 0, 0, 0], 3: [0, 0, 0], 4: [0, 0], 5: [0, 0] }], ['موظف تأشيرات', { 0: [0, 0, 0, 0, 0], 1: [1, 0, 0, 0], 2: [1, 1, 1, 1], 3: [0, 0, 0], 4: [0, 0], 5: [0, 0] }], ['محاسب', { 0: [1, 0, 0, 0, 0], 1: [1, 0, 0, 1], 2: [0, 0, 0, 0], 3: [0, 0, 0], 4: [1, 1], 5: [0, 0] }], ['مسوّق المحتوى', { 0: [1, 1, 1, 0, 0], 1: [1, 0, 0, 0], 2: [0, 0, 0, 0], 3: [0, 0, 0], 4: [0, 0], 5: [0, 0] }]];
    const s = this.state;
    const setP = (mi, arr) => { const p = Object.assign({}, s.p); p[mi] = arr; this.setState({ p }); };
    let count = 0; Object.keys(s.p).forEach(k => s.p[k].forEach(v => { if (v) count++; }));
    const box = (on) => 'width: 20px; height: 20px; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 800; flex-shrink: 0; ' + (on ? 'background: #0D766F; color: #FFFFFF' : 'background: #FFFFFF; border: 1.5px solid #B9CBBF; color: transparent');
    return {
      name: s.name, onName: (e) => this.setState({ name: e.target.value }), count: String(count),
      presets: PRE.map(p => { const on = p[0] === s.name; return { label: p[0], pick: () => this.setState({ name: p[0], p: JSON.parse(JSON.stringify(p[1])) }),
        style: 'height: 36px; padding: 0 12px; border-radius: 10px; font-family: inherit; font-size: 12px; font-weight: 800; cursor: pointer; ' + (on ? 'background: #FFFBEB; border: 1.5px solid #F9C443; color: #4A3500' : 'background: #FFFFFF; border: 1px solid #D8E2D9; color: #33463F') }; }),
      modules: M.map((m, mi) => { const arr = s.p[mi], on = arr[0] === 1, n = arr.filter(Boolean).length;
        return { name: m[0], letter: m[1], on: on ? 'true' : 'false', isOn: on, sw: sw(on), knob: knob(on),
          summary: on ? (n === arr.length ? 'كل الصلاحيات' : m[2].filter((_, i) => arr[i]).join(' · ')) : 'مقفول — مش هيظهر للموظف',
          iconBox: 'width: 40px; height: 40px; border-radius: 12px; font-weight: 800; display: flex; align-items: center; justify-content: center; flex-shrink: 0; ' + (on ? 'background: #E3EFE8; color: #0D766F' : 'background: #ECEFEA; color: #6F8079'),
          toggle: () => setP(mi, on ? arr.map(() => 0) : arr.map((v, i) => (i === 0 ? 1 : v))),
          acts: m[2].map((a, ai) => { const v = arr[ai] === 1, dis = ai === 0; return { label: a + (dis ? ' (أساسي)' : ''), on: v ? 'true' : 'false', box: box(v),
            style: 'height: 38px; padding: 0 12px; border-radius: 10px; display: inline-flex; align-items: center; gap: 8px; font-family: inherit; font-size: 13px; font-weight: 700; color: #0B4235; ' + (v ? 'background: #F2F8F4; border: 1px solid #A9D9BE' : 'background: #FFFFFF; border: 1px solid #D8E2D9') + '; cursor: ' + (dis ? 'default' : 'pointer'),
            toggle: () => { if (dis) return; setP(mi, arr.map((x, i) => (i === ai ? (x ? 0 : 1) : x))); } }; }) }; }),
      preview: [['نظرة عامة', 1]].concat(M.map((m, mi) => [m[0], s.p[mi][0]])).map(p => ({ label: p[0], tail: p[1] ? '' : 'مقفول',
        style: 'display: flex; align-items: center; height: 38px; padding: 0 12px; border-radius: 10px; font-size: 13px; font-weight: 700; ' + (p[1] ? 'background: rgba(255,255,255,.1); color: #FFFFFF' : 'color: #6E9184') }))
    };
  }
}
