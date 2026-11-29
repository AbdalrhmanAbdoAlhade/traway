
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { st: { 3: true, 4: true }, rt: 1, am: { 1: true, 2: true } }; }
  renderVals() {
    const s = this.state;
    const tog = (k, i) => () => { const m = Object.assign({}, s[k]); m[i] = !m[i]; const o = {}; o[k] = m; this.setState(o); };
    const chip = (on) => 'height: 40px; padding: 0 12px; border-radius: 20px; font-family: inherit; font-size: 13px; display: flex; align-items: center; gap: 4px; cursor: pointer; ' + (on ? 'border: 2px solid #0D766F; background: #E3EFE8; color: #0B4235; font-weight: 800' : 'border: 1.5px solid #D8E2D9; background: #FFFFFF; color: #33463F; font-weight: 600');
    const tile = (on) => 'height: 54px; border-radius: 14px; font-family: inherit; display: flex; flex-direction: column; align-items: center; justify-content: center; line-height: 1.3; cursor: pointer; ' + (on ? 'border: 2px solid #0D766F; background: #E3EFE8; color: #0B4235' : 'border: 1.5px solid #D8E2D9; background: #FFFFFF; color: #33463F');
    const stars = [1, 2, 3, 4, 5].map((n, i) => ({ label: String(n), aria: n + ' نجوم', on: s.st[i] ? 'true' : 'false', t: tog('st', i), style: chip(!!s.st[i]) }));
    const rating = [['الكل', 'أي تقييم'], ['+7', 'جيد'], ['+8', 'رائع'], ['+9', 'ممتاز']].map((r, i) => ({ label: r[0], sub: r[1], on: i === s.rt ? 'true' : 'false', t: () => this.setState({ rt: i }), style: tile(i === s.rt) }));
    const amen = ['واي فاي مجاني', 'مسبح', 'إفطار مشمول', 'موقف سيارات', 'جيم', 'سبا', 'على الشاطئ'].map((l, i) => ({ label: l, on: s.am[i] ? 'true' : 'false', t: tog('am', i), style: chip(!!s.am[i]) }));
    const n = 186 - Object.values(s.am).filter(Boolean).length * 31 - s.rt * 22 - (Object.values(s.st).filter(Boolean).length ? 40 : 0);
    return { stars, rating, amen, cta: 'عرض ' + Math.max(n, 3) + ' فندق', reset: () => this.setState({ st: {}, rt: 0, am: {} }) };
  }
}
