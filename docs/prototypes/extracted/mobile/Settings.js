
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { lang: 0, cur: 0, n: { 0: true, 1: true, 2: false } }; }
  renderVals() {
    const s = this.state;
    const opt = (on) => (on ? 'border: 2px solid #0D766F; background: #E3EFE8; color: #0B4235' : 'border: 1.5px solid #D8E2D9; background: #FFFFFF; color: #33463F');
    const curs = [['EGP', 'جنيه'], ['SAR', 'ريال'], ['AED', 'درهم'], ['USD', 'دولار']];
    const notifs = [
      ['تحديثات الحجز', 'تغيير المواعيد والبوابات وتأكيد الدفع'],
      ['تذكير المستندات', 'لما يكون فيه مستند ناقص للتأشيرة'],
      ['العروض والخصومات', 'عروض حصرية على الطيران والفنادق']
    ];
    return {
      langs: ['العربية', 'English'].map((l, i) => ({ label: l, on: i === s.lang ? 'true' : 'false', pick: () => this.setState({ lang: i }),
        style: 'height: 48px; border-radius: 14px; font-family: inherit; font-size: 15px; font-weight: 700; cursor: pointer; ' + opt(i === s.lang) })),
      curs: curs.map((c, i) => ({ code: c[0], name: c[1], on: i === s.cur ? 'true' : 'false', pick: () => this.setState({ cur: i }),
        style: 'height: 56px; border-radius: 14px; font-family: inherit; display: flex; flex-direction: column; align-items: center; justify-content: center; line-height: 1.3; cursor: pointer; ' + opt(i === s.cur) })),
      notifs: notifs.map((n, i) => {
        const on = !!s.n[i];
        return { title: n[0], sub: n[1], on: on ? 'true' : 'false',
          toggle: () => { const m = Object.assign({}, s.n); m[i] = !on; this.setState({ n: m }); },
          track: 'width: 48px; height: 28px; border-radius: 14px; border: 0; padding: 0; position: relative; cursor: pointer; flex-shrink: 0; transition: background-color .2s ease; background: ' + (on ? '#0D766F' : '#C9D8CF'),
          knob: 'position: absolute; top: 3px; width: 22px; height: 22px; border-radius: 11px; background: #FFFFFF; transition: left .2s ease; display: block; left: ' + (on ? '3px' : '23px') };
      })
    };
  }
}
