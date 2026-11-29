
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { sel: 0 }; }
  renderVals() {
    const H = [
      { x: 70, y: 150, price: '6,400', name: 'منتجع شاطئ النخلة', area: 'جزيرة النخلة · على الشاطئ', stars: '★★★★★', rate: '9.1', rateLabel: 'ممتاز', img: '/_blob/e74153906981cd2b03e7dbc7a6b9329f' },
      { x: 240, y: 330, price: '3,250', name: 'داون تاون سويتس', area: 'وسط المدينة · قريب من المترو', stars: '★★★★', rate: '8.6', rateLabel: 'رائع', img: '/_blob/dae404f891fe81e2d4edba8a063af8ad' },
      { x: 300, y: 420, price: '4,100', name: 'لاونج ريزيدنس', area: 'وسط المدينة', stars: '★★★★', rate: '8.4', rateLabel: 'رائع', img: '/_blob/9e273f420599dff8c0f7a8397dabc65b' },
      { x: 90, y: 560, price: '5,200', name: 'مارينا بالكوني', area: 'مرسى دبي · إطلالة بحر', stars: '★★★★★', rate: '8.9', rateLabel: 'رائع جداً', img: '/_blob/f91e6d12c854487011dac5a5666bd5a6' },
      { x: 250, y: 640, price: '2,450', name: 'البرشاء إن', area: 'البرشاء · قريب من المول', stars: '★★★', rate: '8.0', rateLabel: 'جيد جداً', img: '/_blob/dae404f891fe81e2d4edba8a063af8ad' },
      { x: 170, y: 250, price: '7,900', name: 'برج الخليج الفاخر', area: 'شاطئ جميرا', stars: '★★★★★', rate: '9.3', rateLabel: 'استثنائي', img: '/_blob/e74153906981cd2b03e7dbc7a6b9329f' }
    ];
    const sel = this.state.sel;
    return {
      pins: H.map((p, i) => {
        const on = i === sel;
        return { price: p.price, aria: p.name + ' ' + p.price + ' جنيه لليلة', on: on ? 'true' : 'false', pick: () => this.setState({ sel: i }),
          style: 'position: absolute; top: ' + p.y + 'px; left: ' + p.x + 'px; height: 34px; padding: 0 12px; border-radius: 17px; font-family: inherit; font-size: 13px; font-weight: 800; cursor: pointer; animation-delay: ' + (i * 0.07) + 's; z-index: ' + (on ? 3 : 1) + '; ' + (on ? 'border: 0; background: #0B4235; color: #F9C443; transform: scale(1.12); box-shadow: 0 8px 18px rgba(11,66,53,0.35)' : 'border: 0; background: #FFFFFF; color: #0B4235; box-shadow: 0 4px 12px rgba(11,66,53,0.18)'),
          tail: 'position: absolute; left: 50%; bottom: -5px; margin-left: -5px; width: 10px; height: 10px; transform: rotate(45deg); display: block; z-index: -1; background: ' + (on ? '#0B4235' : '#FFFFFF') };
      }),
      sel: H[sel], selKey: 'h' + sel
    };
  }
}
