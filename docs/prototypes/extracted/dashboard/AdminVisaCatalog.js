
class Component extends DCLogic {
  constructor(props) {
    super(props);
    this.state = { c: 0, t: 0, newDoc: '', extra: {}, req: {}, add: false, pickC: 0, newAg: 0, added: [], xt: {}, ag: {} };
  }
  renderVals() {
    const sw = (on) => 'width: 44px; height: 26px; border-radius: 13px; border: 0; padding: 0; position: relative; cursor: pointer; flex-shrink: 0; transition: background-color .2s ease; background: ' + (on ? '#0D766F' : '#C9D8CF');
    const knob = (on) => 'position: absolute; top: 3px; width: 20px; height: 20px; border-radius: 10px; background: #FFFFFF; box-shadow: 0 1px 3px rgba(0,0,0,.2); transition: left .2s ease; display: block; left: ' + (on ? '3px' : '21px');
    const C = [
      { flag: 'AE', name: 'الإمارات', agency: 'رحلات النيل', types: [['سياحية 30 يوم', '4,950 ج.م', '30 يوم', '3-5 أيام عمل', 'دخول واحد'], ['سياحية 60 يوم', '7,800 ج.م', '60 يوم', '3-5 أيام عمل', 'دخول واحد'], ['ترانزيت 96 ساعة', '2,100 ج.م', '4 أيام', '48 ساعة', 'دخول واحد']] },
      { flag: 'SA', name: 'السعودية', agency: 'وجهات الشرق', types: [['سياحية سنة', '6,400 ج.م', '90 يوم', '2-4 أيام عمل', 'متعددة'], ['عمرة', '5,200 ج.م', '30 يوم', '3-5 أيام عمل', 'دخول واحد']] },
      { flag: 'TR', name: 'تركيا', agency: 'جولدن تورز', types: [['سياحية', '3,900 ج.م', '30 يوم', '10-15 يوم', 'دخول واحد'], ['تجارية', '5,100 ج.م', '90 يوم', '15 يوم', 'متعددة']] },
      { flag: 'GE', name: 'جورجيا', agency: 'رحلات النيل', types: [['إلكترونية سياحية', '2,800 ج.م', '30 يوم', '5 أيام عمل', 'دخول واحد']] },
      { flag: 'JP', name: 'اليابان', agency: 'لم تُسند بعد', types: [['سياحية', '3,300 ج.م', '15 يوم', '7 أيام عمل', 'دخول واحد']] },
      { flag: 'GB', name: 'المملكة المتحدة', agency: 'جولدن تورز', types: [['زيارة 6 شهور', '9,700 ج.م', '180 يوم', '15 يوم عمل', 'متعددة']] },
      { flag: 'IT', name: 'إيطاليا (شنغن)', agency: 'وجهات الشرق', types: [['شنغن سياحية', '8,200 ج.م', '90 يوم', '15 يوم عمل', 'متعددة']] }
    ];
    const AGS = ['رحلات النيل', 'وجهات الشرق', 'جولدن تورز'];
    const NEWC = [['FR', 'فرنسا (شنغن)'], ['ES', 'إسبانيا (شنغن)'], ['MY', 'ماليزيا'], ['TH', 'تايلاند']];
    this.state.added.forEach(a => C.push({ flag: a[0], name: a[1], agency: a[2], types: [['سياحية', '[السعر]', '30 يوم', '[مدة المعالجة]', 'دخول واحد']] }));
    C.forEach((x, i) => { (this.state.xt[i] || []).forEach(n => x.types.push(['نوع جديد ' + n, '[السعر]', '—', '—', 'دخول واحد'])); if (this.state.ag[i]) x.agency = this.state.ag[i]; });
    const BASE = [['صورة جواز السفر', 'صالح 6 شهور على الأقل · صفحة البيانات', 'PDF / JPG', true], ['صورة شخصية حديثة', 'خلفية بيضاء · 4×6', 'JPG', true], ['كشف حساب بنكي', 'آخر 6 شهور · مختوم', 'PDF', true], ['حجز طيران ذهاب وعودة', 'مبدئي مقبول', 'PDF', false], ['حجز الفندق', 'بنفس تواريخ الرحلة', 'PDF', false]];
    const s = this.state, c = C[s.c], t = c.types[Math.min(s.t, c.types.length - 1)];
    const key = s.c + '-' + s.t;
    const docs = BASE.concat((s.extra[key] || []).map(n => [n, 'مستند مضاف', 'PDF / JPG', true]));
    const reqMap = s.req[key] || {};
    const isReq = (i) => (reqMap[i] !== undefined ? reqMap[i] : docs[i][3]);
    let rc = 0; docs.forEach((d, i) => { if (isReq(i)) rc++; });
    const avail = NEWC.filter(n => !s.added.some(a => a[0] === n[0]));
    return {
      openAdd: () => this.setState({ add: true, pickC: 0 }), closeAdd: () => this.setState({ add: false }), addOpen: s.add && avail.length > 0,
      addList: avail.map((n, i) => ({ code: n[0], name: n[1], on: i === s.pickC ? 'true' : 'false', pick: () => this.setState({ pickC: i }),
        style: 'height: 52px; border-radius: 12px; display: flex; align-items: center; gap: 10px; padding: 0 10px; font-family: inherit; color: #0B4235; cursor: pointer; ' + (i === s.pickC ? 'background: #E3EFE8; border: 2px solid #0D766F' : 'background: #FFFFFF; border: 1px solid #D8E2D9') })),
      newAg: AGS[s.newAg], cycleNewAg: () => this.setState({ newAg: (s.newAg + 1) % AGS.length }),
      confirmAdd: () => { const n = avail[s.pickC]; if (!n) return; this.setState({ add: false, added: s.added.concat([[n[0], n[1], AGS[s.newAg]]]), c: C.length, t: 0 }); },
      addType: () => { const xt = Object.assign({}, s.xt); xt[s.c] = (xt[s.c] || []).concat([(xt[s.c] || []).length + 1]); this.setState({ xt, t: c.types.length }); },
      cycleAgency: () => { const ag = Object.assign({}, s.ag); const cur = AGS.indexOf(c.agency); ag[s.c] = AGS[(cur + 1) % AGS.length]; this.setState({ ag }); },
      countries: C.map((x, i) => ({ flag: x.flag, name: x.name, sub: x.types.length + ' أنواع · ' + x.agency, on: i === s.c ? 'true' : 'false', pick: () => this.setState({ c: i, t: 0 }),
        style: 'display: flex; align-items: center; gap: 10px; width: 100%; min-height: 52px; padding: 6px 10px; border-radius: 12px; font-family: inherit; color: #0B4235; cursor: pointer; transition: background-color .15s ease; ' + (i === s.c ? 'background: #E3EFE8; border: 1.5px solid #0D766F' : 'background: transparent; border: 1.5px solid transparent'),
        dot: 'width: 8px; height: 8px; border-radius: 4px; display: block; background: ' + (x.agency === 'لم تُسند بعد' ? '#E8A400' : '#2FA36B') })),
      cname: c.name, agency: c.agency, tname: t[0],
      types: c.types.map((y, i) => ({ name: y[0], price: y[1], stay: y[2], time: y[3], entry: y[4], on: i === s.t ? 'true' : 'false', pick: () => this.setState({ t: i }),
        style: 'display: flex; flex-direction: column; gap: 6px; width: 100%; padding: 12px; border-radius: 14px; font-family: inherit; color: #0B4235; cursor: pointer; text-align: right; ' + (i === s.t ? 'background: #FFFBEB; border: 1.5px solid #F9C443' : 'background: #FFFFFF; border: 1px solid #E3E8DF') })),
      docs: docs.map((d, i) => { const on = isReq(i); return { name: d[0], hint: d[1], fmt: d[2], on: on ? 'true' : 'false', reqLabel: on ? 'إلزامي' : 'اختياري', sw: sw(on), knob: knob(on),
        toggle: () => { const req = Object.assign({}, s.req); req[key] = Object.assign({}, reqMap); req[key][i] = !on; this.setState({ req }); } }; }),
      reqCount: String(rc), optCount: String(docs.length - rc),
      newDoc: s.newDoc, onNew: (e) => this.setState({ newDoc: e.target.value }),
      add: () => { const n = s.newDoc.trim(); if (!n) return; const extra = Object.assign({}, s.extra); extra[key] = (extra[key] || []).concat([n]); this.setState({ extra, newDoc: '' }); }
    };
  }
}
