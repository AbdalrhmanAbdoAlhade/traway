
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { st: { 0: true }, tm: { 0: true, 1: true }, al: { 0: true, 1: true, 2: true, 3: false } }; }
  renderVals() {
    const s = this.state;
    const tog = (k, i) => () => { const m = Object.assign({}, s[k]); m[i] = !m[i]; const o = {}; o[k] = m; this.setState(o); };
    const chip = (on) => 'height: 40px; padding: 0 14px; border-radius: 20px; font-family: inherit; font-size: 13px; cursor: pointer; ' + (on ? 'border: 2px solid #0D766F; background: #E3EFE8; color: #0B4235; font-weight: 800' : 'border: 1.5px solid #D8E2D9; background: #FFFFFF; color: #33463F; font-weight: 600');
    const tile = (on) => 'height: 56px; border-radius: 14px; font-family: inherit; display: flex; flex-direction: column; align-items: center; justify-content: center; line-height: 1.3; cursor: pointer; ' + (on ? 'border: 2px solid #0D766F; background: #E3EFE8; color: #0B4235' : 'border: 1.5px solid #D8E2D9; background: #FFFFFF; color: #33463F');
    const stops = ['مباشر', 'توقف واحد', 'توقفين+'].map((l, i) => ({ label: l, on: s.st[i] ? 'true' : 'false', t: tog('st', i), style: chip(!!s.st[i]) }));
    const times = [['صباحاً', '05–12'], ['ظهراً', '12–18'], ['مساءً', '18–24'], ['ليلاً', '00–05']].map((l, i) => ({ label: l[0], sub: l[1], on: s.tm[i] ? 'true' : 'false', t: tog('tm', i), style: tile(!!s.tm[i]) }));
    const al = [['مصر للطيران', '8,920'], ['فلاي دبي', '9,340'], ['طيران الإمارات', '10,600'], ['العربية للطيران', '8,700']];
    const airlines = al.map((a, i) => ({ name: a[0], price: a[1], on: !!s.al[i], t: tog('al', i) }));
    const n = 6 + Object.values(s.st).filter(Boolean).length * 4 + Object.values(s.tm).filter(Boolean).length * 2 - Object.values(s.al).filter(x => !x).length * 2;
    return { stops, times, airlines, cta: 'عرض ' + Math.max(n, 0) + ' رحلة',
      reset: () => this.setState({ st: {}, tm: {}, al: { 0: true, 1: true, 2: true, 3: true } }) };
  }
}
