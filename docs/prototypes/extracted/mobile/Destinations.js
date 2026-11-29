
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { r: 0 }; }
  renderVals() {
    const regions = ['الكل', 'الخليج', 'أوروبا', 'آسيا', 'جزر وشواطئ'];
    const all = [
      { reg: 1, name: 'السعودية', country: 'الرياض · جدة · العُلا', price: '6,300', visa: 'تأشيرة إلكترونية', v: 1, img: '/_blob/1b4014aa4965e59791f1a258292fb75e', alt: 'تكوينات صخرية في الصحراء', href: 'VisaTypes.dc.html' },
      { reg: 2, name: 'سانتوريني', country: 'اليونان', price: '12,400', visa: 'شنغن', v: 2, img: '/_blob/53708a690094a52ca8d030f7230ba328', alt: 'سانتوريني', href: 'FlightSearch.dc.html' },
      { reg: 2, name: 'البندقية', country: 'إيطاليا', price: '15,300', visa: 'شنغن', v: 2, img: '/_blob/550e1fe9b0aeffd4cd2819d3e82c7277', alt: 'قنوات البندقية', href: 'FlightSearch.dc.html' },
      { reg: 3, name: 'كيوتو', country: 'اليابان', price: '27,800', visa: 'تأشيرة مطلوبة', v: 2, img: '/_blob/7ac041dbf20a0d0d23c0bb5d3eaccfd7', alt: 'معبد في كيوتو', href: 'FlightSearch.dc.html' },
      { reg: 4, name: 'المالديف', country: 'جزر المحيط الهندي', price: '21,700', visa: 'عند الوصول', v: 0, img: '/_blob/f0a4fd69e32abbe8e6eaa5dfd661680b', alt: 'منتجع في المالديف', href: 'ToursList.dc.html' },
      { reg: 2, name: 'جبال الألب', country: 'سويسرا', price: '18,900', visa: 'شنغن', v: 2, img: '/_blob/8d0591384cadd244a94951d566b33127', alt: 'بحيرة بين الجبال', href: 'TourDetails.dc.html' },
      { reg: 4, name: 'الريفييرا', country: 'ساحل البحر المتوسط', price: '14,200', visa: 'شنغن', v: 2, img: '/_blob/b032acd542b154f2cfe2795a28cc6b2e', alt: 'ساحل وقوارب', href: 'FlightSearch.dc.html' }
    ];
    const vc = ['background: #DDF3E6; color: #0B5F3A', 'background: #E3EFE8; color: #0D766F', 'background: #FFF4D6; color: #7A4D00'];
    const r = this.state.r;
    const list = all.filter(d => r === 0 || d.reg === r || (r === 1 && false)).map(d => Object.assign({}, d, {
      visaStyle: 'position: absolute; top: 10px; right: 10px; font-size: 10px; font-weight: 800; border-radius: 6px; padding: 1px 7px; ' + vc[d.v]
    }));
    return {
      regions: regions.map((l, i) => ({ label: l, on: i === r ? 'true' : 'false', pick: () => this.setState({ r: i }),
        style: 'flex-shrink: 0; height: 38px; padding: 0 14px; border-radius: 19px; font-family: inherit; font-size: 13px; cursor: pointer; ' + (i === r ? 'border: 0; background: #0B4235; color: #FFFFFF; font-weight: 700' : 'border: 1.5px solid #D8E2D9; background: #FFFFFF; color: #0B4235; font-weight: 600') })),
      showHero: r === 0 || r === 1,
      list,
      count: (list.length + (r === 0 || r === 1 ? 1 : 0)) + ' وجهات'
    };
  }
}
