
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { tab: 0, off: {} }; }
  renderVals() {
    const tab = this.state.tab, off = this.state.off;
    const data = [
      [ { id: 'h1', title: 'منتجع شاطئ النخلة', sub: 'دبي · 5 نجوم · 9.1', price: '6,400 ج.م / ليلة', img: '/_blob/e74153906981cd2b03e7dbc7a6b9329f', href: 'HotelDetails.dc.html' },
        { id: 'h2', title: 'داون تاون سويتس', sub: 'دبي · 4 نجوم · 8.6', price: '3,250 ج.م / ليلة', img: '/_blob/dae404f891fe81e2d4edba8a063af8ad', href: 'HotelDetails.dc.html' },
        { id: 'h3', title: 'بيت البلكونة', sub: 'سانتوريني · 4 نجوم', price: '4,900 ج.م / ليلة', img: '/_blob/f91e6d12c854487011dac5a5666bd5a6', href: 'HotelDetails.dc.html' },
        { id: 'h4', title: 'لاونج ريزيدنس', sub: 'إسطنبول · 4 نجوم', price: '2,800 ج.م / ليلة', img: '/_blob/9e273f420599dff8c0f7a8397dabc65b', href: 'HotelDetails.dc.html' } ],
      [ { id: 'd1', title: 'دبي', sub: 'الإمارات', price: 'طيران من 8,920', img: '/_blob/46310707d7a29e6724e0f7441ad34552', href: 'FlightSearch.dc.html' },
        { id: 'd2', title: 'البندقية', sub: 'إيطاليا', price: 'طيران من 15,300', img: '/_blob/550e1fe9b0aeffd4cd2819d3e82c7277', href: 'FlightSearch.dc.html' },
        { id: 'd3', title: 'كيوتو', sub: 'اليابان', price: 'طيران من 27,800', img: '/_blob/7ac041dbf20a0d0d23c0bb5d3eaccfd7', href: 'FlightSearch.dc.html' },
        { id: 'd4', title: 'سانتوريني', sub: 'اليونان', price: 'طيران من 12,400', img: '/_blob/53708a690094a52ca8d030f7230ba328', href: 'FlightSearch.dc.html' } ],
      [ { id: 't1', title: 'البحيرات والجبال', sub: 'جولة يومية · 8 ساعات', price: 'من 2,900 ج.م', img: '/_blob/8d0591384cadd244a94951d566b33127', href: 'TourDetails.dc.html' },
        { id: 't2', title: 'شهر عسل المالديف', sub: 'برنامج 6 ليالي', price: 'من 58,000 ج.م', img: '/_blob/f0a4fd69e32abbe8e6eaa5dfd661680b', href: 'TourDetails.dc.html' },
        { id: 't3', title: 'هايكنج وتخييم', sub: 'مغامرة 3 أيام', price: 'من 7,400 ج.م', img: '/_blob/6a32a5fccb1f394f066c0478a584bf0d', href: 'TourDetails.dc.html' } ]
    ];
    const labels = ['فنادق', 'وجهات', 'رحلات'];
    return {
      tabs: labels.map((l, i) => ({ label: l, on: i === tab ? 'true' : 'false', pick: () => this.setState({ tab: i }),
        style: 'height: 40px; border: 0; border-radius: 10px; font-family: inherit; font-size: 14px; cursor: pointer; ' + (i === tab ? 'background: #FFFFFF; color: #0B4235; font-weight: 800; box-shadow: 0 2px 6px rgba(11,66,53,0.08)' : 'background: transparent; color: #4F6560; font-weight: 600') })),
      items: data[tab].map(it => {
        const liked = !off[it.id];
        return Object.assign({}, it, {
          liked: liked ? 'true' : 'false', key: it.id + (liked ? '1' : '0'),
          aria: (liked ? 'إزالة ' : 'إضافة ') + it.title + (liked ? ' من المفضلة' : ' للمفضلة'),
          fill: liked ? '#E5484D' : 'none', stroke: liked ? '#E5484D' : '#0B4235',
          toggle: () => { const n = Object.assign({}, off); n[it.id] = liked; this.setState({ off: n }); }
        });
      })
    };
  }
}
