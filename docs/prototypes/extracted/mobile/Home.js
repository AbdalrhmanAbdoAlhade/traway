
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { tab: 0, guests: 2, kind: 0 }; }
  renderVals() {
    const s = this.state;
    const tabs = [['طيران', 'isFlight'], ['فنادق', 'isHotel'], ['رحلات', 'isTour']].map((t, i) => {
      const on = i === s.tab;
      const o = { label: t[0], on: on ? 'true' : 'false', pick: () => this.setState({ tab: i }), ic: on ? '#F9C443' : '#0D766F',
        style: 'height: 42px; border: 0; border-radius: 12px; font-family: inherit; font-size: 14px; display: flex; align-items: center; justify-content: center; gap: 6px; cursor: pointer; transition: background-color .2s ease, color .2s ease; ' + (on ? 'background: #0B4235; color: #FFFFFF; font-weight: 700' : 'background: transparent; color: #33463F; font-weight: 600') };
      o.isFlight = i === 0; o.isHotel = i === 1; o.isTour = i === 2;
      return o;
    });
    const kinds = ['جولة يومية', 'برنامج متكامل', 'مغامرات'];
    const g = s.guests;
    return {
      tabs, isFlight: s.tab === 0, isHotel: s.tab === 1, isTour: s.tab === 2,
      roomsLabel: (g > 2 ? 2 : 1) + ' غرفة · ' + g + ' نزلاء', nights: 7,
      incG: () => this.setState({ guests: Math.min(8, g + 1) }), decG: () => this.setState({ guests: Math.max(1, g - 1) }),
      kinds: kinds.map((l, i) => ({ label: l, on: i === s.kind ? 'true' : 'false', pick: () => this.setState({ kind: i }),
        style: 'flex: 1; height: 38px; border-radius: 12px; font-family: inherit; font-size: 12px; cursor: pointer; ' + (i === s.kind ? 'border: 2px solid #0D766F; background: #E3EFE8; color: #0B4235; font-weight: 800' : 'border: 1.5px solid #D8E2D9; background: #FFFFFF; color: #33463F; font-weight: 600') })),
      kindLabel: ['جولات يومية', 'برامج متكاملة', 'رحلات مغامرات'][s.kind]
    };
  }
}
