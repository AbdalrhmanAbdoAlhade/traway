
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { leg: 0, pax: 0 }; }
  renderVals() {
    const legs = [
      { label: 'ذهاب · 4 ديسمبر', from: 'CAI', fromCity: 'القاهرة', to: 'DXB', toCity: 'دبي', dur: '3h 35m', date: '4 ديسمبر', flight: 'MS 912', dep: '08:15', board: '07:25' },
      { label: 'عودة · 11 ديسمبر', from: 'DXB', fromCity: 'دبي', to: 'CAI', toCity: 'القاهرة', dur: '3h 55m', date: '11 ديسمبر', flight: 'MS 913', dep: '14:10', board: '13:20' }
    ];
    const pax = [
      { ini: 'M', first: 'مريم', name: 'HASSAN / MARIAM MS', seat: ['14A', '22C'], ticket: '077-2190334567', bag: 'حقيبة 23 كجم + حقيبة يد' },
      { ini: 'O', first: 'عمر', name: 'HASSAN / OMAR MR', seat: ['14B', '22D'], ticket: '077-2190334568', bag: 'حقيبة 23 كجم + حقيبة يد' },
      { ini: 'Y', first: 'يوسف', name: 'HASSAN / YOUSSEF MSTR', seat: ['14C', '22E'], ticket: '077-2190334569', bag: 'حقيبة 23 كجم (طفل)' }
    ];
    const s = this.state, L = legs[s.leg], P = pax[s.pax];
    return Object.assign({}, L, {
      legsTabs: legs.map((l, i) => ({ label: l.label, on: i === s.leg ? 'true' : 'false', pick: () => this.setState({ leg: i }),
        style: 'height: 40px; border: 0; border-radius: 10px; font-family: inherit; font-size: 13px; cursor: pointer; ' + (i === s.leg ? 'background: #FFFFFF; color: #0B4235; font-weight: 800; box-shadow: 0 2px 6px rgba(11,66,53,0.08)' : 'background: transparent; color: #4F6560; font-weight: 600') })),
      paxTabs: pax.map((p, i) => {
        const on = i === s.pax;
        return { ini: p.ini, first: p.first, on: on ? 'true' : 'false', pick: () => this.setState({ pax: i }),
          style: 'height: 40px; padding: 0 12px 0 6px; border-radius: 20px; font-family: inherit; font-size: 13px; display: flex; align-items: center; gap: 6px; cursor: pointer; ' + (on ? 'border: 2px solid #0D766F; background: #E3EFE8; color: #0B4235; font-weight: 800' : 'border: 1.5px solid #D8E2D9; background: #FFFFFF; color: #33463F; font-weight: 600'),
          dot: 'width: 26px; height: 26px; border-radius: 13px; font-size: 11px; font-weight: 800; display: flex; align-items: center; justify-content: center; ' + (on ? 'background: #0D766F; color: #FFFFFF' : 'background: #E3EFE8; color: #0D766F') };
      }),
      name: P.name, seat: P.seat[s.leg], ticket: P.ticket, bag: P.bag, cls: 'اقتصادية',
      cardKey: s.leg + '-' + s.pax
    });
  }
}
