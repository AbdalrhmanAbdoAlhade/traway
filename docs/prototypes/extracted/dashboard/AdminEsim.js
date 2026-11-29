
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { m: 35, c: 0, off: {}, sync: 0, synced: false }; }
  renderVals() {
    const sw = (on) => 'width: 44px; height: 26px; border-radius: 13px; border: 0; padding: 0; position: relative; cursor: pointer; flex-shrink: 0; transition: background-color .2s ease; background: ' + (on ? '#0D766F' : '#C9D8CF');
    const knob = (on) => 'position: absolute; top: 3px; width: 20px; height: 20px; border-radius: 10px; background: #FFFFFF; box-shadow: 0 1px 3px rgba(0,0,0,.2); transition: left .2s ease; display: block; left: ' + (on ? '3px' : '21px');
    const R = 49.5, s = this.state;
    const C = [['تركيا', [['3GB', '7 أيام', 4.5], ['10GB', '15 يوم', 9.5], ['20GB', '30 يوم', 15], ['غير محدود', '7 أيام', 18]]],
               ['الإمارات', [['5GB', '7 أيام', 6], ['15GB', '30 يوم', 14], ['50GB', '30 يوم', 32]]],
               ['أوروبا', [['5GB', '15 يوم', 7], ['20GB', '30 يوم', 19], ['50GB', '30 يوم', 36]]],
               ['السعودية', [['5GB', '7 أيام', 5.5], ['20GB', '30 يوم', 16]]]];
    const fmt = (n) => Math.round(n).toLocaleString('en-US') + ' ج.م';
    const c = C[s.c];
    return {
      sync: () => { this.setState({ sync: 1 }); setTimeout(() => this.setState({ sync: 2, synced: true }), 1400); },
      syncLabel: s.sync === 1 ? 'جاري المزامنة…' : 'مزامنة الباقات', syncOpen: s.sync > 0, syncDone: s.sync === 2, closeSync: () => this.setState({ sync: 0 }),
      syncTitle: s.sync === 2 ? 'تمت المزامنة بنجاح' : 'جاري سحب الباقات من المزوّد…', lastSync: s.synced ? 'الآن' : 'منذ 12 دقيقة',
      syncBar: 'display: block; height: 100%; border-radius: 4px; background: #0D766F; transition: width 1.3s ease; width: ' + (s.sync === 2 ? '100%' : '35%'),
      markup: String(s.m), dec: () => this.setState({ m: Math.max(0, s.m - 5) }), inc: () => this.setState({ m: Math.min(100, s.m + 5) }),
      ctabs: C.map((x, i) => ({ label: x[0], on: i === s.c ? 'true' : 'false', pick: () => this.setState({ c: i }),
        style: 'height: 36px; padding: 0 12px; border-radius: 10px; font-family: inherit; font-size: 13px; font-weight: 800; cursor: pointer; ' + (i === s.c ? 'background: #0B4235; color: #FFFFFF; border: 0' : 'background: #FFFFFF; color: #33463F; border: 1px solid #D8E2D9') })),
      heads: ['الباقة', 'المدة', 'تكلفة المزوّد', 'التكلفة بالجنيه', 'سعر البيع', 'ربحك', 'ظاهرة في التطبيق'],
      plans: c[1].map((p, i) => { const k = s.c + '-' + i, on = !s.off[k], cost = p[2] * R, price = Math.ceil(cost * (1 + s.m / 100) / 10) * 10;
        return { data: p[0], days: p[1], cost: '$' + p[2].toFixed(2), costEgp: fmt(cost), price: fmt(price), profit: '+' + fmt(price - cost), on: on ? 'true' : 'false', sw: sw(on), knob: knob(on),
          toggle: () => { const off = Object.assign({}, s.off); off[k] = on; this.setState({ off }); } }; })
    };
  }
}
