
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { t: 1, sel: { 5: true, 6: true }, adj: {}, stop: {}, nw: false, nName: 'جناح شهر العسل', nPrice: '12000', nCount: '6', nCap: '2', added: [] }; }
  renderVals() {
    const T = [['hotelroom', 'سوبيريور حديقة', 'حتى 2 بالغين · 30 غرفة', 4200], ['balcony', 'ديلوكس إطلالة بحر', 'حتى 3 أفراد · 40 غرفة', 5800], ['resort', 'جناح عائلي', 'حتى 5 أفراد · 12 جناح', 9400], ['lounge', 'جناح ملكي', 'حتى 4 أفراد · 4 أجنحة', 18500]];
    const I = { hotelroom: '/_blob/dae404f891fe81e2d4edba8a063af8ad', balcony: '/_blob/f91e6d12c854487011dac5a5666bd5a6', resort: '/_blob/e74153906981cd2b03e7dbc7a6b9329f', lounge: '/_blob/9e273f420599dff8c0f7a8397dabc65b' };
    const s = this.state;
    s.added.forEach(a => T.push(['lounge', a[0], 'حتى ' + a[2] + ' أفراد · ' + a[1] + ' غرف', parseInt(a[3], 10) || 0]));
    const t = T[s.t];
    const f = (v) => Math.round(v).toLocaleString('en-US');
    const LEFT = [6, 4, 3, 2, 1, 0, 2, 9, 11, 12, 8, 5, 3, 1, 7, 10, 12, 9, 6, 4, 2];
    const keys = Object.keys(s.sel).filter(k => s.sel[k]).map(Number);
    const k = (i) => s.t + '-' + i;
    const allStopped = keys.length > 0 && keys.every(i => s.stop[k(i)]);
    const bump = (d) => { const adj = Object.assign({}, s.adj); keys.forEach(i => { adj[k(i)] = (adj[k(i)] || 0) + d; }); this.setState({ adj }); };
    return {
      openNew: () => this.setState({ nw: true }), closeNew: () => this.setState({ nw: false }), newOpen: s.nw,
      nName: s.nName, nPrice: s.nPrice, nCount: s.nCount, nCap: s.nCap,
      onNName: (e) => this.setState({ nName: e.target.value }), onNPrice: (e) => this.setState({ nPrice: e.target.value }), onNCount: (e) => this.setState({ nCount: e.target.value }), onNCap: (e) => this.setState({ nCap: e.target.value }),
      saveNew: () => this.setState({ nw: false, added: s.added.concat([[s.nName, s.nCount, s.nCap, s.nPrice]]), t: T.length, sel: {} }),
      types: T.map((x, i) => ({ img: I[x[0]], name: x[1], meta: x[2], price: 'من ' + f(x[3]) + ' ج.م / ليلة', on: i === s.t ? 'true' : 'false', pick: () => this.setState({ t: i, sel: {} }),
        style: 'padding: 0; overflow: hidden; border-radius: 16px; background: #FFFFFF; font-family: inherit; color: #0B4235; cursor: pointer; display: flex; flex-direction: column; transition: box-shadow .15s ease; ' + (i === s.t ? 'border: 2px solid #0D766F; box-shadow: 0 8px 20px rgba(13,118,111,.15)' : 'border: 1px solid #E3E8DF') })),
      tname: t[1], dows: ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'],
      cells: LEFT.map((l, i) => { const d = 22 + i, day = d > 30 ? d - 30 : d, wk = (i % 7 === 4 || i % 7 === 5), on = !!s.sel[i], stop = !!s.stop[k(i)];
        const price = t[3] * (wk ? 1.25 : 1) + (s.adj[k(i)] || 0);
        const bg = stop ? '#FDE7E5' : (wk ? '#FFF7E0' : '#F2F8F4');
        return { d: String(day) + (d > 30 ? ' ديس' : ''), price: stop ? 'مقفول' : f(price), left: stop ? '' : (l === 0 ? 'كامل' : l + ' متاح'), on: on ? 'true' : 'false', aria: day + ' — ' + f(price) + ' جنيه',
          pick: () => { const sel = Object.assign({}, s.sel); sel[i] = !on; this.setState({ sel }); },
          style: 'min-height: 70px; padding: 8px 10px; border-radius: 12px; font-family: inherit; color: ' + (stop ? '#A21C12' : '#0B4235') + '; cursor: pointer; display: flex; flex-direction: column; justify-content: space-between; text-align: right; background: ' + bg + '; ' + (on ? 'border: 2px solid #0B4235; box-shadow: 0 0 0 3px rgba(249,196,67,.6)' : 'border: 1px solid transparent') }; }),
      selLabel: keys.length ? ('تم تحديد ' + keys.length + ' يوم') : 'مفيش أيام محددة',
      minus: () => bump(-500), plus: () => bump(500),
      stop: () => { const st = Object.assign({}, s.stop); keys.forEach(i => { st[k(i)] = !allStopped; }); this.setState({ stop: st }); },
      stopLabel: allStopped ? 'فتح البيع' : 'قفل البيع', clear: () => this.setState({ sel: {} })
    };
  }
}
