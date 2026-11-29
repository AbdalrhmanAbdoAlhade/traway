
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { sel: 0, st: {}, note: '', sent: {}, filter: 0, req: false, pv: -1 }; }
  renderVals() {
    const sw = (on, dis) => 'width: 44px; height: 26px; border-radius: 13px; border: 0; padding: 0; position: relative; flex-shrink: 0; transition: background-color .2s ease; cursor: ' + (dis ? 'not-allowed' : 'pointer') + '; background: ' + (on ? (dis ? '#8DBBA6' : '#0D766F') : '#C9D8CF');
    const knob = (on) => 'position: absolute; top: 3px; width: 20px; height: 20px; border-radius: 10px; background: #FFFFFF; box-shadow: 0 1px 3px rgba(0,0,0,.2); transition: left .2s ease; display: block; left: ' + (on ? '3px' : '21px');
    const CH = { green: 'background: #DDF3E6; color: #0B5F3A', gold: 'background: #FFF1CC; color: #6E4A00', red: 'background: #FDE7E5; color: #A21C12', teal: 'background: #E1EFEA; color: #0B5A55', gray: 'background: #ECEFEA; color: #44544E', blue: 'background: #E3ECF8; color: #1D4F91' };
    const chip = (c) => 'display: inline-flex; width: fit-content; align-items: center; height: 24px; padding: 0 10px; border-radius: 12px; font-size: 12px; font-weight: 700; white-space: nowrap; ' + CH[c];
    const A = [
      ['خالد مصطفى', 'الإمارات · سياحية 30 يوم', 'منذ ساعتين', 'AE', 'TW-48201'],
      ['سارة حسن', 'تركيا · سياحية', 'منذ 4 ساعات', 'TR', 'TW-48214'],
      ['محمود عزت', 'الإمارات · سياحية 60 يوم', 'أمس', 'AE', 'TW-48188'],
      ['دينا فتحي', 'جورجيا · إلكترونية', 'أمس', 'GE', 'TW-48179'],
      ['طارق زكي', 'أذربيجان · سياحية', 'منذ يومين', 'AZ', 'TW-48150']
    ];
    const DOCS = [['صورة جواز السفر', 'passport.jpg', '1.4MB'], ['صورة شخصية حديثة', 'photo.jpg', '380KB'], ['كشف حساب بنكي', 'bank_statement.pdf', '2.1MB'], ['حجز طيران ذهاب وعودة', 'flight.pdf', '220KB'], ['حجز الفندق', '—', '']];
    const INIT = [[0, 0, 0, 0, 3], [1, 2, 0, 0, 3], [1, 1, 1, 1, 1], [1, 1, 0, 3, 3], [1, 1, 1, 0, 3]];
    const s = this.state;
    const get = (a, d) => { const k = a + '-' + d; return s.st[k] !== undefined ? s.st[k] : INIT[a][d]; };
    const LBL = [['بانتظار المراجعة', 'gold'], ['مقبول', 'green'], ['مرفوض · مطلوب إعادة رفع', 'red'], ['لم يُرفع (اختياري)', 'gray']];
    const appState = (a) => { const v = DOCS.map((_, d) => get(a, d)); if (s.sent[a]) return ['تم إرسال الملاحظات', 'blue']; if (v.indexOf(2) >= 0) return ['مستندات ناقصة', 'red']; if (v.indexOf(0) >= 0) return ['جديد', 'gold']; return ['جاهز للتقديم', 'green']; };
    const a = s.sel;
    const vals = DOCS.map((_, d) => get(a, d));
    const reviewed = vals.filter(v => v === 1 || v === 3).length;
    const anyRejected = vals.indexOf(2) >= 0, allOk = vals.every(v => v === 1 || v === 3);
    const set = (d, v) => { const st = Object.assign({}, s.st); st[a + '-' + d] = v; const sent = Object.assign({}, s.sent); delete sent[a]; this.setState({ st, sent }); };
    const F = ['الكل', 'جديد', 'مستندات ناقصة', 'جاهز للتقديم'];
    const list = A.map((x, i) => [x, i]).filter(p => s.filter === 0 || appState(p[1])[0] === F[s.filter]);
    return {
      reqAccess: () => this.setState({ req: true }), reqLabel: s.req ? 'اتبعت الطلب لمالك الحساب ✓' : 'طلب صلاحية إضافية',
      filters: F.map((f, i) => ({ label: f, on: i === s.filter ? 'true' : 'false', pick: () => this.setState({ filter: i }),
        style: 'height: 34px; padding: 0 12px; border-radius: 10px; font-family: inherit; font-size: 12px; font-weight: 800; cursor: pointer; ' + (i === s.filter ? 'background: #0B4235; color: #FFFFFF; border: 0' : 'background: #FFFFFF; color: #33463F; border: 1px solid #D8E2D9') })),
      apps: list.map(p => { const x = p[0], i = p[1], st = appState(i); return { flag: x[3], name: x[0], type: x[1], when: x[2], status: st[0], chip: chip(st[1]), on: i === a ? 'true' : 'false', pick: () => this.setState({ sel: i, note: '' }),
        style: 'width: 100%; display: flex; align-items: flex-start; gap: 10px; padding: 12px; border-radius: 14px; font-family: inherit; color: #0B4235; cursor: pointer; text-align: right; ' + (i === a ? 'background: #E3EFE8; border: 1.5px solid #0D766F' : 'background: #FFFFFF; border: 1px solid #E3E8DF') }; }),
      cur: { name: A[a][0], type: A[a][1], id: A[a][4], flag: A[a][3] },
      progress: reviewed + ' / ' + DOCS.length,
      bar: 'display: block; height: 100%; border-radius: 4px; background: #0D766F; transition: width .3s ease; width: ' + Math.round(reviewed / DOCS.length * 100) + '%',
      pvOpen: s.pv >= 0, pvClose: () => this.setState({ pv: -1 }), pvName: s.pv >= 0 ? DOCS[s.pv][0] + ' · ' + A[a][0] : '', pvFile: s.pv >= 0 ? DOCS[s.pv][1] : '',
      docs: DOCS.map((d, i) => { const v = vals[i]; const missing = d[1] === '—'; return { view: () => this.setState({ pv: i }), name: d[0], file: missing ? 'العميل مرفعش الملف ده' : d[1] + ' · ' + d[2], status: LBL[v][0], chip: chip(LBL[v][1]), canAct: !missing,
        okStyle: 'height: 38px; padding: 0 14px; border-radius: 10px; font-family: inherit; font-size: 13px; font-weight: 800; cursor: pointer; ' + (v === 1 ? 'background: #0D766F; color: #FFFFFF; border: 0' : 'background: #FFFFFF; color: #0B5F3A; border: 1px solid #A9D9BE'),
        noStyle: 'height: 38px; padding: 0 14px; border-radius: 10px; font-family: inherit; font-size: 13px; font-weight: 800; cursor: pointer; ' + (v === 2 ? 'background: #B42318; color: #FFFFFF; border: 0' : 'background: #FFFFFF; color: #B42318; border: 1px solid #F1C4BF'),
        ok: () => set(i, 1), no: () => set(i, 2), thumb: missing ? 'none' : 'block' }; }),
      note: s.note, onNote: (e) => this.setState({ note: e.target.value }),
      showNote: anyRejected,
      primaryLabel: s.sent[a] ? 'تم إرسال الملاحظات للعميل ✓' : (anyRejected ? 'إرسال طلب إعادة الرفع للعميل' : (allOk ? 'كل المستندات سليمة · تقديم الطلب' : 'راجع كل المستندات الأول')),
      primaryStyle: 'height: 50px; border-radius: 12px; border: 0; font-family: inherit; font-size: 15px; font-weight: 800; width: 100%; ' + (s.sent[a] ? 'background: #E3ECF8; color: #1D4F91' : (anyRejected ? 'background: #B42318; color: #FFFFFF; cursor: pointer' : (allOk ? 'background: #0B4235; color: #FFFFFF; cursor: pointer' : 'background: #E3E8DF; color: #5B6B65; cursor: not-allowed'))),
      primary: () => { if (anyRejected) { const sent = Object.assign({}, s.sent); sent[a] = true; this.setState({ sent }); } }
    };
  }
}
