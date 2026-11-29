
class Component extends DCLogic {
  constructor(props) {
    super(props);
    const all = (n) => Array(n).fill(true);
    this.state = { r: 1, saved: true, perms: {
      0: [all(5), all(5), all(5), all(5), all(5), all(5), all(5)],
      1: [[true, true, true, false, false], [true, true, true, false, false], [true, false, true, false, true], [true, true, true, false, false], [false, false, false, false, false], [true, false, false, false, false], [false, false, false, false, false]],
      2: [[true, false, false, false, true], [true, false, false, false, false], [true, false, false, false, true], [false, false, false, false, false], [true, true, true, false, true], [true, false, false, false, true], [false, false, false, false, false]],
      3: [[true, false, false, false, false], [true, false, false, false, false], [true, false, true, false, false], [true, false, false, false, false], [false, false, false, false, false], [true, false, true, false, false], [false, false, false, false, false]]
    } };
  }
  renderVals() {
    const s = this.state;
    const R = [['مدير النظام', 'كل الصلاحيات على المنصة بالكامل', 'أحمد سامي', 1], ['مشرف المحتوى', 'بيراجع الشركاء والرحلات وكتالوج التأشيرات', 'ريم خالد، مازن علي', 2], ['المسؤول المالي', 'المدفوعات والعمولات وتحويل المستحقات', 'هالة يوسف', 1], ['خدمة العملاء', 'عرض الحجوزات ومساعدة العملاء', 'فريق الدعم', 6]];
    (s.extra || []).forEach((n, k) => R.push(['دور جديد ' + (k + 1), 'اختار الصلاحيات من الجدول', 'لسه مفيش أعضاء', 0]));
    const M = ['الشركاء', 'الرحلات والفنادق', 'الحجوزات', 'كتالوج التأشيرات', 'المالية والتحويلات', 'العملاء', 'الأدوار والصلاحيات'];
    const A = ['عرض', 'إضافة', 'تعديل', 'حذف', 'موافقة / تصدير'];
    const locked = s.r === 0, P = s.perms[s.r] || M.map(() => A.map(() => false));
    return {
      addRole: () => { const extra = (s.extra || []).concat([1]); const perms = Object.assign({}, s.perms); perms[R.length] = M.map(() => A.map(() => false)); this.setState({ extra, perms, r: R.length, saved: true }); },
      tiers: [
        { title: '١ · إدارة Traway', desc: 'فريق المنصة: بيوافق على الشركاء، بيدير التأشيرات وeSIM والمالية، وبيحدد أدوار فريقه.', roles: ['مدير النظام', 'مشرف محتوى', 'مسؤول مالي', 'دعم'], style: 'background: #0B4235; color: #FFFFFF', chip: 'background: rgba(255,255,255,.14); color: #FFFFFF' },
        { title: '٢ · مالك الشركة / الفندق', desc: 'بيدير شركته أو فندقه بالكامل، وبيضيف موظفين ويعمل لهم أدوار مخصصة — جوه حدود الخدمات اللي الإدارة سمحت بيها.', roles: ['مالك شركة سياحة', 'مدير فندق'], style: 'background: #E3EFE8; color: #0B4235', chip: 'background: #FFFFFF; color: #0B4235' },
        { title: '٣ · الموظفين', desc: 'بيشوفوا ويعملوا بس اللي المالك سمح بيه. أي قسم مقفول بيظهر بقفل ومش بيفتح.', roles: ['موظف حجوزات', 'موظف تأشيرات', 'محاسب', 'استقبال'], style: 'background: #FFFBEB; color: #4A3500; border: 1px solid #F3DFA2', chip: 'background: #FFFFFF; color: #4A3500' }
      ].map(t => Object.assign(t, { style: 'flex: 1 1 240px; border-radius: 14px; padding: 14px; display: flex; flex-direction: column; gap: 8px; ' + t.style, chip: 'height: 26px; padding: 0 10px; border-radius: 13px; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; ' + t.chip })),
      roles: R.map((r, i) => ({ name: r[0], members: r[2], count: r[3] + ' عضو', on: i === s.r ? 'true' : 'false', pick: () => this.setState({ r: i, saved: true }),
        style: 'display: flex; align-items: center; gap: 8px; width: 100%; min-height: 56px; padding: 8px 12px; border-radius: 12px; font-family: inherit; color: #0B4235; cursor: pointer; ' + (i === s.r ? 'background: #E3EFE8; border: 1.5px solid #0D766F' : 'background: #FFFFFF; border: 1px solid #E3E8DF') })),
      rname: R[s.r][0], rdesc: R[s.r][1], locked, acts: A,
      savedLabel: s.saved ? 'محفوظ' : 'تم الحفظ تلقائياً',
      savedStyle: 'height: 28px; padding: 0 12px; border-radius: 14px; font-size: 12px; font-weight: 800; display: inline-flex; align-items: center; ' + (s.saved ? 'background: #ECEFEA; color: #44544E' : 'background: #DDF3E6; color: #0B5F3A'),
      matrix: M.map((m, mi) => ({ module: m, cells: A.map((a, ai) => { const on = P[mi][ai];
        return { on: on ? 'true' : 'false', label: m + ' — ' + a,
          btn: 'width: 40px; height: 40px; border: 0; background: transparent; padding: 0; display: inline-flex; align-items: center; justify-content: center; ' + (locked ? 'cursor: not-allowed' : 'cursor: pointer'),
          box: 'width: 24px; height: 24px; border-radius: 7px; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 800; transition: all .15s ease; ' + (on ? 'background: ' + (locked ? '#8DBBA6' : '#0D766F') + '; color: #FFFFFF; border: 0' : 'background: #FFFFFF; border: 1.5px solid #B9CBBF; color: transparent'),
          toggle: () => { if (locked) return; const perms = Object.assign({}, s.perms); perms[s.r] = P.map((row, x) => row.map((v, y) => (x === mi && y === ai ? !v : v))); this.setState({ perms, saved: false }); } }; }) }))
    };
  }
}
