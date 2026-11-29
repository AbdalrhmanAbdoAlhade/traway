
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { cat: 0, copied: false }; }
  renderVals() {
    const labels = ['الكل', 'طيران', 'فنادق', 'رحلات', 'eSIM'];
    const all = [
      { c: 3, kind: 'برنامج متكامل', title: 'شهر عسل في المالديف', sub: 'طيران + فيلا على الماء · 6 ليالي', badge: '-20%', ends: 'ينتهي خلال 3 أيام', img: '/_blob/f0a4fd69e32abbe8e6eaa5dfd661680b', alt: 'منتجع في المالديف', href: 'TourDetails.dc.html' },
      { c: 2, kind: 'فنادق', title: 'إقامة 5 نجوم في دبي', sub: 'الليلة الرابعة مجاناً + إفطار', badge: '4=3', ends: 'حتى 31 ديسمبر', img: '/_blob/e74153906981cd2b03e7dbc7a6b9329f', alt: 'فندق بحمام سباحة', href: 'HotelDetails.dc.html' },
      { c: 1, kind: 'طيران', title: 'القاهرة ← دبي', sub: 'أسعار خاصة على رحلات ديسمبر', badge: '-15%', ends: 'ينتهي خلال 5 أيام', img: '/_blob/46310707d7a29e6724e0f7441ad34552', alt: 'أفق دبي', href: 'FlightSearch.dc.html' },
      { c: 4, kind: 'eSIM', title: 'إنترنت أوروبا', sub: '10GB في 30 دولة أوروبية', badge: '-25%', ends: 'لفترة محدودة', img: '/_blob/550e1fe9b0aeffd4cd2819d3e82c7277', alt: 'قنوات البندقية', href: 'EsimCountries.dc.html' },
      { c: 1, kind: 'طيران', title: 'صيف اليونان', sub: 'تذاكر مرنة قابلة للتعديل', badge: '-10%', ends: 'حتى 15 يناير', img: '/_blob/53708a690094a52ca8d030f7230ba328', alt: 'سانتوريني', href: 'FlightSearch.dc.html' }
    ];
    const cat = this.state.cat;
    const offers = all.filter(o => cat === 0 || o.c === cat);
    return {
      cats: labels.map((l, i) => ({ label: l, on: i === cat ? 'true' : 'false', pick: () => this.setState({ cat: i }),
        style: 'flex-shrink: 0; height: 38px; padding: 0 14px; border-radius: 19px; font-family: inherit; font-size: 13px; cursor: pointer; ' + (i === cat ? 'border: 0; background: #0B4235; color: #FFFFFF; font-weight: 700' : 'border: 1.5px solid #D8E2D9; background: #FFFFFF; color: #0B4235; font-weight: 600') })),
      offers,
      countLabel: offers.length + ' عروض متاحة',
      copy: () => this.setState({ copied: true }),
      copyLabel: this.state.copied ? 'اتنسخ' : 'نسخ'
    };
  }
}
