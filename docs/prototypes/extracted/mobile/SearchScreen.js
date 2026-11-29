
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { q: 'دب', tab: 0 }; }
  renderVals() {
    const data = [
      { k: 1, title: 'دبي', sub: 'الإمارات · طيران من 8,920 ج.م', kind: 'وجهة', img: '/_blob/46310707d7a29e6724e0f7441ad34552', href: 'FlightSearch.dc.html', tags: 'دبي الإمارات dubai' },
      { k: 2, title: 'منتجع شاطئ النخلة', sub: 'دبي · 5 نجوم · 9.1', kind: 'فندق', img: '/_blob/e74153906981cd2b03e7dbc7a6b9329f', href: 'HotelDetails.dc.html', tags: 'دبي فندق نخلة' },
      { k: 2, title: 'داون تاون سويتس', sub: 'دبي · 4 نجوم · 8.6', kind: 'فندق', img: '/_blob/dae404f891fe81e2d4edba8a063af8ad', href: 'HotelDetails.dc.html', tags: 'دبي فندق' },
      { k: 3, title: 'eSIM الإمارات', sub: 'باقات من 3GB · تفعيل فوري', kind: 'eSIM', img: '/_blob/46310707d7a29e6724e0f7441ad34552', href: 'EsimPackages.dc.html', tags: 'دبي الإمارات esim' },
      { k: 4, title: 'تأشيرة الإمارات السياحية', sub: 'المستندات المطلوبة ورفعها', kind: 'تأشيرة', img: '/_blob/ca322143ab1af3d3165a9f3c280033da', href: 'VisaTypes.dc.html', tags: 'دبي الإمارات تأشيرة' },
      { k: 1, title: 'سانتوريني', sub: 'اليونان · طيران من 12,400 ج.م', kind: 'وجهة', img: '/_blob/53708a690094a52ca8d030f7230ba328', href: 'FlightSearch.dc.html', tags: 'اليونان سانتوريني' },
      { k: 1, title: 'المالديف', sub: 'برامج شهر عسل', kind: 'وجهة', img: '/_blob/f0a4fd69e32abbe8e6eaa5dfd661680b', href: 'ToursList.dc.html', tags: 'المالديف جزر' },
      { k: 4, title: 'تأشيرة السعودية السياحية', sub: 'المستندات المطلوبة ورفعها', kind: 'تأشيرة', img: '/_blob/1b4014aa4965e59791f1a258292fb75e', href: 'VisaTypes.dc.html', tags: 'السعودية تأشيرة' }
    ];
    const q = (this.state.q || '').trim(), tab = this.state.tab;
    let res = data.filter(d => tab === 0 || d.k === tab);
    if (q) res = res.filter(d => (d.title + d.tags).toLowerCase().indexOf(q.toLowerCase()) >= 0);
    else res = res.slice(0, 4);
    const labels = ['الكل', 'وجهات', 'فنادق', 'eSIM', 'تأشيرات'];
    return {
      q: this.state.q, hasQ: !!q, noQ: !q, onQ: (e) => this.setState({ q: e.target.value }), clear: () => this.setState({ q: '' }),
      tabs: labels.map((l, i) => ({ label: l, on: i === tab ? 'true' : 'false', pick: () => this.setState({ tab: i }),
        style: 'flex-shrink: 0; height: 38px; padding: 0 14px; border-radius: 19px; font-family: inherit; font-size: 13px; cursor: pointer; ' + (i === tab ? 'border: 0; background: #0B4235; color: #FFFFFF; font-weight: 700' : 'border: 1.5px solid #D8E2D9; background: #FFFFFF; color: #0B4235; font-weight: 600') })),
      recent: ['جدة', 'إسطنبول', 'eSIM تركيا'].map(l => ({ label: l, use: () => this.setState({ q: l.replace('eSIM ', '') }) })),
      results: res, empty: !!q && res.length === 0
    };
  }
}
