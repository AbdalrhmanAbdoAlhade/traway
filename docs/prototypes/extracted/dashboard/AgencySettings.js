
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { t: 0, saved: false, up: {} }; }
  renderVals() {
    const sw = (on, dis) => 'width: 44px; height: 26px; border-radius: 13px; border: 0; padding: 0; position: relative; flex-shrink: 0; transition: background-color .2s ease; cursor: ' + (dis ? 'not-allowed' : 'pointer') + '; background: ' + (on ? (dis ? '#8DBBA6' : '#0D766F') : '#C9D8CF');
    const knob = (on) => 'position: absolute; top: 3px; width: 20px; height: 20px; border-radius: 10px; background: #FFFFFF; box-shadow: 0 1px 3px rgba(0,0,0,.2); transition: left .2s ease; display: block; left: ' + (on ? '3px' : '21px');
    const CH = { green: 'background: #DDF3E6; color: #0B5F3A', gold: 'background: #FFF1CC; color: #6E4A00', red: 'background: #FDE7E5; color: #A21C12', teal: 'background: #E1EFEA; color: #0B5A55', gray: 'background: #ECEFEA; color: #44544E', blue: 'background: #E3ECF8; color: #1D4F91' };
    const chip = (c) => 'display: inline-flex; width: fit-content; align-items: center; height: 24px; padding: 0 10px; border-radius: 12px; font-size: 12px; font-weight: 700; white-space: nowrap; ' + CH[c];const tabSt = (on) => 'height: 40px; padding: 0 14px; border-radius: 12px; font-family: inherit; font-size: 13px; font-weight: 800; cursor: pointer; ' + (on ? 'background: #0B4235; color: #FFFFFF; border: 0' : 'background: #FFFFFF; color: #33463F; border: 1px solid #D8E2D9');
    const s = this.state;
    const D = [['السجل التجاري', 'ساري لحد مارس 2028', 'green'], ['رخصة وزارة السياحة (فئة أ)', 'بتنتهي بعد 40 يوم — جدّدها', 'gold'], ['البطاقة الضريبية', 'سارية', 'green']];
    return {
      tabs: ['بيانات الشركة', 'الحساب البنكي', 'المستندات'].map((l, i) => ({ label: l, on: i === s.t ? 'true' : 'false', pick: () => this.setState({ t: i }), style: tabSt(i === s.t) })),
      t0: s.t === 0, t1: s.t === 1, t2: s.t === 2, noop: () => {},
      save: () => this.setState({ saved: true }), saveLabel: s.saved ? 'اتحفظ ✓' : 'حفظ التغييرات',
      docs: D.map((d, i) => ({ name: d[0], sub: s.up[i] ? 'اترفعت نسخة جديدة · بانتظار مراجعة Traway' : d[1], state: s.up[i] ? 'بالمراجعة' : (d[2] === 'gold' ? 'قرب ينتهي' : 'ساري'), chip: chip(s.up[i] ? 'blue' : d[2]), up: () => { const up = Object.assign({}, s.up); up[i] = true; this.setState({ up }); } }))
    };
  }
}
